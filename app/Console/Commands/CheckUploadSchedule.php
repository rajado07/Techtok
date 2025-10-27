<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Upload;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;


class CheckUploadSchedule extends Command
{
    protected $signature = 'run:check-upload-schedule';

    protected $description = 'Check uploads with status 1 and update status if the schedule time has passed';

    public function handle()
    {
        // Get current time
        $now = Carbon::now();

        // Fetch uploads with status 1 where schedule time has passed
        $uploads = Upload::where('status', 1)
            ->where('schedule', '<=', $now)
            ->get();

        foreach ($uploads as $upload) {
            // Update status to 2
            $upload->status = 2;
            $upload->save();

            // Log the update
            Log::info('Updated Upload ID: ' . $upload->id . ' to status 2');
        }

        return 0;
    }
}
