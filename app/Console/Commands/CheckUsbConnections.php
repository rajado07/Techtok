<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Device;
use App\Models\DeviceGroup;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class CheckUsbConnections extends Command
{
    protected $signature = 'run:check-usb-connections';
    protected $description = 'Check USB connection status through FastAPI';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        // Log::info("Starting CheckUsbConnectionsFastApi command");

        $client = new Client();

        try {
            // Mengambil semua URL unik dari DeviceGroup
            $deviceGroups = DeviceGroup::select('fast_api_url')->distinct()->get();

            // Menginisialisasi array untuk menyimpan semua perangkat yang ditemukan
            $allDetectedDevices = [];

            foreach ($deviceGroups as $deviceGroup) {
                $fastApiUrl = $deviceGroup->fast_api_url;
                Log::info("Checking USB connections for FastAPI URL: $fastApiUrl");

                // Mengirim permintaan ke FastAPI untuk memeriksa status koneksi USB
                $response = $client->get("{$fastApiUrl}/check-usb-connections");
                $devicesStatus = json_decode($response->getBody(), true);

                // Menyimpan perangkat yang terdeteksi ke dalam array
                $allDetectedDevices = array_merge($allDetectedDevices, array_keys($devicesStatus));

                // Memperbarui status koneksi USB di database dan mengubah status menjadi 1 jika statusnya 5
                foreach ($devicesStatus as $deviceId => $status) {
                    $device = Device::where('serial_number', $deviceId)->first();
                    if ($device) {
                        $device->usb_connection_status = $status;
                        
                        // Cek jika status perangkat adalah 5, maka ubah menjadi 1 (ready)
                        if ($device->status == 5) {
                            $device->status = 1;
                            $device->last_reboot = now();
                        }

                        $device->save();
                    } else {
                        Log::warning("Device with serial_number $deviceId not found in database.");
                    }
                }

                // Memperbarui status perangkat yang tidak terdeteksi dalam grup ini
                $groupDeviceIds = Device::where('device_group_id', $deviceGroup->id)->pluck('serial_number')->toArray();
                $notDetectedInGroup = array_diff($groupDeviceIds, array_keys($devicesStatus));

                if (!empty($notDetectedInGroup)) {
                    Device::whereIn('serial_number', $notDetectedInGroup)->update([
                        'usb_connection_status' => 'not_connected'
                    ]);
                }
            }

            // Memperbarui status perangkat yang tidak terdeteksi di seluruh respons
            $allDeviceIds = Device::pluck('serial_number')->toArray();
            $notDetectedDevices = array_diff($allDeviceIds, $allDetectedDevices);

            if (!empty($notDetectedDevices)) {
                Device::whereIn('serial_number', $notDetectedDevices)->update([
                    'usb_connection_status' => 'not_connected'
                ]);
            }

        } catch (\Exception $e) {
            Log::error("Error checking USB connections: " . $e->getMessage());
        }
    }
}
