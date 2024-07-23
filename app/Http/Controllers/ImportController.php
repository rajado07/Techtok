<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithStartRow;
use Illuminate\Support\Collection;
use App\Models\Upload;
use App\Models\Device;
use App\Models\Account;

class ImportController extends Controller implements ToCollection, WithStartRow
{
    private $type;

    public function import(Request $request)
    {
        // Validasi request
        $validated = $request->validate([
            'file' => 'required|file',
            'type' => 'required|string',
        ]);

        $this->type = $validated['type'];
        
        try {
            Excel::import($this, $request->file('file'));

            return response()->json([
                'message' => ucfirst($this->type) . ' Task imported successfully','type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to import ' . $this->type . ' data: ' . $e->getMessage(),'type' => 'error']);
        }
    }

    public function collection(Collection $rows)
    {
        if ($this->type === 'upload') {
            $this->importUploads($rows);
        } elseif ($this->type === 'device') {
            $this->importDevices($rows);
        }
    }

    protected function importUploads(Collection $rows)
    {
        foreach ($rows as $row) {
            try {
                $account = Account::where('username', $row[1])->firstOrFail();
                
                Upload::create([
                    'link' => $row[0],            
                    'account_id' => $account->id,
                    'description' => $row[2] ?? null,
                    'products' => $row[3] ?? null,
                    'sound' => $row[4] ?? null,
                    'volume' => $row[5] ?? null,
                    'schedule' =>  $row[6] ?? null, 
                    'status' => 1,
                ]);
            } catch (\Exception $e) {
                \Log::error("Failed to import upload row: " . $e->getMessage());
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

    public function startRow(): int
    {
        return 2; // Assuming the first row is the header
    }
}
