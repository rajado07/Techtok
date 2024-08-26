<?php

namespace App\Jobs;

use App\Models\Device;
use App\Models\DeviceGroup;
use App\Models\EngagementComment;
use App\Models\EngagementView;
use App\Models\LiveComment;
use App\Models\LiveView;
use App\Models\ProfileAndCommentUsage;
use App\Models\Upload;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class RunTaskJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $task;
    protected $device;
    protected $fastApiBaseUrl;

    public function __construct(array $task, Device $device)
    {
        $this->task = $task;
        $this->device = $device;

        // Fetch the fast_api_base_url from the related DeviceGroup
        $deviceGroup = DeviceGroup::find($device->device_group_id);
        if ($deviceGroup) {
            $this->fastApiBaseUrl = rtrim($deviceGroup->fast_api_url, '/');
        } else {
            $this->fastApiBaseUrl = 'http://127.0.0.1:8000'; // Default base URL if not found
        }
    }

    public function handle()
    {
        Log::info('RunTaskJob started for task ID and device ID:', [
            'task_id' => $this->task['id'],
            'device_id' => $this->device->id,
            'script_name' => $this->task['script_name'],
        ]);

        $taskData = $this->task;
        $taskData['device'] = $this->device->toArray();

        $fullApiUrl = $this->fastApiBaseUrl . '/run-task';
        Log::info('Making request to FastAPI', ['url' => $fullApiUrl]);

        try {
            $response = Http::timeout(3300)->post($fullApiUrl, $taskData);

            if ($response->successful()) {
                Log::info('Request to FastAPI successful', [
                    'task_id' => $this->task['id'],
                    'device_id' => $this->device->id
                ]);

                $deviceResponse = $response->json();

                // Tambahkan log untuk memastikan struktur respons
                // Log::info('Response from FastAPI', ['response' => $deviceResponse]);

                $device = Device::find($deviceResponse['device_id'] ?? null);
                if ($device) {
                    $device->status = ($deviceResponse['status'] == 'success') ? 1 : 3;
                    $device->message = $deviceResponse['message'] ?? 'Unknown error';
                    $device->save();
                } else {
                    Log::warning('Device not found for device ID:', ['device_id' => $deviceResponse['device_id'] ?? 'unknown']);
                }

                if ($deviceResponse['task_type'] == 'live_view_shopee' || $deviceResponse['task_type'] == 'live_view_tiktok') {
                    $this->updateLiveViewsLikeCount($deviceResponse);
                }

                if ($deviceResponse['task_type'] == 'engagement_view_targeted_tiktok' || $deviceResponse['task_type'] == 'engagement_view_home_tiktok') {
                    $this->updateEnggagmentViewsCount($deviceResponse);
                }

                if (
                    $deviceResponse['task_type'] == 'live_comment_multi_shopee' ||
                    $deviceResponse['task_type'] == 'live_comment_multi_tiktok' ||
                    $deviceResponse['task_type'] == 'live_comment_single_shopee' ||
                    $deviceResponse['task_type'] == 'live_comment_single_tiktok'
                ) {
                    $this->updateLiveStatus($deviceResponse);
                }

                if ($deviceResponse['task_type'] == 'upload_mobile' || $deviceResponse['task_type'] == 'upload_web') {
                    $this->updateUploadStatus($deviceResponse);
                }
            } else {
                $this->handleFailedResponse($response);
            }
        } catch (\Exception $e) {
            $this->handleException($e);
        }
    }

    protected function updateLiveViewsLikeCount($deviceResponse)
    {
        $liveView = LiveView::find($this->task['id']);
        if ($liveView) {
            $liveView->like_count += $deviceResponse['like_count'] ?? 0;
            $liveView->save();
            Log::info('Updated like_count for LiveView', [
                'task_id' => $this->task['id'],
                'added_like_count' => $deviceResponse['like_count'],
                'new_like_count' => $liveView->like_count
            ]);
        } else {
            Log::warning('LiveView not found', ['task_id' => $this->task['id']]);
        }
    }

    protected function updateLiveStatus($deviceResponse)
    {
        $liveComment = LiveComment::find($this->task['id']);

        if ($liveComment) {
            $taskStatus = $this->task['status'];

            $statusMap = [
                'offline' => 1,
                'online' => 2,
            ];

            $newLiveStatus = $statusMap[$deviceResponse['live_status']] ?? $liveComment->live_status;

            if ($newLiveStatus == 2 && $taskStatus == 4) {
                $newLiveStatus = 1;
            }

            $liveComment->live_status = $newLiveStatus;
            $liveComment->save();

            Log::info('Updated live_status for LiveComment', [
                'task_id' => $this->task['id'],
                'new_live_status' => $liveComment->live_status
            ]);
        } else {
            Log::warning('LiveComment not found', ['task_id' => $this->task['id']]);
        }
    }

    protected function updateEnggagmentViewsCount($deviceResponse)
    {
        $enggagmentView = EngagementView::find($this->task['id']);
        if ($enggagmentView) {
            $enggagmentView->views += $deviceResponse['views_count'] ?? 0;
            $enggagmentView->save();
            Log::info('Updated views_count for EngagementView', [
                'task_id' => $this->task['id'],
                'added_views_count' => $deviceResponse['views_count'],
                'new_views_count' => $enggagmentView->views
            ]);
        } else {
            Log::warning('LiveView not found', ['task_id' => $this->task['id']]);
        }
    }

    protected function updateUploadStatus($deviceResponse)
    {
        $task = Upload::find($this->task['id']);
        if ($task) {
            if ($deviceResponse['status'] == 'error') {
                $task->status = 4; // Update task status to 4 (error)
            } elseif ($deviceResponse['status'] == 'success') {
                $task->status = 5; // Update task status to 5 (success)
            }

            // Assign the message from the deviceResponse to the task
            if (isset($deviceResponse['message'])) {
                $task->message = $deviceResponse['message'];
            }

            $task->save();

            Log::info('Task status and message updated', [
                'task_id' => $task->id,
                'new_status' => $task->status,
                'message' => $task->message,
            ]);
        } else {
            Log::warning('Task not found for ID:', ['task_id' => $this->task['id']]);
        }
    }

    protected function handleFailedResponse($response)
    {
        Log::error('Request to FastAPI failed', ['response' => $response->body()]);
        $this->device->status = 3;
        $this->device->message = 'Failed to call FastAPI';
        $this->device->save();
        Log::error('Failed to call FastAPI and status updated to 3 (exception)', [
            'device_id' => $this->device->id,
            'error_message' => $response->body(),
        ]);
    }

    protected function handleException(\Exception $e)
    {
        Log::error('Exception occurred while processing task', ['exception' => $e->getMessage()]);
        $this->device->status = 3;
        $this->device->message = $e->getMessage();
        $this->device->save();
        Log::error('Task execution failed and status updated to 3 (exception)', [
            'task_id' => $this->task['id'],
            'device_id' => $this->device->id,
            'error' => $e->getMessage(),
        ]);
    }
}
