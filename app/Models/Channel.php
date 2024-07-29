<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Channel extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    // protected $fillable = ['name', 'description'];

    public function engagementViews()
    {
        return $this->hasMany(EngagementView::class);
    }

    public function engagementComments()
    {
        return $this->hasMany(EngagementComment::class);
    }

    public function liveComments()
    {
        return $this->hasMany(LiveComment::class);
    }

    public function liveViews()
    {
        return $this->hasMany(LiveView::class);
    }

    public function commentCategories()
    {
        return $this->hasMany(CommentCategory::class);
    }

}
