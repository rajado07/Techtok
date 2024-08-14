<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class LogController extends Controller
{
    private function getLogDirectory()
    {
        $projectPath = env('PROJECT_PATH', base_path());
        return rtrim($projectPath, '/') . '/storage/logs/';
    }

    public function getLogList()
    {
        $logDirectory = $this->getLogDirectory();
        $files = scandir($logDirectory);

        // Filter untuk mendapatkan hanya file log
        $logFiles = array_filter($files, function ($file) use ($logDirectory) {
            return is_file($logDirectory . '/' . $file) && pathinfo($file, PATHINFO_EXTENSION) == 'log';
        });

        // Opsional: untuk mendapatkan hanya nama file tanpa path lengkap
        $logFiles = array_values($logFiles); // Reset keys

        return response()->json($logFiles);
    }

    public function showLogs($logFileName)
    {
        $logDirectory = $this->getLogDirectory();
        $logFile = $logDirectory . $logFileName;  // Dynamic path to the log file

        if (!file_exists($logFile)) {
            return response()->json(['error' => 'Log file does not exist.'], 404);
        }

        $lines = 5000; // Number of lines to retrieve

        // Execute tail command to get the last 5000 lines
        $logContent = shell_exec("tail -n {$lines} " . escapeshellarg($logFile));

        if ($logContent === null) {
            return response()->json(['error' => 'Failed to retrieve log content.'], 500);
        }

        // Split content into lines, and remove extra spaces or empty lines
        $logEntries = array_filter(array_map('trim', explode("\n", trim($logContent))));

        $logs = [];
        $currentLog = [];

        if ($logFileName === 'laravel.log') {
            foreach ($logEntries as $entry) {
                // Laravel log format
                if (preg_match('/\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] (\w+\.\w+): (.*)/', $entry, $matches)) {
                    if (!empty($currentLog)) {
                        $logs[] = $currentLog;
                    }

                    $currentLog = [
                        'date' => $matches[1],
                        'type' => $matches[2],
                        'message' => $matches[3]
                    ];
                } else {
                    if (!empty($currentLog)) {
                        $currentLog['message'] .= "\n" . $entry;
                    }
                }
            }
        } elseif ($logFileName === 'worker.log') {
            foreach ($logEntries as $entry) {
                // Worker log format with more general regex
                if (preg_match('/^(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\s+([^\s]+)\s+(.*)$/', $entry, $matches)) {
                    if (!empty($currentLog)) {
                        $logs[] = $currentLog;
                    }

                    $currentLog = [
                        'date' => $matches[1],
                        'type' => 'local.INFO', // Set 'info' as type since this format does not have a type
                        'message' => $matches[2] . ' ' . $matches[3]
                    ];
                } else {
                    if (!empty($currentLog)) {
                        $currentLog['message'] .= "\n" . $entry;
                    }
                }
            }
        }

        // Add the last log entry to the logs array
        if (!empty($currentLog)) {
            $logs[] = $currentLog;
        }

        // Reverse the array to show the latest logs first
        $logs = array_reverse($logs);

        // Return the logs as JSON
        return response()->json($logs);
    }
}