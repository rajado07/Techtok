<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class HelperController extends Controller
{
    public function checkTaskStatus($modelName, $taskId)
    {
        // Menyusun namespace penuh dari model
        $modelClass = "App\\Models\\" . ucfirst($modelName);

        // Cek apakah kelas model tersebut ada
        if (!class_exists($modelClass)) {
            return Response::json(['error' => 'Model not found'], 404);
        }

        // Mengambil instance dari model berdasarkan task_id
        $task = $modelClass::find($taskId);

        // Cek apakah task ditemukan
        if (!$task) {
            return Response::json(['error' => 'Task not found'], 404);
        }

        // Mengembalikan status dari task
        return Response::json(['status' => $task->status]);
    }
}
