<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use Illuminate\Http\Request;

class CommentController extends Controller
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
                'comment' => 'required|string',
                'comment_category_id' => 'required|integer',
            ]);

            $store = new Comment;
            $store->comment = $validatedData['comment'];
            $store->comment_category_id = $validatedData['comment_category_id'];
            $store->save();

            return response()->json(['message' => 'Comment Added Sucessfully','type' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error' ]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Comment $comment)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $edit = Comment::findOrFail($id);

        $data = [
            'comment' => $edit->comment,
            'comment_category_id' => $edit->comment_category_id,
        ];
        return response()->json($data);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $id = $request->input('id');

        try {
            $validatedData = $request->validate([
                'comment' => 'required|string',
                'comment_category_id' => 'required|integer',
            ]);

            $update = Comment::findOrFail($id); 

            $update->fill($validatedData);

            if ($update->isDirty()) {
                $update->save();
                return response()->json(['message' => 'Comment Updated Successfully', 'type' => 'success']);
            } else {
                return response()->json(['message' => 'No changes made', 'type' => 'warning']);
            }

        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage(), 'type' => 'error']);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $destroy = Comment::findOrFail($id);
            $destroy->delete();
    
            return response()->json(['message' => 'Comment Deleted Sucessfully', 'type' => 'success' ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed : ' . $e->getMessage() , 'type' => 'error']);
        }
    }

    public function getComments()
    {
        $comments = Comment::with(['commentCategory'])
            ->orderBy('updated_at', 'desc')
            ->get()
            ->map(function ($comment) {
                return [
                    'id' => $comment->id,
                    'category' => $comment->commentCategory->name ?? null,
                    'comment' => $comment->comment,
                ];
            });
        return response()->json($comments);
    }
}
