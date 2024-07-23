<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Device;
use Symfony\Component\Process\Process;
use Illuminate\Support\Facades\Log;

class KillAppiumServer extends Command
{
    protected $signature = 'appium:kill';
    protected $description = 'Kill Appium server if running';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        Log::info("Starting Appium kill command");

        // Ambil semua server dari tabel Device
        $devices = Device::all();

        // Periksa dan bunuh server Appium berdasarkan server_port
        foreach ($devices as $device) {
            $port = $device->server_port;
            // Log::info("Checking and killing server on port $port");

            $result = $this->checkPort($port);

            if ($result === 'node') {
                if ($this->killAppiumServer($port)) {
                    Log::info("Appium server on port $port killed successfully.");
                    $device->appium_server_status = 1; // stopped
                    $device->appium_server_message = "Port is available.";
                } else {
                    Log::warning("Failed to kill Appium server on port $port.");
                }
            } elseif ($result !== 'available') {
                Log::warning("Port $port is occupied by another process: $result.");
                $device->appium_server_status = 3; // conflict
                $device->appium_server_message = "Port $port is occupied by another process: $result.";
            }

            $device->save();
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

    private function killAppiumServer($port)
    {
        // Log::info("Running lsof to find node process on port $port");
        $process = new Process(["lsof", "-t", "-i", ":$port", "-a", "-c", "node"]);
        $process->run();

        if ($process->isSuccessful()) {
            $pids = explode("\n", trim($process->getOutput()));
            foreach ($pids as $pid) {
                if (!empty($pid)) {
                    // Log::info("Killing node process with PID $pid on port $port");
                    $killProcess = new Process(["kill", "-9", $pid]);
                    $killProcess->run();
                    if ($killProcess->isSuccessful()) {
                        Log::info("Process $pid killed successfully.");
                    } else {
                        Log::error("Failed to kill process $pid.");
                        return false;
                    }
                }
            }
            return true;
        }

        Log::warning("No node process found running on port $port.");
        return false;
    }
}
