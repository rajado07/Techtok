<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Device;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;

class CheckUsbConnectionsFastApi extends Command
{
    protected $signature = 'usb:check-connections-fastapi';
    protected $description = 'Check USB connection status through FastAPI';

    private $fastApiUrl = 'http://127.0.0.1:8000'; // Ganti dengan URL FastAPI Anda

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        Log::info("Starting CheckUsbConnectionsFastApi command");

        $client = new Client();

        try {
            // Mengirim permintaan ke FastAPI untuk memeriksa status koneksi USB
            $response = $client->get("{$this->fastApiUrl}/check-usb-connections");
            $devicesStatus = json_decode($response->getBody(), true);

            // Memperbarui status koneksi USB di database
            foreach ($devicesStatus as $deviceId => $status) {
                $device = Device::where('serial_number', $deviceId)->first();
                if ($device) {
                    $device->usb_connection_status = $status;
                    $device->save();
                } else {
                    Log::warning("Device with serialnumber $deviceId not found in database.");
                }
            }

            // Memperbarui status perangkat yang tidak terdeteksi
            Device::whereNotIn('serial_number', array_keys($devicesStatus))->update([
                'usb_connection_status' => 'not_connected'
            ]);

        } catch (\Exception $e) {
            Log::error("Error checking USB connections: " . $e->getMessage());
        }
    }
}
