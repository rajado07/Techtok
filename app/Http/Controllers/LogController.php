<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http; // Import HTTP client
use App\Models\DeviceGroup; // Import the DeviceGroup model

class LogController extends Controller
{
    private function getLogDirectory()
    {
        $projectPath = env('PROJECT_PATH', base_path());
        return rtrim($projectPath, '/') . '/storage/logs/';
    }

    public function getLogList()
    {
        // Step 1: Get the local log files
        $logDirectory = $this->getLogDirectory();
        $files = scandir($logDirectory);

        // Filter to get only log files
        $logFiles = array_filter($files, function ($file) use ($logDirectory) {
            return is_file($logDirectory . '/' . $file) && pathinfo($file, PATHINFO_EXTENSION) == 'log';
        });

        // Reset keys for logFiles array
        $logFiles = array_values($logFiles);

        // Step 2: Fetch the logs from FastAPI
        $fastAPIUrls = DeviceGroup::distinct()->pluck('fast_api_url');

        $fastAPILogs = [];

        foreach ($fastAPIUrls as $url) {
            try {
                $response = Http::get($url . '/logs');

                if ($response->successful()) {
                    $apiLogs = $response->json();

                    // Validate that the response is an array of log names
                    if (is_array($apiLogs)) {
                        foreach ($apiLogs as $logName) {
                            if (is_string($logName) && !in_array($logName, $fastAPILogs)) {
                                $fastAPILogs[] = $logName;
                            }
                        }
                    } else {
                        // Handle unexpected data format
                        $fastAPILogs[] = 'Invalid data format from FastAPI at ' . $url;
                    }
                } else {
                    // Log the error with the response status and message
                    $fastAPILogs[] = 'Failed to retrieve logs from FastAPI at ' . $url . ' with status ' . $response->status();
                }
            } catch (\Exception $e) {
                // Log the exception message
                $fastAPILogs[] = 'Error contacting FastAPI at ' . $url . ': ' . $e->getMessage();
            }
        }

        // Step 3: Combine local log files and FastAPI logs
        $combinedLogs = array_unique(array_merge($logFiles, $fastAPILogs));

        // Return the combined logs as JSON
        return response()->json($combinedLogs);
    }

    public function showLogs($logFileName)
    {
        // Check if the log file is local or needs to be fetched from FastAPI
        $logDirectory = $this->getLogDirectory();
        $logFile = $logDirectory . $logFileName;  // Dynamic path to the log file

        if (file_exists($logFile)) {
            // Local log file handling
            $lines = 500; // Number of lines to retrieve

            // Execute tail command to get the last 500 lines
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
        } else {
            // FastAPI log handling
            $fastAPIUrls = DeviceGroup::distinct()->pluck('fast_api_url');
            $mergedLogs = [];

            foreach ($fastAPIUrls as $url) {
                try {
                    $response = Http::get($url . '/logs/' . $logFileName); // Fetching specific log file by name

                    if ($response->successful()) {
                        $fastAPILogContent = $response->json();

                        if (isset($fastAPILogContent['content'])) {
                            // Process the content from FastAPI response
                            foreach ($fastAPILogContent['content'] as $entry) {
                                if (preg_match('/^(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}),\d{3} - (\w+) - (.*)$/', $entry, $matches)) {
                                    $mergedLogs[] = [
                                        'date' => $matches[1],
                                        'type' => $url . '.' . $matches[2], // Prepend the FastAPI URL to the type
                                        'message' => $matches[3]
                                    ];
                                }
                            }
                        }
                    }
                } catch (\Exception $e) {
                    continue; // Try next FastAPI server if current one fails
                }
            }

            if (!empty($mergedLogs)) {
                // Reverse the array to show the latest logs first
                $mergedLogs = array_reverse($mergedLogs);

                return response()->json($mergedLogs);
            } else {
                return response()->json(['error' => 'Log file not found in local or FastAPI servers.'], 404);
            }
        }
    }
}
