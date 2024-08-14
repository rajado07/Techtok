<?php

namespace App\Http\Controllers;

use App\Models\CommentCategory;
use Illuminate\Http\Request;

class CommentCategoryController extends Controller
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
                'brand_id' => 'required|integer',
                'type' => 'required|string',
                'name' => 'required|string',
                'description' => 'nullable|string',
            ]);

            $store = new CommentCategory;
            $store->channel_id = $validatedData['channel_id'];
            $store->brand_id = $validatedData['brand_id'];
            $store->type = $validatedData['type'];
            $store->name = $validatedData['name'];
            $store->description = $validatedData['description'];
            $store->save();

            return response()->json(['message' => 'Category Comment Added Sucessfully', 'type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error']);
        }
    }

    public function show(CommentCategory $commentCategory)
    {
        //
    }

    public function edit($id)
    {
        $edit = CommentCategory::findOrFail($id);

        $data = [
            'channel_id' => $edit->channel_id,
            'brand_id' => $edit->brand_id,
            'type' => $edit->type,
            'name' => $edit->name,
            'description' => $edit->description,
        ];
        return response()->json($data);
    }

    public function update(Request $request)
    {
        $id = $request->input('id');

        try {
            $validatedData = $request->validate([
                'channel_id' => 'required|integer',
                'brand_id' => 'required|integer',
                'type' => 'required|string',
                'name' => 'required|string',
                'description' => 'nullable|string',
            ]);

            $update = CommentCategory::findOrFail($id);

            $update->fill($validatedData);

            if ($update->isDirty()) {
                $update->save();
                return response()->json(['message' => 'Category Comment Updated Successfully', 'type' => 'success']);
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
            // Temukan kategori komentar
            $destroy = CommentCategory::findOrFail($id);

            // Hapus semua komentar yang memiliki comment_category_id terkait
            $destroy->comments()->delete();

            // Hapus kategori komentar
            $destroy->delete();

            return response()->json(['message' => 'Category Comment Deleted Successfully', 'type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error']);
        }
    }

    public function getCommentCategories()
    {
        $commentCategories = CommentCategory::with(['channel', 'brand', 'comments'])
            ->orderBy('updated_at', 'desc')
            ->get()
            ->map(function ($commentCategory) {
                return [
                    'id' => $commentCategory->id,
                    'type' => $commentCategory->type,
                    'name' => $commentCategory->name,
                    'description' => $commentCategory->description,
                    'channel' => $commentCategory->channel->name ?? null,
                    'brand' => $commentCategory->brand->name ?? null,
                    'total_comments' => $commentCategory->comments->count(), // Adding the count of comments
                ];
            });

        return response()->json($commentCategories);
    }

    public function getCommentCategoriesByFilters(Request $request)
    {
        $brandId = $request->query('brandId');
        $type = $request->query('type');

        $query = CommentCategory::with(['brand'])
            ->orderBy('updated_at', 'desc');

        if ($brandId !== null) {
            $query->where('brand_id', $brandId);
        }

        if ($type !== null) {
            $query->where('type', $type);
        }

        $commentCategories = $query->get()
            ->map(function ($commentCategory) {
                return [
                    'id' => $commentCategory->id,
                    'name' => $commentCategory->name,
                    'brand_id' => $commentCategory->brand_id,
                    'type' => $commentCategory->type ?? 'N/A'
                ];
            });

        return response()->json($commentCategories);
    }
}
