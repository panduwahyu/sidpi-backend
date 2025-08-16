<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileController extends Controller
{
    public function uploadImage(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg|max:2048',
            'type' => 'sometimes|string|in:story,avatar,general'
        ]);

        $type = $request->get('type', 'story');
        $file = $request->file('image');
        $filename = time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
        
        $path = $file->storeAs("images/{$type}", $filename, 'public');
        
        return response()->json([
            'success' => true,
            'path' => $path,
            'url' => Storage::url($path),
            'filename' => $filename
        ]);
    }

    public function uploadData(Request $request)
    {
        $request->validate([
            'data_file' => 'required|mimes:xlsx,xls,csv|max:10240'
        ]);

        $file = $request->file('data_file');
        $filename = time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
        
        $path = $file->storeAs('story-data', $filename, 'private');
        
        return response()->json([
            'success' => true,
            'path' => $path,
            'filename' => $filename
        ]);
    }

    public function deleteFile(Request $request)
    {
        $filePath = $request->query('path');
        
        if (Storage::exists($filePath)) {
            Storage::delete($filePath);
            return response()->json(['success' => true]);
        }
        
        return response()->json(['success' => false, 'message' => 'File not found'], 404);
    }
}