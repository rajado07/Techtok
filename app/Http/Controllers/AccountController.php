<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Account;

class AccountController extends Controller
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
                'device_id' => 'required|integer',
                'username' => 'required|string',
                'type' => 'required|string',
                'profile' => 'required|integer',
                'address' => 'nullable|string',
                'description' => 'nullable|string',
            ]);

            $store = new Account;
            $store->device_id = $validatedData['device_id'];
            $store->username = $validatedData['username'];
            $store->type = $validatedData['type'];
            $store->profile = $validatedData['profile'];
            $store->address = $validatedData['address'];
            $store->description = $validatedData['description'];
            $store->save();

            return response()->json(['message' => 'Account Added Sucessfully', 'type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error']);
        }
    }

    public function show(string $id)
    {
        //
    }

    public function edit($id)
    {
        $edit = Account::findOrFail($id);

        $data = [
            'device_id' => $edit->device_id,
            'username' => $edit->username,
            'type' => $edit->type,
            'profile' => $edit->profile,
            'address' => $edit->address,
            'description' => $edit->description,
        ];
        return response()->json($data);
    }

    public function update(Request $request)
    {
        $id = $request->input('id');

        try {
            $validatedData = $request->validate([
                'device_id' => 'required|integer',
                'username' => 'required|string',
                'type' => 'required|string',
                'profile' => 'required|integer',
                'address' => 'nullable|string',
                'description' => 'nullable|string',
            ]);


            $update = Account::findOrFail($id);

            $update->fill($validatedData);

            if ($update->isDirty()) {
                $update->save();
                return response()->json(['message' => 'Account Updated Successfully', 'type' => 'success']);
            } else {
                return response()->json(['message' => 'No changes made', 'type' => 'warning']);
            }
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error']);
        }
    }

    public function destroy($id)
    {
        try {
            $destroy = Account::findOrFail($id);
            $destroy->delete();

            return response()->json(['message' => 'Account Deleted Sucessfully', 'type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error']);
        }
    }


    public function getAccounts()
    {
        $accounts = Account::with('device')->get();

        $accounts = $accounts->map(function ($account) {
            return [
                'id' => $account->id,
                'username' => $account->username,
                'type' => $account->type,
                'profile' => $account->profile,
                'address' => $account->address,
                'description' => $account->description,
                'no_hp' => optional($account->device)->no_hp, 
            ];
        });

        return response()->json($accounts);
    }
}
