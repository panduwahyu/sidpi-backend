<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'avatar', 'is_active'
    ];

    protected $hidden = [
        'password', 'remember_token'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_login' => 'datetime'
    ];

    public function isContentAdmin()
    {
        return $this->role === 'admin_content';
    }

    public function isApprovalAdmin()
    {
        return $this->role === 'admin_approval';
    }

    public function createdStories()
    {
        return $this->hasMany(DataStory::class, 'created_by');
    }

    public function approvedStories()
    {
        return $this->hasMany(DataStory::class, 'approved_by');
    }
}