<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Device;
use App\Models\DeviceGroup;
use Illuminate\Support\Facades\Log;

class SetDevicesForScheduledReboot extends Command
{
    protected $signature = 'run:set-devices-for-scheduled-reboot';
    protected $description = 'Set all devices to status 4 for scheduled reboot, excluding specified groups';

    // Daftar DeviceGroup ID yang dikecualikan
    protected $excludedDeviceGroups = [38]; // Gantilah dengan ID sebenarnya yang ingin Anda exclude

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        Log::info("Starting set-devices-for-scheduled-reboot command");

        try {
            // Ambil semua DeviceGroup
            $deviceGroups = DeviceGroup::all();

            foreach ($deviceGroups as $deviceGroup) {
                // Cek apakah device group termasuk dalam daftar yang dikecualikan
                if (in_array($deviceGroup->id, $this->excludedDeviceGroups)) {
                    Log::info("Device group {$deviceGroup->id} is excluded from reboot.");
                    continue; // Lompat ke iterasi berikutnya jika termasuk dalam daftar yang dikecualikan
                }

                // Ambil semua perangkat dalam device group ini
                $devices = Device::where('device_group_id', $deviceGroup->id)->get();

                if ($devices->isEmpty()) {
                    Log::warning("Device group {$deviceGroup->id} has no devices, skipping...");
                    continue; // Jika tidak ada perangkat, lompat ke iterasi berikutnya
                }

                foreach ($devices as $device) {
                    // Set status setiap device menjadi 4
                    $device->status = 4;
                    $device->save();
                }

                Log::info("Devices in group {$deviceGroup->id} set to status 4 for reboot.");
            }

            $this->info("All devices have been set to status 4, excluding specified groups.");

        } catch (\Exception $e) {
            Log::error("Error setting devices to status 4: " . $e->getMessage());
        }
    }
}
