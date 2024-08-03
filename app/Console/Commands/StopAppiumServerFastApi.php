<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Device;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class StopAppiumServerFastApi extends Command
{
    protected $signature = 'appium:stop-fastapi';
    protected $description = 'Stop Appium server through FastAPI';

    private $fastApiUrl = 'http://127.0.0.1:8000'; // Ganti dengan URL FastAPI Anda

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        Log::info("Starting StopAppiumServerFastApi command");

        // Ambil semua server dari tabel Device
        $devices = Device::where('appium_server_status', 2)->get(); // Hanya perangkat dengan server yang sedang berjalan
        $client = new Client();

        foreach ($devices as $device) {
            $port = $device->server_port;

            try {
                $response = $client->post("{$this->fastApiUrl}/stop-appium", [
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
}
