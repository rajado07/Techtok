<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Device;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class CheckAndStartAppiumServerFastApi extends Command
{
    protected $signature = 'appium:check-and-start-fastapi';
    protected $description = 'Check and start Appium server through FastAPI';

    private $fastApiUrl = 'http://127.0.0.1:8000'; // Ganti dengan URL FastAPI Anda

    public function __construct()
    {
        parent::__construct();
    }
    public function handle()
    {
        Log::info("Starting CheckAndStartAppiumServerFastApi command");

        // Ambil semua server dari tabel Device
        $devices = Device::all();
        $client = new Client();

        // Periksa status port untuk semua perangkat
        foreach ($devices as $device) {
            $port = $device->server_port;

            // Mengirim permintaan ke FastAPI untuk memeriksa status port
            try {
                $response = $client->get("{$this->fastApiUrl}/check-port/{$port}");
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
                    $response = $client->post("{$this->fastApiUrl}/start-appium", [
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
}
