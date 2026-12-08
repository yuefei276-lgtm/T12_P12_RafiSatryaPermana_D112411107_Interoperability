<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\Request;

class PostsController extends Controller
{
    /**
     * Display a listing of the resource for public users.
     * GET /public/posts
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $posts = Post::where('status', 'published')
                     ->orderBy("id", "DESC")
                     ->paginate(10)
                     ->toArray();

        $response = [
            "total_count" => $posts["total"],
            "limit"       => $posts["per_page"],
            "pagination"  => [
                "next_page"    => $posts["next_page_url"],
                "current_page" => $posts["current_page"]
            ],
            "data"        => $posts["data"],
        ];

        return response()->json($response, 200);
    }

    /**
     * Display the specified resource for public users.
     * GET /public/post/{postID}
     *
     * @param  mixed  $postID
     * @return \Illuminate\Http\Response
     */
    public function show($postID)
    {
        $post = Post::where('id', $postID)
                    ->where('status', 'published')
                    ->first();

        if (!$post) {
            return response()->json([
                'success' => false,
                'message' => 'Post not found'
            ], 404);
        }

        return response()->json($post, 200);
    }

    /**
     * Public create action as requested by the specification table.
     * POST /public/posts
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        return response()->json([
            'success' => true,
            'message' => 'Public post endpoint accessed successfully'
        ], 200);
    }
}
