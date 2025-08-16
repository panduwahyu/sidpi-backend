<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;

class DataStory extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'slug', 'description', 'featured_image', 'story_content',
        'chart_type', 'chart_config', 'chart_data', 'data_file_path',
        'data_table_config', 'status', 'created_by', 'approved_by',
        'approval_notes', 'published_at'
    ];

    protected $casts = [
        'chart_config' => 'array',
        'chart_data' => 'array',
        'data_table_config' => 'array',
        'published_at' => 'datetime'
    ];

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($story) {
            if (!$story->slug) {
                $story->slug = Str::slug($story->title);
            }
        });
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function images()
    {
        return $this->hasMany(StoryImage::class, 'story_id')->orderBy('order_index');
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class, 'story_id');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopePendingApproval($query)
    {
        return $query->where('status', 'pending_approval');
    }
}