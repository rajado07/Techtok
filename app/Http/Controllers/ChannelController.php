<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use Illuminate\Http\Request;



class ChannelController extends Controller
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
                'name' => 'required|string',
                'description' => 'nullable|string',
            ]);

            $channels = new Channel;
            $channels->name = $validatedData['name'];
            $channels->description = $validatedData['description'];
            $channels->save();

            return response()->json(['message' => 'Channel Added Sucessfully', 'type' => 'success']);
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
        $channel = Channel::findOrFail($id);

        $data = [
            'name' => $channel->name,
            'description' => $channel->description,
        ];
        return response()->json($data);
    }

    public function update(Request $request)
    {
        $id = $request->input('id');

        try {
            $validatedData = $request->validate([
                'name' => 'required|string',
                'description' => 'nullable|string',
            ]);

            $channels = Channel::findOrFail($id);

            $channels->fill($validatedData);

            if ($channels->isDirty()) {
                $channels->save();
                return response()->json(['message' => 'Channel Updated Successfully', 'type' => 'success']);
            } else {
                return response()->json(['message' => 'No changes made', 'type' => 'warning']);
            }

        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error']);
        }
    }

    public function destroy(string $id)
    {
        try {
            $channel = Channel::findOrFail($id);
            $channel->delete();

            return response()->json(['message' => 'Channel Deleted Sucessfully', 'type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error']);
        }
    }

    public function getChannels()
    {

        $channels = Channel::all();

        return response()->json($channels);
    }
}
