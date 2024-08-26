<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Upload;
use App\Models\Device;
use App\Jobs\RunTaskJob;
use Illuminate\Support\Facades\Log;

class RunUploadTask extends Command
{

    protected $signature = 'run:upload-task';
    protected $description = 'Run tasks from the Upload model with status 2 and include account data';

    public function handle()
    {
        // Log::info('Menjalankan Program Upload Task');

        $tasks = $this->getUploadTasks(); 
        foreach ($tasks as $task) {
            $devices = Device::where('id', $task['device_id'])
                ->whereIn('status', [1, 3])
                ->get();

            if ($devices->isEmpty()) {
                continue;
            }

            $device = $devices->first(); 
            $device->status = 2;
            $device->save();

            Upload::where('id', $task['id'])->update(['status' => 3]);

            RunTaskJob::dispatch($task, $device);
            // $this->info('Dispatched task: ' . $task['id'] . ' to device: ' . $device->id);
        }
    }

    private function getUploadTasks()
    {
        return Upload::where('status', 2)
            ->with(['account:id,profile,device_id'])
            ->get()
            ->map(function ($upload) {
                return [
                    'id' => $upload->id,
                    'name' => $upload->name,
                    'description' => $upload->description,
                    'link' => $upload->link,
                    'sound' => $upload->sound,
                    'volume' => $upload->volume,
                    'products' => $upload->products,
                    'status' => $upload->status,
                    'profile' => optional($upload->account)->profile,
                    'device_id' => optional($upload->account)->device_id,
                    'script_name' => 'upload_mobile', // Menambahkan script_name ke dalam array
                ];
            });
    }
}
