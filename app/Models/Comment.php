<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    // protected $fillable = ['comment','comment_category_id'];

    public function commentCategory()
    {
        return $this->belongsTo(CommentCategory::class);
    }
}
