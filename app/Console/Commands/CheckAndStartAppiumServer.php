<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Device;
use Symfony\Component\Process\Process;
use Illuminate\Support\Facades\Log;

class CheckAndStartAppiumServer extends Command
{
    protected $signature = 'appium:check-and-start';
    protected $description = 'Check and start Appium server if not running';

    private $appiumPath = '/mnt/c/Users/Muhammad-Rajab-AM/AppData/Roaming/npm/appium'; // Path lengkap ke executable appium

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        Log::info("Starting Appium check-and-start command");

        // Ambil semua server dari tabel Device
        $devices = Device::all();

        // Pertama, periksa status port untuk semua perangkat
        foreach ($devices as $device) {
            $port = $device->server_port;
            // Log::info("Checking port $port");

            $result = $this->checkPort($port);

            if ($result === 'node') {
                // Log::info("Port $port is active and running as node.");
                $device->appium_server_status = 2; // running
                $device->appium_server_message = "Appium server is running.";
            } elseif ($result === 'available') {
                // Log::info("Port $port is available.");
                $device->appium_server_status = 1; // stopped
                $device->appium_server_message = "Port is available.";
            } else {
                // Log::warning("Port $port is occupied by another process: $result");
                $device->appium_server_status = 3; // conflict
                $device->appium_server_message = "Port $port is occupied by another process: $result.";
            }

            $device->save();
        }

        // Kemudian, coba jalankan server Appium hanya untuk perangkat dengan status stopped
        foreach ($devices as $device) {
            if ($device->appium_server_status === 1) {
                $port = $device->server_port;
                // Log::info("Starting Appium server on available port $port.");
                $success = $this->startAppiumServer($port);

                if ($success) {
                    $device->appium_server_status = 2; // running
                    $device->appium_server_message = "Appium server started successfully.";
                } else {
                    $device->appium_server_status = 1; // stopped
                    $device->appium_server_message = "Failed to start Appium server.";
                }

                $device->save();
            }
        }
    }

    private function checkPort($port)
    {
        // Log::info("Running lsof on port $port");
        $process = new Process(["lsof", "-i", ":$port"]);
        $process->run();

        if ($process->isSuccessful()) {
            $output = $process->getOutput();
            // Log::info("lsof output: $output");
            if (strpos($output, 'node') !== false) {
                return 'node';
            } else {
                preg_match('/COMMAND\s+PID\s+USER\s+FD\s+TYPE\s+DEVICE\s+SIZE\/OFF\s+NODE\s+NAME\n(\S+)/', $output, $matches);
                if (!empty($matches[1])) {
                    return $matches[1];
                }
            }
        }
        return 'available';
    }

    private function startAppiumServer($port)
    {
        Log::info("Starting Appium server on port $port");
        $command = sprintf('nohup %s -p %d > /dev/null 2>&1 &', $this->appiumPath, $port);
        $process = new Process(['bash', '-c', $command]);
        $process->start();
        return true;
    }
}
