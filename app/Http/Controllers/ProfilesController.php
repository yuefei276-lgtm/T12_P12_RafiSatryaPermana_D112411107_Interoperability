<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ProfilesController extends Controller
{
    /**
     * Store or update profile with image upload.
     * POST /profiles
     */
    public function store(Request $request)
    {
        $input = $request->all();

        $validationRules = [
            'first_name' => 'required|min:2|max:100',
            'last_name'  => 'required|min:2|max:100',
            'summary'    => 'required|min:10',
            'image'      => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ];

        $validator = Validator::make($input, $validationRules);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }

        // Cek apakah profile dengan user_id terkait sudah ada
        $profile = Profile::where('user_id', Auth::user()->id)->first();

        if (!$profile) {
            $profile = new Profile;
            $profile->user_id = Auth::user()->id;
        }

        $profile->first_name = $request->input('first_name');
        $profile->last_name = $request->input('last_name');
        $profile->summary = $request->input('summary');

        // Jika ada image yang diupload
        if ($request->hasFile('image')) {
            $firstName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $request->input('first_name'));
            $lastName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $request->input('last_name'));
            $imageName = substr(Auth::user()->id . '_' . $firstName . '_' . $lastName, 0, 100);

            $uploadDir = storage_path('uploads/image_profile');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // Hapus image sebelumnya jika ada sebelum menyimpan yang baru
            if (!empty($profile->image)) {
                $currentImagePath = $uploadDir . '/' . basename($profile->image);
                if (is_file($currentImagePath)) {
                    unlink($currentImagePath);
                }
            }

            $request->file('image')->move($uploadDir, $imageName);
            $profile->image = $imageName;
        }

        $profile->save();

        return response()->json($profile, 200);
    }

    /**
     * Display the specified user's profile.
     * GET /profile/{userId}
     */
    public function show($userId)
    {
        $profile = Profile::where('user_id', $userId)->first();

        if (!$profile) {
            return response()->json(['message' => 'Profile not found'], 404);
        }

        return response()->json($profile, 200);
    }

    /**
     * Display the specified profile image.
     * GET /profile/image/{imageName}
     */
    public function image($imageName)
    {
        $imagePath = storage_path('uploads/image_profile') . '/' . basename($imageName);

        if (file_exists($imagePath) && is_file($imagePath)) {
            $file = file_get_contents($imagePath);
            $mimeType = mime_content_type($imagePath) ?: 'image/jpeg';

            return response($file, 200)->header('Content-Type', $mimeType);
        }

        return response()->json([
            'message' => 'Image not found'
        ], 404);
    }

    // Create atau Update Profile milik user yang sedang login (Tugas 12)
    public function storeOrUpdate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'summary' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }

        // updateOrCreate menjaga aturan One-to-One (1 user hanya punya 1 profile)
        $profile = Profile::updateOrCreate(
            ['user_id' => Auth::user()->id],
            [
                'first_name' => $request->input('first_name'),
                'last_name' => $request->input('last_name'),
                'summary' => $request->input('summary'),
            ]
        );

        return response()->json([
            'message' => 'Profile saved successfully',
            'data' => $profile
        ], 200);
    }

    // Melihat data User beserta relasi One-to-One Profile-nya (Tugas 12)
    public function showMyProfile()
    {
        $userWithProfile = User::with('profile')->find(Auth::user()->id);
        return response()->json($userWithProfile, 200);
    }
}