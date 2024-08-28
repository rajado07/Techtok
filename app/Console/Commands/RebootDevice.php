<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\DeviceGroup;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;


class RebootDevice extends Command
{
    protected $signature = 'run:reboot-device';

    protected $description = 'Reboot all devices with status 4 in each device group';

    public function handle()
    {
        Log::info("Checking Device To Reboot");

        $deviceGroups = DeviceGroup::with('devices')->get();
        $devicesToRebootCount = 0;

        foreach ($deviceGroups as $deviceGroup) {
            $fastApiUrl = $deviceGroup->fast_api_url ?? 'http://127.0.0.1:8000';

            foreach ($deviceGroup->devices as $device) {
                if ($device->status == 4) {
                    $devicesToRebootCount++;

                    $response = Http::post("{$fastApiUrl}/reboot", [
                        'serial_number' => $device->serial_number,
                    ]);

                    if ($response->successful()) {
                        $device->status = 5;
                        $device->save();

                        $this->info("Device {$device->serial_number} is rebooting using {$fastApiUrl}.");
                    } else {
                        $this->error("Failed to reboot device {$device->serial_number} using {$fastApiUrl}.");
                    }
                }
            }
        }

        $this->info("Total devices with status 4 found and rebooted: {$devicesToRebootCount}");
    }
}
