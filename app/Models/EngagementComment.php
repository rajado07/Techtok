<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EngagementComment extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function channel()
    {
        return $this->belongsTo(Channel::class);
    }

    public function deviceGroup()
    {
        return $this->belongsTo(DeviceGroup::class);
    }

    public function commentCategory()
    {
        return $this->belongsTo(CommentCategory::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }
}
