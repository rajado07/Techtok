<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeviceGroup extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    public function devices()
    {
        return $this->hasMany(Device::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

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


}
