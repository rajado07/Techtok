<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\LiveView;
use App\Models\EngagementView;
use App\Models\EngagementComment;
use App\Models\LiveComment;
use App\Models\Device;
use App\Jobs\RunTaskJob;
use App\Models\Upload;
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
        // Log::info('Task command started.');

        // Get tasks with status 2 (wait for running) or 3 (running)
        $tasksToRun = collect()
            ->merge($this->getTasks(LiveComment::class, [2, 3]))
            ->merge($this->getTasks(LiveView::class, [2, 3]))
            ->merge($this->getTasks(EngagementView::class, [2, 3]));

        if ($tasksToRun->isEmpty()) {
            Log::info('No tasks with status 2 or 3 found.');
        } else {
            $this->processTasksToRun($tasksToRun);
        }

        // Get tasks with status 4 (wait for stopped)
        $tasksToStop = collect()
            ->merge($this->getTasks(LiveComment::class, 4))
            ->merge($this->getTasks(LiveView::class, 4))
            ->merge($this->getTasks(EngagementView::class, 4));

        if ($tasksToStop->isEmpty()) {
            Log::info('No tasks with status 4 found.');
        } else {
            $this->processTasksToStop($tasksToStop);
        }
    }

    private function getTasks($model, $statuses)
    {
        return $model::whereIn('status', (array)$statuses)
            ->orderBy('updated_at', 'asc')
            ->get();
    }

    private function processTasksToRun($tasks)
    {
        foreach ($tasks as $task) {
            // Get all related devices that are ready (1) or have an exception (3)
            $devices = Device::where('device_group_id', $task->device_group_id)
                ->whereIn('status', [1, 3])
                ->get();

            if ($devices->isEmpty()) {
                Log::warning('No ready or exception devices found for task ID:', ['task_id' => $task->id]);
                continue;
            }

            foreach ($devices as $device) {
                // Set device status to running (2) before dispatching the job
                $device->status = 2;
                $device->save();

                // Prepare the task array with script_name
                $taskArray = $task->toArray();
                $taskArray['script_name'] = $this->getScriptNameForTask($task);

                // Dispatch job for the device
                RunTaskJob::dispatch($taskArray, $device);
            }

            // Update task status to running (3) if it's currently 2
            if ($task->status == 2) {
                $task->status = 3;
                $task->save();
                Log::info('Task status updated to 3 for task ID:', ['task_id' => $task->id]);
            }
        }
    }

    private function processTasksToStop($tasks)
    {
        foreach ($tasks as $task) {
            // Get all related devices in the device group
            $devices = Device::where('device_group_id', $task->device_group_id)->get();

            // Check if there are any devices with status 2 (running)
            $hasRunningDevices = $devices->contains('status', 2);

            if (!$hasRunningDevices) {
                // No running devices found, update the task status to stopped (5)
                $task->status = 5;
                $task->save();
                Log::info('Task status updated to 5 for task ID:', ['task_id' => $task->id]);
            }
        }
    }

    private function getScriptNameForTask($task)
    {
        switch (get_class($task)) {
            case LiveComment::class:
                if ($task->profile == 'single') {
                    return 'live_comment_single';
                } elseif ($task->profile == 'multi') {
                    return 'live_comment_multi';
                }
                return 'live_comment_multi'; // Default jika profile tidak sesuai

            case LiveView::class:
                return 'live_view';

            case EngagementView::class:
                if ($task->type == 'home') {
                    return 'enggagment_view_home';
                } elseif ($task->type == 'targeted') {
                    return 'enggagment_view_targeted';
                }
                return 'enggagment_view_home'; // Default jika profile tidak sesuai

            default:
                return 'unknown_script';
        }
    }
}
