<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Fungsi untuk get data User
     *
     * @return void
     */
    public function index()
    {
        $users = User::with('roles')->with('permissions')->get();
        return response()->json($users);
    }

    public function create()
    {
        $roles = Role::all();
        return view('users.create', compact('roles'));
    }

    /**
     * Digunakan untuk menyimpan data User
     *
     * @param Request $request
     * @return void
     */
    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users',
                'password' => 'required|string|min:8|confirmed',
                'role' => 'required',
                'permissions' => 'array|nullable',
                'permissions.*' => 'exists:permissions,name',
            ]);

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => bcrypt($data['password']),
            ]);

            if (!empty($data['permissions'])) {
                $user->givePermissionTo($data['permissions']);
            }

            $user->assignRole($data['role']);

            return response()->json(['message' => 'User created successfully.', 'type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error']);
        }
    }

    /**
     * Digunakan untuk get data User berdasarkan ID
     *
     * @param integer $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function edit(int $id)
    {
        $user = User::with('roles')->find($id);
        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        return response()->json($user);
    }

    /**
     * Update user data
     *
     * @param Request $request
     * @return void
     */
    public function update(Request $request)
    {
        try {
            Log::info("User update request initiated.");
            $user = User::findOrFail($request->id);

            $data = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
                'password' => 'nullable|string|min:8|confirmed',
                'role' => 'required',
            ]);

            $setData = [
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'] ? bcrypt($data['password']) : $user->password,
            ];

            $user->update($setData);

            $user->syncRoles($data['role']);

            return response()->json(['message' => 'User updated successfully.', 'type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . \json_encode($e->errors()), 'type' => 'error']);
        }
    }

    /**
     * Delete user data
     *
     * @param User $user
     * @return void
     */
    public function destroy(User $user)
    {
        $user->delete();
        return redirect()->route('users.index')->with('success', 'User deleted successfully.');
    }
}
