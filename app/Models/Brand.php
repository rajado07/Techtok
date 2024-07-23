<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description'];

    public function deviceGroups()
    {
        return $this->hasMany(DeviceGroup::class);
    }

    public function commentCategories()
    {
        return $this->hasMany(CommentCategory::class);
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
