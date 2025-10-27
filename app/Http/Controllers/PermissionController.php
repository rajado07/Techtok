<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    public function index()
    {
        $permissions = Permission::all();

        return response()->json($permissions);
    }

    public function create()
    {
        return view('permissions.create');
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'name' => 'required|string|max:255|unique:permissions,name',
            ]);

            Permission::create(['name' => $request->name]);

            return response()->json(['message' => 'Permission created successfully.', 'type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error']);
        }
    }

    public function edit($id)
    {
        try {
            $permission = Permission::findOrFail($id);
            return response()->json($permission);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to fetch role: ' . $e->getMessage(), 'type' => 'error'], 404);
        }
    }

    public function update(Request $request)
    {
        try {

            $permission = Permission::findOrFail($request->id);

            $request->validate([
                'name' => 'required|string|max:255|unique:permissions,name,' . $permission->id,
            ]);

            $permission->update(['name' => $request->name]);

            return response()->json(['message' => 'Permission updated successfully.', 'type' => 'success']);
        } catch (\Exception $e) {

            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error']);
        }
    }
}
