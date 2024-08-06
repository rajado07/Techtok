<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Device;
use App\Models\DeviceGroup;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class CheckAndStartAppiumServerFastApi extends Command
{
    protected $signature = 'appium:check-and-start-fastapi';
    protected $description = 'Check and start Appium server through FastAPI';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        Log::info("Starting CheckAndStartAppiumServerFastApi command");

        $client = new Client();

        try {
            // Mengambil semua URL unik dari DeviceGroup
            $deviceGroups = DeviceGroup::select('fast_api_url', 'id')->distinct()->get();

            foreach ($deviceGroups as $deviceGroup) {
                $fastApiUrl = $deviceGroup->fast_api_url;
                Log::info("Checking and starting Appium server for FastAPI URL: $fastApiUrl");

                // Ambil semua server dari tabel Device berdasarkan device_group_id
                $devices = Device::where('device_group_id', $deviceGroup->id)->get();

                // Periksa status port untuk semua perangkat
                foreach ($devices as $device) {
                    $port = $device->server_port;

                    // Mengirim permintaan ke FastAPI untuk memeriksa status port
                    try {
                        $response = $client->get("{$fastApiUrl}/check-port/{$port}");
                        $result = json_decode($response->getBody(), true);

                        if ($result['status'] === 'running') {
                            $device->appium_server_status = 2; // running
                            $device->appium_server_message = $result['message'];
                        } elseif ($result['status'] === 'available') {
                            $device->appium_server_status = 1; // stopped
                            $device->appium_server_message = $result['message'];
                        } else {
                            $device->appium_server_status = 3; // conflict
                            $device->appium_server_message = $result['message'];
                        }

                        $device->save();
                    } catch (\Exception $e) {
                        Log::error("Error checking port $port: " . $e->getMessage());
                        $device->appium_server_status = 3; // conflict
                        $device->appium_server_message = "Error checking port: " . $e->getMessage();
                        $device->save();
                    }
                }

                // Jalankan server Appium hanya untuk perangkat dengan status stopped
                foreach ($devices as $device) {
                    if ($device->appium_server_status === 1) {
                        $port = $device->server_port;

                        try {
                            $response = $client->post("{$fastApiUrl}/start-appium", [
                                'json' => ['port' => $port]
                            ]);
                            $result = json_decode($response->getBody(), true);

                            if ($result['status'] === 'success') {
                                $device->appium_server_status = 2; // running
                                $device->appium_server_message = $result['message'];
                            } else {
                                $device->appium_server_status = 1; // stopped
                                $device->appium_server_message = "Failed to start Appium server.";
                            }

                            $device->save();
                        } catch (\Exception $e) {
                            Log::error("Error starting Appium server on port $port: " . $e->getMessage());
                            $device->appium_server_status = 1; // stopped
                            $device->appium_server_message = "Error starting Appium server: " . $e->getMessage();
                            $device->save();
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error("Error in CheckAndStartAppiumServerFastApi command: " . $e->getMessage());
        }
    }
}
