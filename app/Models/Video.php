<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Video extends Model
{
    use HasFactory;

    protected $table = 'videos';

    public $timestamps = true; //by default timestamp false

    protected $fillable = ['title_ar', 'title_en', 'content_ar', 'content_en', 'video_ar', 'video_en', 'status', 'active', 'order'];

    protected $hidden = [
        'updated_at', 'created_at',
    ];
}
