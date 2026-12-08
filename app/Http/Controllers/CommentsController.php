<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class CommentsController extends Controller
{
    public function index()
    {
        $comments = Comment::with([
            'user:id,name,email',
            'post:id,title'
        ])->paginate(10);

        return response()->json($comments, 200);
    }
    // Endpoint 1: Create Comment (Hanya untuk user yang login)
    public function store(Request $request, $postId)
    {
        // Cek apakah post ada
        $post = Post::find($postId);
        if (!$post) {
            return response()->json(['message' => 'Post not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'comment' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }

        $comment = Comment::create([
            'user_id' => Auth::user()->id,
            'post_id' => $postId,
            'comment' => $request->input('comment'),
        ]);

        return response()->json([
            'message' => 'Comment added successfully',
            'data' => $comment
        ], 201);
    }

    // Endpoint 2: Get Comments berdasarkan Post ID beserta objek User
    public function getByPost($postId)
    {
        $post = Post::find($postId);
        if (!$post) {
            return response()->json(['message' => 'Post not found'], 404);
        }

        $comments = Comment::with(['user' => function ($query) {
            $query->select('id', 'name', 'email');
        }])
        ->where('post_id', $postId)
        ->orderBy('id', 'DESC')
        ->get();

        return response()->json([
            'post_id' => (int)$postId,
            'total_comments' => $comments->count(),
            'data' => $comments
        ], 200);
    }
}
