<?php

namespace App\Http\Controllers\PublicController;

use App\Models\Post;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PostsController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Mengambil data posts beserta relasi user
        $posts = Post::with('user')->orderBy("id", "DESC")->paginate(10)->toArray();

        $response = [
            "total_count" => $posts["total"],
            "limit" => $posts["per_page"],
            "pagination" => [
                "next_page" => $posts["next_page_url"],
                "current_page" => $posts["current_page"]
            ],
            "data" => $posts["data"],
        ];

        return response()->json($response, 200);
    }

    /**
     * Display the specified resource.
     */
        public function show($id)
    {
        $post = Post::with(['user' => function ($query) {
            $query->select('id', 'name');
        }])->find($id);

        if (!$post) {
            return response()->json(['message' => 'Post not found'], 404);
        }

        return response()->json($post, 200);
    }
    public function image($imageName)
{
    $imagePath = storage_path('uploads/image_post') . '/' . $imageName;

    if (file_exists($imagePath)) {
        $file = file_get_contents($imagePath);
        $mimeType = mime_content_type($imagePath);
        return response($file, 200)->header('Content-Type', $mimeType);
    }

    return response()->json([
        'message' => 'Image not found'
    ], 404);
}   
}