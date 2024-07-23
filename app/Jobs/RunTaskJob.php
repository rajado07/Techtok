<?php

namespace App\Jobs;

use App\Models\Device;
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

    public function __construct(array $task, Device $device)
    {
        $this->task = $task;
        $this->device = $device;
    }

    public function handle()
    {
        Log::info('RunTaskJob started for task ID and device ID:', ['task_id' => $this->task['id'],'device_id' => $this->device->id,'script_name' => $this->task['script_name']]);

        $taskData = $this->task;
        $taskData['device'] = $this->device->toArray();

        try {
            // Log::info('Sending request to FastAPI');
            $response = Http::timeout(120)->post('http://127.0.0.1:8000/run-task', $taskData);

            if ($response->successful()) {
                Log::info('Request to FastAPI successful',['task_id' => $this->task['id'],'device_id' => $this->device->id] );
                $deviceResponse = $response->json();
                if (isset($deviceResponse['device_id'])) {
                    $device = Device::find($deviceResponse['device_id']);
                    if ($device) {
                        if (isset($deviceResponse['status']) && $deviceResponse['status'] == 'success') {
                            $device->status = 1; 
            
                        } elseif (isset($deviceResponse['status']) && ($deviceResponse['status'] == 'error' || $deviceResponse['status'] == 'exception')) {
                            $device->status = 3; 
                            $device->message = $deviceResponse['message'] ?? 'Unknown error'; 
                        } else {
                            Log::warning('Device response missing status or has unexpected status', ['device_response' => $deviceResponse]);
                        }
                        $device->save();
                    } else {
                        Log::warning('Device not found for device ID:', ['device_id' => $deviceResponse['device_id']]);
                    }
                } else {
                    Log::error('Device response missing device_id:', ['device_response' => $deviceResponse]);
                }

            } else {
                Log::error('Request to FastAPI failed', ['response' => $response->body()]);
                $this->device->status = 3;
                $this->device->message = 'Failed to call FastAPI';
                $this->device->save();
                Log::error('Failed to call FastAPI and status updated to 3 (exception)', [
                    'device_id' => $this->device->id,
                    'error_message' => $response->body(),
                ]);
            }

        } catch (\Exception $e) {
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
}
