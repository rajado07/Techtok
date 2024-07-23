<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class LogController extends Controller
{

    public function getLogList()
    {
        $logDirectory = '/home/rajab/laravel/myproject/techtok/log/';
        $files = scandir($logDirectory);

        // Filter untuk mendapatkan hanya file log
        $logFiles = array_filter($files, function ($file) use ($logDirectory) {
            return is_file($logDirectory . $file) && pathinfo($file, PATHINFO_EXTENSION) == 'log';
        });

        // Opsional: untuk mendapatkan hanya nama file tanpa path lengkap
        $logFiles = array_values($logFiles); // Reset keys

        return response()->json($logFiles);
    }
    
    public function showLogs($logFileName)
    {
        $logFile = '/home/rajab/laravel/myproject/techtok/log/' . $logFileName;  // Dynamic path to the log file

        if (!file_exists($logFile)) {
            return response()->json(['error' => 'Log file does not exist.'], 404);
        }

        $lines = 5000; // Number of lines to retrieve

        // Execute tail command to get the last 10000 lines
        $logContent = shell_exec("tail -n {$lines} " . escapeshellarg($logFile));

        // Split content into lines
        $logEntries = explode("\n", trim($logContent));
        $logs = [];

        foreach ($logEntries as $entry) {
            // Parse each line with the format: 2024-01-23 23:12:35,000 - INFO - Message here
            if (preg_match('/(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2},\d{3}) - (\w+) - (.*)/', $entry, $matches)) {
                $logs[] = [
                    'date' => $matches[1],
                    'type' => $matches[2],
                    'message' => $matches[3]
                ];
            }
        }

        // Return the logs as JSON
        return response()->json($logs);
    }


}
