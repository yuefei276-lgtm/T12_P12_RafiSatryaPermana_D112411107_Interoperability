<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class PostsController extends Controller
{
    /**
     * Display a listing of the resource.
     * GET /posts
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        // authorization
        // check if current user is authorized to do this action
        if (Gate::denies('read-post')) {
            return response()->json([
                'success' => false,
                'status'  => 403,
                'message' => 'You are unauthorized'
            ], 403);
        }

        if (Auth::user()->role === 'admin') {
            // kalau admin, akan query semua posts record
            $posts = Post::orderBy("id", "DESC")->paginate(2)->toArray();
        } else {
            // kalau bukan admin, hanya akan query post sesuai dengan user id yang login
            $posts = Post::where(['user_id' => Auth::user()->id])->orderBy("id", "DESC")->paginate(2)->toArray();
        }
        // authorization end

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
     * Store a newly created resource in storage.
     * POST /posts (Tantangan 1: Create Post)
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        // authorization
        if (Gate::denies('create-post')) {
            return response()->json([
                'success' => false,
                'status'  => 403,
                'message' => 'You are unauthorized'
            ], 403);
        }
        // authorization end

        $input = $request->all();

        // Jika user_id tidak di-provide, gunakan ID user yang sedang login
        if (!isset($input['user_id'])) {
            $input['user_id'] = Auth::user()->id;
        }

        $validationRules = [
            'title'   => 'required|min:5',
            'content' => 'required|min:10',
            'status'  => 'required|in:draft,published',
            'user_id' => 'required|exists:users,id',
            'image'   => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ];

        $validator = \Validator::make($input, $validationRules);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }

        $postData = [
            'title'   => $input['title'],
            'content' => $input['content'],
            'status'  => $input['status'],
            'user_id' => $input['user_id'],
        ];

        if ($request->hasFile('image')) {
            $postData['image'] = $this->handleImageUpload($request, $input['title']);
        }

        $post = Post::create($postData);
        return response()->json($post, 201);
    }

    /**
     * Display the specified resource.
     * GET /post/{postId} (Tantangan 2: Read Detail Post)
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  mixed  $postId
     * @param  mixed  $id
     * @return \Illuminate\Http\Response
     */
    public function show(Request $request, $postId = null, $id = null)
    {
        $targetId = $postId ?? $id;
        $post = Post::find($targetId);

        if (!$post) {
            return response()->json(['message' => 'Post not found'], 404);
        }

        // authorization
        // check if current user is authorized to view this detail
        if (Gate::denies('read-detail-post', $post)) {
            return response()->json([
                'success' => false,
                'status'  => 403,
                'message' => 'You are unauthorized'
            ], 403);
        }
        // authorization end

        $acceptHeader = $request->header('Accept');
        if ($acceptHeader === 'application/xml') {
            $xml = new \SimpleXMLElement('<post/>');
            $xml->addChild('id', $post->id);
            $xml->addChild('title', htmlspecialchars($post->title));
            $xml->addChild('status', $post->status);
            $xml->addChild('content', htmlspecialchars($post->content));
            $xml->addChild('image', htmlspecialchars((string) $post->image));
            $xml->addChild('user_id', $post->user_id);
            $xml->addChild('created_at', (string) $post->created_at);
            $xml->addChild('updated_at', (string) $post->updated_at);

            return response($xml->asXML(), 200)->header('Content-Type', 'application/xml');
        }

        return response()->json($post, 200);
    }

    /**
     * Update the specified resource in storage.
     * PUT /post/{postId} (Modul Utama: Update Post)
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  mixed  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $input = $request->all();

        $post = Post::find($id);

        if (!$post) {
            abort(404);
        }

        // authorization
        // check if current user is authorized to do this action
        if (Gate::denies('update-post', $post)) {
            return response()->json([
                'success' => false,
                'status'  => 403,
                'message' => 'You are unauthorized'
            ], 403);
        }
        // authorization end

        // validation
        $validationRules = [
            'title'   => 'required|min:5',
            'content' => 'required|min:10',
            'status'  => 'required|in:draft,published',
            'image'   => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ];

        $validator = \Validator::make($input, $validationRules);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }
        // validation end

        $post->title = $request->input('title');
        $post->content = $request->input('content');
        $post->status = $request->input('status');

        if ($request->hasFile('image')) {
            $post->image = $this->handleImageUpload($request, $post->title, $post->image);
        }

        $post->save();

        return response()->json($post, 200);
    }

    /**
     * Upload or replace image for an existing post.
     * POST /post/{id}/image
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  mixed  $id
     * @return \Illuminate\Http\Response
     */
    public function uploadImage(Request $request, $id)
    {
        $post = Post::find($id);

        if (!$post) {
            return response()->json(['message' => 'Post not found'], 404);
        }

        if (Gate::denies('update-post', $post)) {
            return response()->json([
                'success' => false,
                'status'  => 403,
                'message' => 'You are unauthorized'
            ], 403);
        }

        $validator = \Validator::make($request->all(), [
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }

        $post->image = $this->handleImageUpload($request, $post->title, $post->image);
        $post->save();

        return response()->json($post, 200);
    }

    /**
     * Display the specified post image.
     * GET /post/image/{imageName}
     *
     * @param  string  $imageName
     * @return \Illuminate\Http\Response
     */
    public function image($imageName)
    {
        $imagePath = storage_path('uploads/image_post') . '/' . basename($imageName);

        if (file_exists($imagePath) && is_file($imagePath)) {
            $file = file_get_contents($imagePath);
            $mimeType = mime_content_type($imagePath) ?: 'image/jpeg';

            return response($file, 200)->header('Content-Type', $mimeType);
        }

        return response()->json([
            'message' => 'Image not found'
        ], 404);
    }

    /**
     * Save uploaded post image to storage and remove previous image if present.
     */
    private function handleImageUpload(Request $request, string $title, ?string $oldImage = null): string
    {
        $uploadDir = storage_path('uploads/image_post');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        if (!empty($oldImage)) {
            $oldImagePath = $uploadDir . '/' . basename($oldImage);
            if (is_file($oldImagePath)) {
                unlink($oldImagePath);
            }
        }

        $safeTitle = substr(preg_replace('/[^A-Za-z0-9_\-]/', '_', $title), 0, 50);
        $extension = $request->file('image')->getClientOriginalExtension();
        $extSuffix = $extension ? '.' . $extension : '';
        $imageName = substr(Auth::user()->id . '_' . time() . '_' . $safeTitle, 0, 100 - strlen($extSuffix)) . $extSuffix;

        $request->file('image')->move($uploadDir, $imageName);

        return $imageName;
    }

    /**
     * Remove the specified resource from storage.
     * DELETE /post/{postId} (Tantangan 3: Delete Post)
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  mixed  $postId
     * @param  mixed  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request, $postId = null, $id = null)
    {
        $targetId = $postId ?? $id;
        $post = Post::find($targetId);

        if (!$post) {
            return response()->json(['message' => 'Post not found'], 404);
        }

        // authorization
        if (Gate::denies('delete-post', $post)) {
            return response()->json([
                'success' => false,
                'status'  => 403,
                'message' => 'You are unauthorized'
            ], 403);
        }
        // authorization end

        if (!empty($post->image)) {
            $imagePath = storage_path('uploads/image_post') . '/' . basename($post->image);
            if (is_file($imagePath)) {
                unlink($imagePath);
            }
        }

        $post->delete();
        $responseData = ['message' => 'deleted successfully', 'post_id' => $targetId];

        $acceptHeader = $request->header('Accept');
        if ($acceptHeader === 'application/xml') {
            $xml = new \SimpleXMLElement('<response/>');
            $xml->addChild('message', 'deleted successfully');
            $xml->addChild('post_id', $targetId);
            return response($xml->asXML(), 200)->header('Content-Type', 'application/xml');
        }

        return response()->json($responseData, 200);
    }

    /**
     * Display comments for the post.
     * GET /post/{postId}/comments
     *
     * @param  int  $postId
     * @return \Illuminate\Http\Response
     */
    public function comments($postId)
    {
        $post = Post::find($postId);

        if (!$post) {
            abort(404);
        }

        return response()->json($post->comments()->with('user:id,name,email')->get(), 200);
    }

    /**
     * Store a comment for the post.
     * POST /post/{postId}/comments
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $postId
     * @return \Illuminate\Http\Response
     */
    public function commentStore(Request $request, $postId)
    {
        $post = Post::find($postId);

        if (!$post) {
            abort(404);
        }

        $comment = $post->comments()->create($request->all());

        return response()->json($comment, 201);
    }

    /**
     * Remove a comment for the post.
     * DELETE /post/{postId}/comment/{commentId}
     *
     * @param  int  $postId
     * @param  int  $commentId
     * @return \Illuminate\Http\Response
     */
    public function commentDestroy($postId, $commentId)
    {
        $comment = Comment::where('post_id', $postId)->where('id', $commentId)->first();

        if (!$comment) {
            abort(404);
        }

        $comment->delete();

        return response()->json(['message' => 'deleted successfully', 'comment_id' => $commentId], 200);
    }
}
