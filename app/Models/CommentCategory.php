<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommentCategory extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function channel()
    {
        return $this->belongsTo(Channel::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function engagementComments()
    {
        return $this->hasMany(EngagementComment::class);
    }

    public function liveComments()
    {
        return $this->hasMany(LiveComment::class);
    }
    
}
