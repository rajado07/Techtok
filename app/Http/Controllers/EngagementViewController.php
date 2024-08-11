<?php

namespace App\Http\Controllers;

use App\Models\EngagementView;
use Illuminate\Http\Request;

class EngagementViewController extends Controller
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
                'channel_id' => 'required|integer',
                'type' => 'required|string',
                'device_group_id' => 'required|integer',
                'usernames' => 'required|array',
            ]);

            $usernames = $request->input('usernames', []);
            if (!is_array($usernames)) {
                $usernames = explode(',', $usernames);  // Konversi string ke array jika diperlukan
            }

            $engagementViews = new EngagementView;
            $engagementViews->channel_id = $validatedData['channel_id'];
            $engagementViews->type = $validatedData['type'];
            $engagementViews->usernames = implode(',', $usernames);
            $engagementViews->device_group_id = $validatedData['device_group_id'];
            $engagementViews->status = 1; // Set status menjadi ready
            $engagementViews->views = 0;
            $engagementViews->save();

            return response()->json(['message' => 'Task Added Sucessfully', 'type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error']);
        }
    }

    public function show(string $id)
    {
        //
    }

    public function edit(string $id)
    {
        $engagmentView = EngagementView::find($id);

        $data = [
            'id' => $engagmentView->id,
            'channel_id' => $engagmentView->channel_id,
            'type' => $engagmentView->type,
            'device_group_id' => $engagmentView->device_group_id,
            'usernames' => $engagmentView->usernames,
        ];
        return response()->json($data);
    }

    public function update(Request $request)
    {
        $id = $request->input('id');

        try {
            $validatedData = $request->validate([
                'channel_id' => 'required|integer',
                'type' => 'required|string',
                'device_group_id' => 'required|integer',
            ]);

            $usernames = $request->input('usernames', []);
            if (!is_array($usernames)) {
                $usernames = explode(',', $usernames);
            }

            $engagementView = EngagementView::findOrFail($id);
            $engagementView->channel_id = $validatedData['channel_id'];
            $engagementView->type = $validatedData['type'];
            $engagementView->usernames = implode(',', $request->usernames);
            $engagementView->device_group_id = $validatedData['device_group_id'];
            $engagementView->save();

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
                $model = EngagementView::find($id);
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
            $engagementView = EngagementView::findOrFail($id);
            $engagementView->delete();

            return response()->json(['message' => 'Task Deleted Sucessfully', 'type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error']);
        }
    }

    public function getEngagementViews()
    {
        $engagementViews = EngagementView::with(['channel', 'deviceGroup'])
            ->orderBy('updated_at', 'desc')
            ->get()
            ->map(function ($engagementView) {
                return [
                    'id' => $engagementView->id,
                    'channel' => $engagementView->channel ? $engagementView->channel->name : null,
                    'group' => $engagementView->deviceGroup ? $engagementView->deviceGroup->name : null,
                    'usernames' => $engagementView->usernames,
                    'type' => $engagementView->type,
                    'views' => $engagementView->views,
                    'status' => $engagementView->status,
                    'message' => $engagementView->message,
                ];
            });
        return response()->json($engagementViews);
    }

}
