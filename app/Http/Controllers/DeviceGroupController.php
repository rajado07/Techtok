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
                'device_ids' => 'required|array',
                'device_ids.*' => 'exists:devices,id'
            ]);

            $deviceGroup = DeviceGroup::create([
                'name' => $validatedData['name'],
                'type' => $validatedData['type'],
                'brand_id' => $validatedData['brand_id'],
                'fast_api_url' => $validatedData['fast_api_url'],
            ]);

            Device::whereIn('id', $validatedData['device_ids'])
                ->update(['device_group_id' => $deviceGroup->id]);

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
                'device_ids' => 'nullable|array',
                'device_ids.*' => 'exists:devices,id'
            ]);

            $deviceGroup = DeviceGroup::findOrFail($id);

            $deviceGroup->update([
                'type' => $validatedData['type'],
                'name' => $validatedData['name'],
                'brand_id' => $validatedData['brand_id'],
                'fast_api_url' => $validatedData['fast_api_url'],
            ]);

            if (empty($validatedData['device_ids'])) {
                Device::where('device_group_id', $deviceGroup->id)->update(['device_group_id' => null]);
            } else {
                Device::where('device_group_id', $deviceGroup->id)
                    ->whereNotIn('id', $validatedData['device_ids'])
                    ->update(['device_group_id' => null]);

                Device::whereIn('id', $validatedData['device_ids'])
                    ->update(['device_group_id' => $deviceGroup->id]);
            }

            return response()->json(['message' => 'Group Updated Successfully', 'type' => 'success']);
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
