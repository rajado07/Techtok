<?php

namespace App\Http\Controllers;

use App\Models\DeviceGroup;
use App\Models\Device;
use Illuminate\Http\Request;

class DeviceGroupController extends Controller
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
                'type' => 'required|string|max:255',
                'name' => 'required|string|max:255',
                'fast_api_url' => 'required|string|max:255',
                'brand_id' => 'required|integer',
            ]);

            $deviceGroup = DeviceGroup::create([
                'name' => $validatedData['name'],
                'type' => $validatedData['type'],
                'brand_id' => $validatedData['brand_id'],
                'fast_api_url' => $validatedData['fast_api_url'],
            ]);

            return response()->json(['message' => 'Group Added Successfully', 'type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed: ' . $e->getMessage(), 'type' => 'error']);
        }
    }


    public function show(string $id)
    {
        //
    }


    public function edit(string $id)
    {
        $deviceGroup = DeviceGroup::find($id);

        $data = [
            'id' => $deviceGroup->id,
            'type' => $deviceGroup->type,
            'name' => $deviceGroup->name,
            'fast_api_url' => $deviceGroup->fast_api_url,
            'brand_id' => $deviceGroup->brand_id,
        ];
        return response()->json($data);
    }


    public function update(Request $request)
    {
        $id = $request->input('id');

        try {
            $validatedData = $request->validate([
                'type' => 'required|string|max:255',
                'name' => 'required|string|max:255',
                'brand_id' => 'required|integer',
                'fast_api_url' => 'required|string|max:255',
            ]);

            $deviceGroup = DeviceGroup::findOrFail($id);

            // Update DeviceGroup
            $deviceGroup->update([
                'type' => $validatedData['type'],
                'name' => $validatedData['name'],
                'brand_id' => $validatedData['brand_id'],
                'fast_api_url' => $validatedData['fast_api_url'],
            ]);

            // Cari semua perangkat yang memiliki device_group_id ini
            $devices = Device::where('device_group_id', $id)->get();

            // Update type semua perangkat yang ditemukan
            foreach ($devices as $device) {
                $device->update([
                    'type' => $validatedData['type'],
                ]);
            }

            return response()->json(['message' => 'Group and Devices Updated Successfully', 'type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed: ' . $e->getMessage(), 'type' => 'error']);
        }
    }

    public function destroy(string $id)
    {
        try {
            $deviceGroup = DeviceGroup::findOrFail($id);

            Device::where('device_group_id', $deviceGroup->id)->update(['device_group_id' => null]);

            $deviceGroup->delete();

            return response()->json(['message' => 'Device Group deleted successfully', 'type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed: ' . $e->getMessage(), 'type' => 'error']);
        }
    }

    public function getGroups()
    {
        $deviceGroups = DeviceGroup::with(['brand', 'devices'])
            ->orderBy('updated_at', 'desc')
            ->get()
            ->map(function ($deviceGroup) {
                return [
                    'id' => $deviceGroup->id,
                    'brand' => $deviceGroup->brand->name ?? null,
                    'type' => $deviceGroup->type,
                    'name' => $deviceGroup->name,
                    'fast_api_url' => $deviceGroup->fast_api_url,
                    'total_devices' => $deviceGroup->devices->count(), // Add total device count
                ];
            });

        return response()->json($deviceGroups);
    }

    public function getGroupsByFilter(Request $request)
    {
        $type = $request->query('type');
        $brandId = $request->query('brandId');

        $query = DeviceGroup::query();

        if ($type) {
            $query->where('type', $type);
        }

        if ($brandId) {
            $query->where('brand_id', $brandId);
        }

        $deviceGroups = $query->get();
        return response()->json($deviceGroups);
    }
}
