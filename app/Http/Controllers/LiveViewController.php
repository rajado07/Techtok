<?php

namespace App\Http\Controllers;

use App\Models\LiveView;
use Illuminate\Http\Request;

class LiveViewController extends Controller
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
                'profile' => 'required|string',
                'type' => 'required|string',
                'links' => 'required|array',

                'like_count' => 'required|integer',
                'like_speed' => 'required|integer',

                'channel_id' => 'required|integer',
                'device_group_id' => 'required|integer',
            ]);

            $links = $request->input('links', []);
            if (!is_array($links)) {
                $links = explode(',', $links);  // Konversi string ke array jika diperlukan
            }   

            $store = new LiveView;
            $store->profile = $validatedData['profile'];
            $store->type = $validatedData['type'];
            $store->links = implode(',', $links);

            $store->like_count = $validatedData['like_count'];
            $store->like_speed = $validatedData['like_speed'];

            $store->channel_id = $validatedData['channel_id'];
            $store->device_group_id = $validatedData['device_group_id'];
            $store->status = 1; // Set status menjadi ready
            $store->save();

            return response()->json(['message' => 'Task Added Sucessfully','type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error' ]);
        }

    }

    public function show(LiveView $liveViews)
    {
        //
    }


    public function edit(string $id)
    {
        $edit = LiveView::find($id);

        $data = [
            'id' => $edit->id,
            'profile' => $edit->profile,
            'type' => $edit->type,
            'links' => $edit->links,

            'like_count' => $edit->like_count,
            'like_speed' => $edit->like_speed,

            'channel_id' => $edit->channel_id,
            'device_group_id' => $edit->device_group_id,
        ];
        return response()->json($data);
    }


    public function update(Request $request)
    {   
        $id = $request->input('id');

        try {
            $validatedData = $request->validate([
                'profile' => 'required|string',
                'type' => 'required|string',
            
                'like_count' => 'required|integer',
                'like_speed' => 'required|integer',

                'channel_id' => 'required|integer',
                'device_group_id' => 'required|integer',
            ]);

            $links = $request->input('links', []);
            if (!is_array($links)) {
                $links = explode(',', $links);  // Konversi string ke array jika diperlukan
            }   
            
            $update = LiveView::findOrFail($id);
            $update->profile = $validatedData['profile'];
            $update->type = $validatedData['type'];
            $update->links = implode(',', $request->links);

            $update->like_count = $validatedData['like_count'];
            $update->like_speed = $validatedData['like_speed'];

            $update->channel_id = $validatedData['channel_id'];
            $update->device_group_id = $validatedData['device_group_id'];
            $update->save();
    
            return response()->json(['message' => 'Task Updated Successfully', 'type' => 'success']);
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
                $model = LiveView::find($id); 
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

    public function destroy(string $id)
    {
        try {
            $destroy = LiveView::findOrFail($id);
            $destroy->delete();
    
            return response()->json(['message' => 'Task Deleted Sucessfully', 'type' => 'success' ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage() , 'type' => 'error']);
        }
    }

    public function getLiveViews()
    {
        $liveViews = LiveView::with(['channel', 'deviceGroup'])
        ->orderBy('updated_at', 'desc')
        ->get()
        ->map(function ($liveView) {
            return [
                'id' => $liveView->id,

                'profile' => $liveView->profile,
                'type' => $liveView->type,
                'links' => $liveView->links,

                'like_count' => $liveView->like_count,
                'like_speed' => $liveView->like_speed,
                
                'status' => $liveView->status,

                'message' => $liveView->message,
                'channel' => $liveView->channel ? $liveView->channel->name : null,
                'group' => $liveView->deviceGroup ? $liveView->deviceGroup->name : null,
            ];
        });
    return response()->json($liveViews);
    
    }


}
