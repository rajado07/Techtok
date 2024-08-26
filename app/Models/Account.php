<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    // Relasi ke Device
    public function device()
    {
        return $this->belongsTo(Device::class, 'device_id');
    }

    // // Relasi ke Upload
    public function uploads()
    {
        return $this->hasMany(Upload::class, 'account_id');
    }

}
