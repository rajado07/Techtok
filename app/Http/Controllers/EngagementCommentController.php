<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\EngagementComment;
use Illuminate\Http\Request;

class EngagementCommentController extends Controller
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
                'type' => 'required|string',
                'link' => 'required|string',
                'limit' => 'required|integer',
                'channel_id' => 'required|integer',
                'comment_category_id' => 'required|integer',
                'device_group_id' => 'required|integer',
                'brand_id' => 'required|integer',
            ]);

            // Cek total komentar yang tersedia untuk comment_category_id yang dipilih
            $totalComments = Comment::where('comment_category_id', $validatedData['comment_category_id'])->count();

            // Pastikan limit tidak lebih besar atau sama dengan total komentar
            if ($validatedData['limit'] >= $totalComments) {
                return response()->json([
                    'message' => 'Limit cannot be greater than or equal to the total comments available in the selected comment category.',
                    'type' => 'error'
                ], 400);
            }

            // Jika validasi berhasil, simpan data
            $store = new EngagementComment;
            $store->type = $validatedData['type'];
            $store->link = $validatedData['link'];
            $store->limit = $validatedData['limit'];
            $store->channel_id = $validatedData['channel_id'];
            $store->comment_category_id = $validatedData['comment_category_id'];
            $store->device_group_id = $validatedData['device_group_id'];
            $store->brand_id = $validatedData['brand_id'];
            $store->status = 1; // Set status menjadi ready
            $store->save();

            return response()->json(['message' => 'Task Added Successfully', 'type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed: ' . $e->getMessage(), 'type' => 'error'], 500);
        }
    }

    public function show(EngagementComment $engagementComment)
    {
        //
    }

    public function edit(string $id)
    {
        $edit = EngagementComment::find($id);

        $data = [
            'id' => $edit->id,
            'type' => $edit->type,
            'link' => $edit->link,
            'limit' => $edit->limit,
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
                'type' => 'required|string',
                'link' => 'required|string',
                'limit' => 'required|integer',
                'channel_id' => 'required|integer',
                'comment_category_id' => 'required|integer',
                'device_group_id' => 'required|integer',
                'brand_id' => 'required|integer',
            ]);

            // Cek total komentar yang tersedia untuk comment_category_id yang dipilih
            $totalComments = Comment::where('comment_category_id', $validatedData['comment_category_id'])->count();

            // Pastikan limit tidak lebih besar atau sama dengan total komentar
            if ($validatedData['limit'] >= $totalComments) {
                return response()->json([
                    'message' => 'Limit cannot be greater than or equal to the total comments available in the selected comment category.',
                    'type' => 'error'
                ], 400);
            }

            $update = EngagementComment::findOrFail($id);
            $update->type = $validatedData['type'];
            $update->link = $validatedData['link'];
            $update->limit = $validatedData['limit'];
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
                $model = EngagementComment::find($id);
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

    public function destroy(string $id)
    {
        try {
            $destroy = EngagementComment::findOrFail($id);
            $destroy->delete();

            return response()->json(['message' => 'Task Deleted Sucessfully', 'type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error']);
        }
    }

    public function getEngagementComments()
    {
        $engagementComments = EngagementComment::with(['channel', 'deviceGroup', 'commentCategory', 'brand'])
            ->orderBy('updated_at', 'desc')
            ->get()
            ->map(function ($engagementComment) {
                return [
                    'id' => $engagementComment->id,
                    'type' => $engagementComment->type,
                    'link' => $engagementComment->link,
                    'limit' => $engagementComment->limit,
                    'status' => $engagementComment->status,
                    'message' => $engagementComment->message,
                    'channel' => $engagementComment->channel ? $engagementComment->channel->name : null,
                    'group' => $engagementComment->deviceGroup ? $engagementComment->deviceGroup->name : null,
                    'category' => $engagementComment->commentCategory ? $engagementComment->commentCategory->name : null,
                    'brand' => $engagementComment->brand ? $engagementComment->brand->name : null,

                ];
            });
        return response()->json($engagementComments);
    }
}
