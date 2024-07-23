<?php

namespace App\Http\Controllers;

use App\Models\LiveComment;
use Illuminate\Http\Request;

class LiveCommentController extends Controller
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
                'link' => 'required|string',

                'comment' => 'required|integer',
                'share' => 'required|integer',
                'delay' => 'required|integer',

                'channel_id' => 'required|integer',
                'comment_category_id' => 'required|integer',
                'device_group_id' => 'required|integer',
                'brand_id' => 'required|integer',
            ]);

            $store = new LiveComment;
            $store->profile = $validatedData['profile'];
            $store->type = $validatedData['type'];
            $store->link = $validatedData['link'];

            $store->comment = $validatedData['comment'];
            $store->share = $validatedData['share'];
            $store->delay = $validatedData['delay'];

            $store->channel_id = $validatedData['channel_id'];
            $store->comment_category_id = $validatedData['comment_category_id'];  
            $store->device_group_id = $validatedData['device_group_id'];
            $store->brand_id = $validatedData['brand_id'];
            $store->status = 1; // Set status menjadi ready
            $store->live_status = 93; 
            $store->save();

            return response()->json(['message' => 'Task Added Sucessfully','type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error' ]);
        }

    }


    public function show(LiveComment $liveComment)
    {
        //
    }


    public function edit(string $id)
    {
        $edit = LiveComment::find($id);

        $data = [
            'id' => $edit->id,
            'profile' => $edit->profile,
            'type' => $edit->type,
            'link' => $edit->link,

            'comment' => $edit->comment,
            'share' => $edit->share,
            'delay' => $edit->delay,

            'channel_id' => $edit->channel_id,
            'comment_category_id' => $edit->comment_category_id,
            'device_group_id' => $edit->device_group_id,
            'brand_id' => $edit->brand_id,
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
                'link' => 'required|string',

                'comment' => 'required|integer',
                'share' => 'required|integer',
                'delay' => 'required|integer',

                'channel_id' => 'required|integer',
                'comment_category_id' => 'required|integer',
                'device_group_id' => 'required|integer',
                'brand_id' => 'required|integer',
            ]);
            
            $update = LiveComment::findOrFail($id);
            $update->profile = $validatedData['profile'];
            $update->type = $validatedData['type'];
            $update->link = $validatedData['link'];

            $update->comment = $validatedData['comment'];
            $update->share = $validatedData['share'];
            $update->delay = $validatedData['delay'];

            $update->channel_id = $validatedData['channel_id'];
            $update->comment_category_id = $validatedData['comment_category_id'];  
            $update->device_group_id = $validatedData['device_group_id'];
            $update->brand_id = $validatedData['brand_id'];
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
                $model = LiveComment::find($id); 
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
            $destroy = LiveComment::findOrFail($id);
            $destroy->delete();
    
            return response()->json(['message' => 'Task Deleted Sucessfully', 'type' => 'success' ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage() , 'type' => 'error']);
        }
    }

    public function getLiveComments()
    {
        $liveComments = LiveComment::with(['channel', 'deviceGroup','commentCategory','brand'])
        ->orderBy('updated_at', 'desc')
        ->get()
        ->map(function ($liveComment) {
            return [
                'id' => $liveComment->id,

                'profile' => $liveComment->profile,
                'type' => $liveComment->type,
                'link' => $liveComment->link,

                'comment' => $liveComment->comment,
                'share' => $liveComment->share,
                'delay' => $liveComment->delay,

                'status' => $liveComment->status,
                'live_status' => $liveComment->live_status,

                'message' => $liveComment->message,
                'channel' => $liveComment->channel ? $liveComment->channel->name : null,
                'group' => $liveComment->deviceGroup ? $liveComment->deviceGroup->name : null,
                'category' => $liveComment->commentCategory ? $liveComment->commentCategory->name : null,
                'brand' => $liveComment->brand ? $liveComment->brand->name : null,
               
            ];
        });
    return response()->json($liveComments);
    
    }
}
