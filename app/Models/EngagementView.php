<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EngagementView extends Model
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
}
