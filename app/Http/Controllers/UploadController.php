<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\Upload;
use Carbon\Carbon;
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
            $uploads->name = 'Upload Video';
            $uploads->type = 'mobile_schedule_upload';
            $uploads->status = 1; // Set status menjadi ready
            $uploads->save();

            return response()->json(['message' => 'Task Added Sucessfully', 'type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error']);
        }
    }

    public function show(string $id) {}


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

    public function update(Request $request)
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

            // Cek apakah status sebelumnya adalah 6, atau not found , jika di perbaiki dengan account yang baru , maka update status nya jadi 1
            if ($uploads->status == 6) {
                $uploads->status = 1; // Update status menjadi 1
            }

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
                'message' => $successMessage,
                'type' => 'success'
            ]);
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
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error']);
        }
    }

    public function destroy($id)
    {
        try {
            $upload = Upload::findOrFail($id);
            $upload->delete();

            return response()->json(['message' => 'Task Deleted Sucessfully', 'type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error']);
        }
    }

    public function getUploads()
    {
        $uploads = Upload::with(['account.device'])
            ->orderBy('updated_at', 'desc')
            ->whereIn('status', [1, 2, 3, 6])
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

    public function getUploadsComplete()
    {
        $uploads = Upload::with(['account.device'])
            ->where('status', 5)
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
                    'posted_time' => $upload->updated_at,
                ];
            });
        return response()->json($uploads);
    }

    public function getUploadsStatus()
    {
        // Mengambil jumlah uploads berdasarkan status yang ditentukan
        $statusCounts = Upload::select('status', DB::raw('count(*) as total'))
            ->whereIn('status', [1, 2, 3, 4, 5, 6])
            ->groupBy('status')
            ->get()
            ->keyBy('status')
            ->map(function ($item) {
                return $item->total;
            });

        $allStatusCounts = collect([1, 2, 3, 4, 5, 6])->mapWithKeys(function ($status) use ($statusCounts) {
            return [$status => $statusCounts->get($status, 0)];
        });

        return response()->json($allStatusCounts);
    }

    public function getExceptionDetails(Request $request)
    {
        $id = $request->input('id');

        if (!$id) {
            return response()->json(['error' => 'ID is required'], 400);
        }

        $upload = Upload::with('account.device.deviceGroup')->find($id);

        if (!$upload) {
            return response()->json(['error' => 'Upload record not found'], 404);
        }

        $fastApiUrl = optional($upload->account->device->deviceGroup)->fast_api_url;

        if (!$fastApiUrl) {
            $fastApiUrl = "http://127.0.0.1:8000";
        }

        $fastApiEndpoint = "{$fastApiUrl}/screenshot/{$id}";

        try {
            $response = Http::get($fastApiEndpoint);

            $data = [
                'exceptionMessage' => $upload->message,
            ];

            if ($response->successful() && isset($response->json()['imageUrl'])) {
                $imageUrl = $response->json()['imageUrl'];

                // Replace only the base URL (http://127.0.0.1:8000) with the new HTTPS URL
                $newBaseUrl = "https://server-automation-1.urlnya.com";
                $imageUrl = preg_replace('/^http:\/\/127\.0\.0\.1:\d+/', $newBaseUrl, $imageUrl);

                $data['imageUrl'] = $imageUrl;
            } else {
                $data['imageUrl'] = null;
            }

            return response()->json($data);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Exception occurred while fetching data from FastAPI', 'message' => $e->getMessage()], 500);
        }
    }


    public function getUploadSuccessHistory()
    {
        // Get the last 30 days
        $dates = collect();
        for ($i = 29; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->format('Y/m/d');
            $dates->put($date, 0); // Initialize with 0 counts
        }

        // Fetch and group data using Eloquent ORM
        $uploads = Upload::where('status', 5)
            ->where('updated_at', '>=', Carbon::now()->subDays(30)->startOfDay())
            ->get()
            ->groupBy(function ($date) {
                return Carbon::parse($date->updated_at)->format('Y/m/d'); // Group by date
            });

        // Fill the dates with the actual data from the ORM
        foreach ($uploads as $date => $uploadGroup) {
            $dates->put($date, $uploadGroup->count());
        }

        // Sort the dates by the key (date) in ascending order
        $dates = $dates->sortKeys();

        // Prepare the data for the chart
        $historicalData['categories'] = $dates->keys()->values()->toArray(); // Sorted categories
        $historicalData['series'] = [
            'name' => 'Upload Success',
            'data' => $dates->values()->toArray()
        ];

        return response()->json($historicalData);
    }
}
