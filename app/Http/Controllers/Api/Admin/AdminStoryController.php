<?php

namespace App\Http\Controllers\Api\Admin;

use Illuminate\Routing\Controller as BaseController;
use App\Models\DataStory;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminStoryController extends BaseController
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }
    // In Laravel 10+, use the 'middleware' method from the MiddlewareAware trait.
    // In Laravel 12+, controllers do not have the 'middleware' method by default.
    // Use the 'middleware' property instead:
    protected array $middleware = [
        'auth:sanctum',
    ];
    public function index(Request $request)
    {
        $user = $request->user();
        
        $query = DataStory::with(['creator', 'approver', 'images']);

        // Filter berdasarkan role
        if ($user->isContentAdmin()) {
            $query->where('created_by', $user->id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $stories = $query->orderBy('updated_at', 'desc')->paginate(10);

        return response()->json($stories);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        if (!$user->isContentAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'story_content' => 'required|string',
            'chart_type' => 'required|in:line,bar,pie,area,scatter,column',
            'chart_config' => 'required|array',
            'chart_data' => 'required|array',
            'featured_image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'data_file' => 'nullable|mimes:xlsx,xls|max:10240',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg|max:2048'
        ]);

        $story = new DataStory($validated);
        $story->slug = Str::slug($validated['title']);
        $story->created_by = $user->id;
        $story->status = 'draft';

        // Handle featured image upload
        if ($request->hasFile('featured_image')) {
            $story->featured_image = $request->file('featured_image')
                                            ->store('story-images', 'public');
        }

        // Handle data file upload
        if ($request->hasFile('data_file')) {
            $story->data_file_path = $request->file('data_file')
                                            ->store('story-data', 'private');
        }

        $story->save();

        // Handle additional images
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $index => $image) {
                $path = $image->store('story-images', 'public');
                $story->images()->create([
                    'image_path' => $path,
                    'order_index' => $index
                ]);
            }
        }

        // Log activity
        ActivityLog::create([
            'user_id' => $user->id,
            'story_id' => $story->id,
            'action' => 'created',
            'description' => 'Created new story: ' . $story->title,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent()
        ]);

        return response()->json($story->load(['creator', 'images']), 201);
    }

    public function update(Request $request, DataStory $story)
    {
        $user = $request->user();

        // Content admin can only edit their own stories
        if ($user->isContentAdmin() && $story->created_by !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Can't edit approved stories
        if ($story->status === 'approved') {
            return response()->json(['message' => 'Cannot edit approved story'], 403);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'story_content' => 'sometimes|string',
            'chart_type' => 'sometimes|in:line,bar,pie,area,scatter,column',
            'chart_config' => 'sometimes|array',
            'chart_data' => 'sometimes|array',
            'data_table_config' => 'sometimes|array'
        ]);

        $oldValues = $story->toArray();
        $story->update($validated);

        // Log activity
        ActivityLog::create([
            'user_id' => $user->id,
            'story_id' => $story->id,
            'action' => 'updated',
            'description' => 'Updated story: ' . $story->title,
            'old_values' => $oldValues,
            'new_values' => $validated,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent()
        ]);

        return response()->json($story->load(['creator', 'images']));
    }

    public function submitForApproval(Request $request, DataStory $story)
    {
        $user = $request->user();

        if (!$user->isContentAdmin() || $story->created_by !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($story->status !== 'draft') {
            return response()->json(['message' => 'Story is not in draft status'], 400);
        }

        $story->update(['status' => 'pending_approval']);

        ActivityLog::create([
            'user_id' => $user->id,
            'story_id' => $story->id,
            'action' => 'submitted_for_approval',
            'description' => 'Submitted story for approval: ' . $story->title,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent()
        ]);

        return response()->json(['message' => 'Story submitted for approval']);
    }

    public function approve(Request $request, DataStory $story)
    {
        $user = $request->user();

        if (!$user->isApprovalAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'approval_notes' => 'nullable|string'
        ]);

        $story->update([
            'status' => 'approved',
            'approved_by' => $user->id,
            'approval_notes' => $request->approval_notes,
            'published_at' => now()
        ]);

        ActivityLog::create([
            'user_id' => $user->id,
            'story_id' => $story->id,
            'action' => 'approved',
            'description' => 'Approved story: ' . $story->title,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent()
        ]);

        return response()->json(['message' => 'Story approved successfully']);
    }

    public function reject(Request $request, DataStory $story)
    {
        $user = $request->user();

        if (!$user->isApprovalAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'approval_notes' => 'required|string'
        ]);

        $story->update([
            'status' => 'rejected',
            'approved_by' => $user->id,
            'approval_notes' => $request->approval_notes
        ]);

        ActivityLog::create([
            'user_id' => $user->id,
            'story_id' => $story->id,
            'action' => 'rejected',
            'description' => 'Rejected story: ' . $story->title,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent()
        ]);

        return response()->json(['message' => 'Story rejected']);
    }
}