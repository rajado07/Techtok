<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeviceController extends Controller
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
                'no_hp' => 'required|string',
                'name' => 'required|string',
                'type' => 'required|string',
                'serial_number' => 'required|string',
                'system_port' => 'required|integer',
                'server_port' => 'required|integer',
                'total_profile' => 'nullable|integer',
            ]);

            $devices = new Device;
            $devices->no_hp = $validatedData['no_hp'];
            $devices->name = $validatedData['name'];
            $devices->type = $validatedData['type'];
            $devices->serial_number = $validatedData['serial_number'];
            $devices->system_port = $validatedData['system_port'];
            $devices->server_port = $validatedData['server_port'];
            $devices->total_profile = $validatedData['total_profile'];
            $devices->status = 1; // Set status menjadi ready
            $devices->save();

            return response()->json(['message' => 'Device Added Sucessfully', 'type' => 'success']);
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
        $device = Device::findOrFail($id);

        $data = [
            'id' => $device->id,
            'no_hp' => $device->no_hp,
            'name' => $device->name,
            'type' => $device->type,
            'serial_number' => $device->serial_number,
            'system_port' => $device->system_port,
            'server_port' => $device->server_port,
            'total_profile' => $device->total_profile,
        ];
        return response()->json($data);
    }


    public function update(Request $request)
    {
        $id = $request->input('id');

        try {
            $validatedData = $request->validate([
                'no_hp' => 'required|string',
                'name' => 'required|string',
                'type' => 'required|string',
                'serial_number' => 'required|integer',
                'system_port' => 'required|integer',
                'server_port' => 'required|integer',
                'total_profile' => 'required|integer',
            ]);

            $devices = Device::findOrFail($id);

            $devices->fill($validatedData);

            if ($devices->isDirty()) {
                $devices->save();
                return response()->json(['message' => 'Device Updated Successfully', 'type' => 'success']);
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
            $device = Device::findOrFail($id);
            $device->delete();

            return response()->json(['message' => 'Device Deleted Sucessfully', 'type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error']);
        }
    }

    public function getDevices()
    {
        $devices = Device::with(['deviceGroup'])
            ->get()
            ->map(function ($device) {
                return [
                    'id' => $device->id,
                    'no_hp' => $device->no_hp,
                    'name' => $device->name,
                    'type' => $device->type,
                    'serial_number' => $device->serial_number,
                    'system_port' => $device->system_port,
                    'server_port' => $device->server_port,
                    'status' => $device->status,
                    'total_profile' => $device->total_profile,
                    'group' => $device->deviceGroup->name ?? null,
                    'message' => strlen($device->message) > 300 ? substr($device->message, 0, 300) . '...' : $device->message,
                    'appium_server_status' => $device->appium_server_status,
                    'appium_server_message' => $device->appium_server_message,
                    'usb_connection_status' => $device->usb_connection_status,
                    'last_reboot' => $device->last_reboot,
                ];
            });
        return response()->json($devices);
    }


    public function getDevicesStatus()
    {
        $statusCounts = Device::select('status', DB::raw('count(*) as total'))
            ->whereBetween('status', [1, 7])
            ->groupBy('status')
            ->get()
            ->keyBy('status')
            ->map(function ($item) {
                return $item->total;
            });

        // Memastikan semua status dari 1 sampai 6 ada dalam hasil, meski jumlahnya 0
        $allStatusCounts = collect(range(1, 6))->mapWithKeys(function ($status) use ($statusCounts) {
            return [$status => $statusCounts->get($status, 0)];
        });

        return response()->json($allStatusCounts);
    }

    public function getAvailableDevicesToAssign()
    {
        $devices = Device::select('id', 'no_hp', 'type', 'device_group_id', 'serial_number')
            ->whereNull('device_group_id')
            ->get();

        // Kembalikan hasil sebagai response JSON
        return response()->json($devices);
    }

    public function getDevicesByGroupId($id)
    {
        $devices = Device::where('device_group_id', $id)->get();

        return response()->json($devices);
    }

    public function updateStatus(Request $request)
    {
        $ids = $request->input('ids');
        $type = $request->input('type');
        $status = $request->input('status');

        $updateCount = 0;

        try {
            foreach ($ids as $id) {
                $model = Device::find($id);
                if ($model) {
                    $model->status = $status;
                    $model->save();
                    $updateCount++;
                }
            }

            $successMessage = "$updateCount Device(s) updated to $type successfully.";

            return response()->json([
                'message' => $successMessage,
                'type' => 'success'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed: ' . $e->getMessage(),
                'type' => 'error'
            ]);
        }
    }

    public function updateDeviceGroup(Request $request)
    {
        $ids = $request->input('ids');
        $deviceGroupId = $request->input('device_group_id');

        $updateCount = 0;

        try {
            // Cari device group berdasarkan device_group_id
            $deviceGroup = DeviceGroup::find($deviceGroupId);

            if ($deviceGroup) {
                $deviceGroupName = $deviceGroup->name; // Ambil nama dari device_group
                $deviceGroupType = $deviceGroup->type; // Ambil type dari device_group

                foreach ($ids as $id) {
                    $model = Device::find($id);
                    if ($model) {
                        $model->device_group_id = $deviceGroupId;
                        $model->type = $deviceGroupType; // Set type device dengan type dari device_group
                        $model->save();
                        $updateCount++;
                    }
                }

                $successMessage = "$updateCount Device(s) updated with device Group Name '$deviceGroupName' and type $deviceGroupType";

                return response()->json([
                    'message' => $successMessage,
                    'type' => 'success'
                ]);
            } else {
                return response()->json([
                    'message' => 'Device Group not found.',
                    'type' => 'error'
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed: ' . $e->getMessage(),
                'type' => 'error'
            ]);
        }
    }

    
}
