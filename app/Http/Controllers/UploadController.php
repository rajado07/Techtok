<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Upload;
use Illuminate\Support\Facades\DB;

class UploadController extends Controller
{

    public function index()
    {
        //
    }


    public function create()
    {
        //
    }


    public function store(Request $request)
    {   
        try {
            $validatedData = $request->validate([
                'account_id' => 'required|integer',
                'link' => 'required|url',
                'description' => 'nullable|string',
                'products' => 'nullable|string',
                'sound' => 'nullable|url',
                'volume' => 'nullable|integer',
                'schedule' => 'nullable|date',
            ]);

            $uploads = new Upload;
            $uploads->account_id = $validatedData['account_id']; 
            $uploads->link = $validatedData['link']; 
            $uploads->description = $validatedData['description']; 
            $uploads->products = $validatedData['products']; 
            $uploads->sound = $validatedData['sound'];
            $uploads->volume = $validatedData['volume'];
            $uploads->schedule = $validatedData['schedule'];
            $uploads->status = 1; // Set status menjadi ready
            $uploads->save();

            return response()->json(['message' => 'Task Added Sucessfully','type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error' ]);
        }

    }

    public function show(string $id)
    {
       
    }


    public function edit($id)
    {
        $upload = Upload::with('account.device')->findOrFail($id);

        $data = [
            'id' => $upload->id,
            'no_hp' => $upload->account->device->no_hp ?? null, // Read-only
            'account_id' => $upload->account_id,
            'link' => $upload->link,
            'description' => $upload->description,
            'products' => $upload->products,
            'sound' => $upload->sound,
            'volume' => $upload->volume,
            'schedule' => $upload->schedule,
        ];
        return response()->json($data);
    }

    public function update(Request $request )
    {   
        $id = $request->input('id');

        try {
            $validatedData = $request->validate([
                'account_id' => 'required|integer',
                'link' => 'required|url',
                'description' => 'nullable|string',
                'products' => 'nullable|string',
                'sound' => 'nullable|url',
                'volume' => 'nullable|integer',
                'schedule' => 'nullable|date',
            ]);

            $uploads = Upload::findOrFail($id); 

            $uploads->fill($validatedData);

            if ($uploads->isDirty()) {
                $uploads->save();
                return response()->json(['message' => 'Task Updated Successfully', 'type' => 'success']);
            } else {
                return response()->json(['message' => 'No changes made', 'type' => 'warning']);
            }

        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error']);
        }
    }

    public function updateStatus(Request $request)
    {
        $ids = $request->input('ids'); 
        $type = $request->input('type');
        $status = $request->input('status');
        
        $updateCount = 0;

        try {
            foreach ($ids as $id) {
                $model = Upload::find($id); 
                if ($model) {
                    $model->status = $status;
                    $model->save();
                    $updateCount++; 
                }
            }
            
            $successMessage = "Updated successfully.";
            if ($type == 'start') {
                $successMessage = "$updateCount Task started successfully.";
            } elseif ($type == 'archived') {
                $successMessage = "$updateCount Task archived successfully.";
            }

            return response()->json([
                'message' => $successMessage, 'type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed: ' . $e->getMessage(), 'type' => 'error']);
        }
    }

    public function runAll()
    {
        try {
            $updatedCount = Upload::where('status', 4)->update(['status' => 2]);
    
            return response()->json(['message' => "{$updatedCount} Task started successfully", 'type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(),'type' => 'error']);
        }
    }

    public function destroy($id)
    {
        try {
            $upload = Upload::findOrFail($id);
            $upload->delete();
    
            return response()->json(['message' => 'Task Deleted Sucessfully', 'type' => 'success' ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage() , 'type' => 'error']);
        }
    }

    public function getUploads()
    {
        $uploads = Upload::with(['account.device'])
            ->orderBy('updated_at', 'desc')
            ->whereIn('status', [1,2,3,4])
            ->get()
            ->map(function ($upload) {
                return [
                    'id' => $upload->id,
                    'no_hp' => $upload->account->device->no_hp ?? null,
                    'username' => $upload->account->username ?? null,
                    'link' => $upload->link,
                    'description' => $upload->description,
                    'products' => $upload->products,
                    'sound' => $upload->sound,
                    'volume' => $upload->volume,
                    'schedule' => $upload->schedule,
                    'status' => $upload->status,
                    'message' => $upload->message,
                ];
            });
        return response()->json($uploads);
    }

    public function getUploadsException()
    {
        $uploads = Upload::with(['account.device'])
            ->where('type', 'scheduleupload')
            ->where('status', 4)
            ->orderBy('updated_at', 'desc')
            ->get()
            ->map(function ($upload) {
                return [
                    'id' => $upload->id,
                    'no_hp' => $upload->account->device->no_hp ?? null,
                    'username' => $upload->account->username ?? null,
                    'link' => $upload->link,
                    'description' => $upload->description,
                    'products' => $upload->products,
                    'sound' => $upload->sound,
                    'volume' => $upload->volume,
                    'schedule' => $upload->schedule,
                    'status' => $upload->status,
                ];
            });
        return response()->json($uploads);
    }

    public function getUploadsStatus()
    {
        // Mengambil jumlah uploads berdasarkan status yang ditentukan
        $statusCounts = Upload::select('status', DB::raw('count(*) as total'))
            ->whereIn('status', [1,2,3,4,98,99])  // Mengambil status 1, 2, 3, 4, 98, dan 99
            ->groupBy('status')
            ->get()
            ->keyBy('status')
            ->map(function($item) {
                return $item->total;
            });

        // Memastikan semua status yang diambil ([1,2,3,4,98,99]) ada dalam hasil, meski jumlahnya 0
        $allStatusCounts = collect([1, 2, 3, 4, 98, 99])->mapWithKeys(function($status) use ($statusCounts) {
        return [$status => $statusCounts->get($status, 0)];
        });

        return response()->json($allStatusCounts);
    }

}
