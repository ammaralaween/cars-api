<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Blogs extends Model
{
    use HasFactory;

    protected $table = 'blogs';

    public $timestamps = true; //by default timestamp false

    protected $fillable = ['title_ar', 'title_en','cover_ar','cover_en','short_content_ar','short_content_en','content_ar','content_en','status','extra_field'];

    protected $hidden = [
        'updated_at', 'created_at',
    ];
}
