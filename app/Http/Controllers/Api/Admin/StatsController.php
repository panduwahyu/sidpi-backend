<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DataStory;
use App\Models\User;
use Illuminate\Http\Request;

class StatsController extends Controller
{
    public function getDashboardStats()
    {
        $totalStories = DataStory::count();
        $approvedStories = DataStory::where('status', 'approved')->count();
        $pendingStories = DataStory::where('status', 'pending_approval')->count();
        $draftStories = DataStory::where('status', 'draft')->count();
        $totalUsers = User::count();

        return response()->json([
            'total_stories' => $totalStories,
            'approved_stories' => $approvedStories,
            'pending_stories' => $pendingStories,
            'draft_stories' => $draftStories,
            'total_users' => $totalUsers,
            'approval_rate' => $totalStories > 0 ? round(($approvedStories / $totalStories) * 100, 2) : 0
        ]);
    }

    public function getPopularStories(Request $request)
    {
        $limit = $request->get('limit', 10);
        
        $stories = DataStory::with('creator')
                           ->where('status', 'approved')
                           ->orderBy('created_at', 'desc')
                           ->limit($limit)
                           ->get();

        return response()->json($stories);
    }
}