<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DataStory;
use Illuminate\Http\Request;

class StoryController extends Controller
{
    public function index(Request $request)
    {
        $stories = DataStory::with(['creator', 'images'])
                           ->approved()
                           ->when($request->search, function ($query, $search) {
                               return $query->where('title', 'like', "%{$search}%")
                                           ->orWhere('description', 'like', "%{$search}%");
                           })
                           ->orderBy('published_at', 'desc')
                           ->paginate(12);

        return response()->json($stories);
    }

    public function show($slug)
    {
        $story = DataStory::with(['creator', 'images'])
                         ->where('slug', $slug)
                         ->approved()
                         ->first();

        if (!$story) {
            return response()->json(['message' => 'Story not found'], 404);
        }

        return response()->json($story);
    }

    public function getDataTable($slug)
    {
        $story = DataStory::where('slug', $slug)->approved()->first();

        if (!$story || !$story->data_file_path) {
            return response()->json(['message' => 'Data not found'], 404);
        }

        // Read and parse XLSX file
        $filePath = storage_path('app/' . $story->data_file_path);
        
        if (!file_exists($filePath)) {
            return response()->json(['message' => 'Data file not found'], 404);
        }

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
            $worksheet = $spreadsheet->getActiveSheet();
            $data = $worksheet->toArray();

            // Remove empty rows
            $data = array_filter($data, function($row) {
                return !empty(array_filter($row));
            });

            return response()->json([
                'data' => array_values($data),
                'config' => $story->data_table_config
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error reading data file'], 500);
        }
    }
}