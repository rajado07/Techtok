<?php

namespace App\Http\Controllers;

use App\Models\Action;
use Illuminate\Http\Request;

class ActionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {   
        try {
            $validatedData = $request->validate([
                'name' => 'required|string',
                'command' => 'required|string',
            ]);

            $actions = new Action;
            $actions->name = $validatedData['name']; 
            $actions->command = $validatedData['command']; 
            $actions->status = 1; // Set status menjadi ready
            $actions->save();

            return response()->json(['message' => 'Cron Added Sucessfully','type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error' ]);
        }

    }


    public function show(Action $action)
    {
        //
    }

    public function edit($id)
    {
        $action = Action::findOrFail($id);

        $data = [
            'name' => $action->name,
            'command' => $action->command,
        ];
        return response()->json($data);
    }


    public function update(Request $request )
    {   
        $id = $request->input('id');

        try {
            $validatedData = $request->validate([
                'name' => 'required|string',
                'command' => 'required|string',
            ]);

            $actions = Action::findOrFail($id); 

            $actions->fill($validatedData);

            if ($actions->isDirty()) {
                $actions->save();
                return response()->json(['message' => 'Cron Updated Successfully', 'type' => 'success']);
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
                $model = Action::find($id); 
                if ($model) {
                    $model->status = $status;
                    $model->save();
                    $updateCount++; 
                }
            }
            
            $successMessage = "Updated successfully.";
            if ($type == 'start') {
                $successMessage = "$updateCount cron(s) started successfully.";
            } elseif ($type == 'stop') {
                $successMessage = "$updateCount cron(s) stopped successfully.";
            }

            return response()->json([
                'message' => $successMessage, 'type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed: ' . $e->getMessage(), 'type' => 'error']);
        }
    }

   
    public function destroy($id)
    {
        try {
            $action = Action::findOrFail($id);
            $action->delete();
    
            return response()->json(['message' => 'Cron Deleted Sucessfully', 'type' => 'success' ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage() , 'type' => 'error']);
        }
    }

    public function getActions()
    {
        $actions = Action::get()
            ->map(function ($action) {
                return [
                    'id' => $action->id,
                    'name' => $action->name,
                    'command' => $action->command,
                    'pid' => $action->pid ?? null,
                    'status' => $action->status ?? null,
                ];
            });
        return response()->json($actions);
    }
}
