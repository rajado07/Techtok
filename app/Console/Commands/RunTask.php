<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\LiveView;
use App\Models\EngagementView;
use App\Models\EngagementComment;
use App\Models\LiveComment;
use App\Models\Device;
use App\Jobs\RunTaskJob;
use App\Models\Comment;
use App\Models\ProfileAndCommentUsage;
use Illuminate\Support\Facades\Log;

class RunTask extends Command
{
    protected $signature = 'run:task';
    protected $description = 'Run tasks based on status using FastAPI';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        $this->processTasksToRun($this->getTasksToRun());
        $this->processTasksToStop($this->getTasksToStop());
    }

    private function getTasksToRun()
    {
        return collect()
            ->merge($this->getTasks(LiveComment::class, [2, 3]))
            ->merge($this->getTasks(LiveView::class, [2, 3]))
            ->merge($this->getTasks(EngagementView::class, [2, 3]))
            ->merge($this->getEngagementCommentTasksToRun());
    }

    private function getTasksToStop()
    {
        return collect()
            ->merge($this->getTasks(LiveComment::class, 4))
            ->merge($this->getTasks(LiveView::class, 4))
            ->merge($this->getTasks(EngagementView::class, 4))
            ->merge($this->getTasks(EngagementComment::class, 4));
    }

    private function getEngagementCommentTasksToRun()
    {
        $tasksWithStatus3 = $this->getTasks(EngagementComment::class, 3);

        $runningDeviceGroups = $tasksWithStatus3->pluck('device_group_id')->toArray();

        // Check task limits and filter out tasks that have reached their limits
        $tasksWithStatus3 = $tasksWithStatus3->filter(function ($task) {
            $scriptName = $this->getScriptNameForTask($task);
            if ($this->shouldCheckLimit($scriptName) && $this->checkTaskLimitReached($task, $scriptName)) {
                // If the task has reached its limit, update status and exclude from the list
                $task->status = 6; // or another appropriate status indicating completion
                $task->save();
                Log::info('Task limit reached. Task marked as completed.', ['task_id' => $task->id]);
                return false;
            }
            return true;
        });

        if ($tasksWithStatus3->isEmpty()) {
            $tasksWithStatus2 = $this->getTasks(EngagementComment::class, 2);

            foreach ($tasksWithStatus2 as $task) {
                if (!in_array($task->device_group_id, $runningDeviceGroups)) {
                    $task->status = 3;
                    $task->save();
                    $tasksWithStatus3->push($task);
                    $runningDeviceGroups[] = $task->device_group_id;
                }
            }
        }

        return $tasksWithStatus3;
    }

    private function getTasks($model, $statuses)
    {
        return $model::whereIn('status', (array)$statuses)->orderBy('updated_at', 'asc')->get();
    }

    private function processTasksToRun($tasks)
    {
        if ($tasks->isEmpty()) {
            Log::info('No tasks with status 2 or 3 found.');
            return;
        }

        foreach ($tasks as $task) {
            $devices = Device::where('device_group_id', $task->device_group_id)
                ->whereIn('status', [1, 3])
                ->get();

            if ($devices->isEmpty()) {
                Log::warning('No ready or exception devices found for task ID:', ['task_id' => $task->id]);
                continue;
            }

            $scriptName = $this->getScriptNameForTask($task);

            // Only check the limit if shouldCheckLimit returns true for this scriptName
            if ($this->shouldCheckLimit($scriptName)) {
                $taskLimit = $task->limit ?? 0;
                $taskCount = ProfileAndCommentUsage::where('task_type', $scriptName)
                    ->where('task_id', $task->id)
                    ->whereNotNull('comment_id')
                    ->count();

                // Calculate the remaining task limit
                $remainingLimit = $taskLimit - $taskCount;
                if ($remainingLimit <= 0) {
                    Log::info('Task limit already reached. No further execution.', ['task_id' => $task->id]);
                    continue;
                }

                // Limit the number of devices to the remaining task limit
                $devicesToRun = $devices->take($remainingLimit);
            } else {
                // If no limit check is needed, use all available devices
                $devicesToRun = $devices;
            }

            foreach ($devicesToRun as $device) {
                $taskArray = $this->prepareTaskArray($task, $device);
                if ($taskArray) {
                    $device->status = 2;
                    $device->save();
                    RunTaskJob::dispatch($taskArray, $device);
                }
            }

            $this->updateTaskStatusToRunning($task);
        }
    }

    private function processTasksToStop($tasks)
    {
        if ($tasks->isEmpty()) {
            Log::info('No tasks with status 4 found.');
            return;
        }

        foreach ($tasks as $task) {
            $devices = Device::where('device_group_id', $task->device_group_id)->get();
            $hasRunningDevices = $devices->contains('status', 2);

            if (!$hasRunningDevices) {
                $task->status = 5;
                $task->save();
                Log::info('Task status updated to 5 for task ID:', ['task_id' => $task->id]);
            }
        }
    }

    private function prepareTaskArray($task, $device)
    {
        $taskArray = $task->toArray();
        $taskArray['script_name'] = $this->getScriptNameForTask($task);

        if ($this->shouldUseProfile($taskArray['script_name'])) {
            $taskArray['profile_to_use'] = $this->profileToUse($task, $device, $taskArray['script_name']);
        }

        if ($this->shouldUseComments($taskArray['script_name'])) {
            $comments = $this->commentToUse($task, $device, $taskArray['profile_to_use'], $taskArray['script_name']);
            if (is_null($comments)) {
                $task->status = 4;
                $task->message = "No comment found for category id " . $task->comment_category_id;
                $task->save();
                return null;
            }
            $taskArray['comment_to_use'] = $comments;
        }

        return $taskArray;
    }

    private function checkTaskLimitReached($task, $scriptName)
    {
        $taskLimit = $task->limit ?? 0;
        if ($taskLimit <= 0) {
            return false;
        }

        $taskCount = ProfileAndCommentUsage::where('task_type', $scriptName)
            ->where('task_id', $task->id)
            ->whereNotNull('comment_id')
            ->count();

        Log::info("Task count for task ID {$task->id} with script name {$scriptName}: {$taskCount}");

        $task->message = "$taskCount out of $taskLimit";
        $task->save();

        if ($taskCount >= $taskLimit) {
            // Cek apakah ada device dengan status 2 (running)
            $devicesRunning = Device::where('device_group_id', $task->device_group_id)
                ->where('status', 2)
                ->exists();

            if (!$devicesRunning) {
                // Jika tidak ada device yang masih running, update status task dan hapus history
                $task->status = 6;
                $task->save();
                ProfileAndCommentUsage::where('task_type', $scriptName)
                    ->where('task_id', $task->id)
                    ->delete();
                Log::info('Task limit reached and no devices running. Task marked as completed and history deleted.', ['task_id' => $task->id]);
                return true;
            } else {
                Log::info('Task limit reached but devices are still running. Waiting for devices to complete.', ['task_id' => $task->id]);
            }
        }

        return false;
    }

    private function getScriptNameForTask($task)
    {
        return match (get_class($task)) {
            LiveComment::class => match ($task->profile) {
                'single' => match ($task->channel_id) {
                    1 => 'live_comment_single_shopee',
                    2 => 'live_comment_single_tiktok',
                    default => 'live_comment_single_unknown',
                },
                'multi' => match ($task->channel_id) {
                    1 => 'live_comment_multi_shopee',
                    2 => 'live_comment_multi_tiktok',
                    default => 'live_comment_multi_unknown',
                },
                default => 'live_comment_unknown',
            },
            LiveView::class => match ($task->channel_id) {
                1 => 'live_view_shopee',
                2 => 'live_view_tiktok',
                default => 'live_view_unknown',
            },
            EngagementView::class => $task->type == 'home' ? 'engagement_view_home_tiktok' : 'engagement_view_targeted_tiktok',
            EngagementComment::class => match ($task->channel_id) {
                1 => 'engagement_comment_shopee',
                2 => 'engagement_comment_tiktok',
                3 => 'engagement_comment_twitter',
                4 => 'engagement_comment_instagram',
                default => 'engagement_unknown',
            },
            default => 'unknown_script',
        };
    }

    private function profileToUse($task, $device, $scriptName)
    {
        $defaultProfile = 1;
        $maxProfileCount = $device->total_profile ?? $defaultProfile;

        $usedProfileIds = ProfileAndCommentUsage::where('task_type', $scriptName)
            ->where('task_id', $task->id)
            ->whereNotNull('last_used_profile')
            ->whereNull('comment_id')
            ->pluck('last_used_profile')
            ->toArray();

        if (count($usedProfileIds) >= $maxProfileCount) {
            Log::info('All profiles used. Resetting usage for task', [
                'task_type' => $scriptName,
                'task_id' => $task->id,
                'device_id' => $device->id
            ]);

            ProfileAndCommentUsage::where('task_type', $scriptName)
                ->where('task_id', $task->id)
                ->whereNotNull('last_used_profile')
                ->whereNull('comment_id')
                ->delete();

            $usedProfileIds = [];
        }

        $availableProfiles = array_diff(range(1, $maxProfileCount), $usedProfileIds);
        $profileToUse = $availableProfiles[array_rand($availableProfiles)];

        ProfileAndCommentUsage::create([
            'task_type' => $scriptName,
            'task_id' => $task->id,
            'device_id' => $device->id,
            'last_used_profile' => $profileToUse,
            'comment_id' => null
        ]);

        return $profileToUse;
    }

    private function commentToUse($task, $device, $profile, $scriptName)
    {
        $commentCategoryId = $task->comment_category_id;
        $commentLimit = in_array($scriptName, ['live_comment_single_shopee', 'live_comment_single_tiktok']) ? ($task->comment ?? 1) : 1;

        $comments = Comment::where('comment_category_id', $commentCategoryId)->get();

        if ($comments->isEmpty()) {
            Log::warning('No comments found for comment_category_id', [
                'comment_category_id' => $commentCategoryId,
                'task_id' => $task->id,
                'device_id' => $device->id
            ]);
            return null;
        }

        $usedCommentIds = ProfileAndCommentUsage::where('task_type', $scriptName)
            ->where('task_id', $task->id)
            ->whereNotNull('comment_id')
            ->pluck('comment_id')
            ->toArray();

        $availableComments = $comments->reject(fn ($comment) => in_array($comment->id, $usedCommentIds));

        if ($availableComments->isEmpty()) {
            Log::info('All comments used. Resetting usage for task', [
                'task_type' => $scriptName,
                'task_id' => $task->id,
                'device_id' => $device->id
            ]);

            ProfileAndCommentUsage::where('task_type', $scriptName)
                ->where('task_id', $task->id)
                ->whereNotNull('comment_id')
                ->delete();

            $availableComments = $comments;
        }

        $selectedComments = $availableComments->take($commentLimit);
        $selectedCommentContents = $selectedComments->pluck('comment')->toArray();
        $selectedCommentIds = $selectedComments->pluck('id')->toArray();

        Log::info('Comments selected for task', [
            'task_type' => $scriptName,
            'task_id' => $task->id,
            'device_id' => $device->id,
            'selected_comments' => $selectedCommentContents,
            'comment_ids' => $selectedCommentIds,
            'profile_used' => $profile
        ]);

        foreach ($selectedCommentIds as $commentId) {
            ProfileAndCommentUsage::create([
                'task_type' => $scriptName,
                'task_id' => $task->id,
                'device_id' => $device->id,
                'comment_id' => $commentId,
                'last_used_profile' => $profile
            ]);
        }

        return $selectedCommentContents;
    }

    private function shouldUseProfile($scriptName)
    {
        return in_array($scriptName, [
            'live_comment_single_tiktok',
            'live_comment_single_shopee',
            'live_comment_multi_tiktok',
            'live_comment_multi_shopee',
            'engagement_comment_tiktok',
            'engagement_comment_instagram',
        ]);
    }

    private function shouldUseComments($scriptName)
    {
        return in_array($scriptName, [
            'live_comment_single_tiktok',
            'live_comment_single_shopee',
            'live_comment_multi_tiktok',
            'live_comment_multi_shopee',
            'engagement_comment_tiktok',
            'engagement_comment_instagram',
        ]);
    }

    private function shouldCheckLimit($scriptName)
    {
        return in_array($scriptName, [
            'engagement_comment_tiktok', 
            'engagement_comment_instagram', 
            
        ]);
    }

    private function updateTaskStatusToRunning($task)
    {
        if ($task->status == 2) {
            $task->status = 3;
            $task->save();
            Log::info('Task status updated to 3 for task ID:', ['task_id' => $task->id]);
        }
    }
}
