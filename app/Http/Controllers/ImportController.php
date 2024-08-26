<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithStartRow;
use Illuminate\Support\Collection;
use App\Models\Upload;
use App\Models\Device;
use App\Models\Account;
use App\Models\Comment; // Asumsi bahwa model Comment digunakan

class ImportController extends Controller implements ToCollection, WithStartRow
{
    private $type;
    private $commentCategoryId; // Tambahkan properti untuk menyimpan comment_category_id

    public function import(Request $request)
    {
        // Validasi request
        $validated = $request->validate([
            'file' => 'required|file',
            'type' => 'required|string',
            'comment_category_id' => 'nullable|integer|exists:comment_categories,id', // Validasi untuk comment_category_id
        ]);

        $this->type = $validated['type'];

        if ($this->type === 'comment' && isset($validated['comment_category_id'])) {
            $this->commentCategoryId = $validated['comment_category_id']; // Simpan comment_category_id
        }

        try {
            Excel::import($this, $request->file('file'));

            return response()->json([
                'message' => ucfirst($this->type) . ' Task imported successfully',
                'type' => 'success'
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to import ' . $this->type . ' data: ' . $e->getMessage(), 'type' => 'error']);
        }
    }

    public function collection(Collection $rows)
    {
        if ($this->type === 'upload') {
            $this->importUploads($rows);
        } elseif ($this->type === 'device') {
            $this->importDevices($rows);
        } elseif ($this->type === 'comment') {
            $this->importComments($rows);
        }
    }

    protected function importUploads(Collection $rows)
    {
        foreach ($rows as $row) {
            // Cek jika baris kosong, lewati iterasi ini
            if ($row->filter()->isEmpty()) {
                continue;
            }

            try {
                $account = Account::where('username', $row[1])->first();

                Upload::create([
                    'link' => $row[0],
                    'account_id' => $account ? $account->id : null,
                    'description' => $row[2] ?? null,
                    'products' => $row[3] ?? null,
                    'sound' => $row[4] ?? null,
                    'volume' => $row[5] ?? null,
                    'schedule' =>  $row[6] ?? null,
                    'type' => 'mobile_schedule_upload',
                    'name' => 'Upload Video',
                    'status' => $account ? 1 : 6, // Set status menjadi 6 jika account tidak ditemukan
                ]);
            } catch (\Exception $e) {
                Log::error("Failed to import upload row: " . $e->getMessage());
            }
        }
    }

    protected function importDevices(Collection $rows)
    {
        foreach ($rows as $row) {
            Device::create([
                'no_hp' => $row[0],
                'name' => $row[1],
                'type' => $row[2],
                'serial_number' => $row[3],
                'system_port' => $row[4],
                'server_port' => $row[5],
                'total_profile' => $row[6],
            ]);
        }
    }

    protected function importComments(Collection $rows)
    {
        foreach ($rows as $row) {
            try {
                // Skip the row if the comment (row[0]) is empty
                if (empty($row[0])) {
                    continue;
                }

                // Check if the comment already exists in the same category
                $existingComment = Comment::where('comment', $row[0])
                    ->where('comment_category_id', $this->commentCategoryId)
                    ->first();

                // If the comment exists, skip to the next row
                if ($existingComment) {
                    continue;
                }

                // Create the comment if it does not exist
                Comment::create([
                    'comment' => $row[0], // Assuming column 0 contains the comment
                    'comment_category_id' => $this->commentCategoryId, // Use the comment_category_id provided in the request
                    // Add other fields as needed
                ]);
            } catch (\Exception $e) {
                Log::error("Failed to import comment row: " . $e->getMessage());
            }
        }
    }

    public function startRow(): int
    {
        return 2; // Assuming the first row is the header
    }
}
