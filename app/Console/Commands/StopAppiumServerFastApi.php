<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Device;
use App\Models\DeviceGroup;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class StopAppiumServerFastApi extends Command
{
    protected $signature = 'appium:stop-fastapi';
    protected $description = 'Stop Appium server through FastAPI';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        Log::info("Starting StopAppiumServerFastApi command");

        $client = new Client();

        try {
            // Mengambil semua URL unik dari DeviceGroup
            $deviceGroups = DeviceGroup::select('fast_api_url', 'id')->distinct()->get();

            foreach ($deviceGroups as $deviceGroup) {
                $fastApiUrl = $deviceGroup->fast_api_url;
                Log::info("Stopping Appium server for FastAPI URL: $fastApiUrl");

                // Ambil semua server dari tabel Device berdasarkan device_group_id
                $devices = Device::where('device_group_id', $deviceGroup->id)
                    ->where('appium_server_status', 2) // Hanya perangkat dengan server yang sedang berjalan
                    ->get();

                foreach ($devices as $device) {
                    $port = $device->server_port;

                    try {
                        $response = $client->post("{$fastApiUrl}/stop-appium", [
                            'json' => ['port' => $port]
                        ]);
                        $result = json_decode($response->getBody(), true);

                        if ($result['status'] === 'success') {
                            $device->appium_server_status = 1; // stopped
                            $device->appium_server_message = $result['message'];
                        } else {
                            $device->appium_server_message = $result['message'];
                        }

                        $device->save();
                    } catch (\Exception $e) {
                        Log::error("Error stopping Appium server on port $port: " . $e->getMessage());
                        $device->appium_server_message = "Error stopping Appium server: " . $e->getMessage();
                        $device->save();
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error("Error in StopAppiumServerFastApi command: " . $e->getMessage());
        }
    }
}
