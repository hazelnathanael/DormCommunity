<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'category',
        'location',
        'description',
        'urgency',
        'status',
        'image_path',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function upvotes()
    {
        return $this->hasMany(ReportUpvote::class);
    }

    public function comments()
    {
        return $this->hasMany(ReportComment::class)->latest();
    }

    public function isUpvotedBy(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return $this->upvotes()->where('user_id', $user->id)->exists();
    }
}