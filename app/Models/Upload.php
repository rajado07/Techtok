<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Upload extends Model
{   
    use HasFactory;

    protected $fillable = ['account_id', 'name', 'link', 'description' , 'products','type', 'status','sound','volume', 'schedule','message'];

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function device()
    {
        return $this->belongsToThrough(Device::class, Account::class, 'device_id', 'account_id');
    }

}
