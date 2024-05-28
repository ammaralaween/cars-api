<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Feature extends Model
{
    use HasFactory;

    protected $table = 'features';

    public $timestamps = true; 

    protected $fillable = ['title_ar', 'title_en', 'active', 'order'];

    protected $hidden = [
        'updated_at', 'created_at',
    ];

    protected $casts = [
        'active' => 'integer',
    ];

    public function features()
    {
      return $this->belongsToMany(Feature::class,'car_features', 'car_id', 'feature_id');
    }
}

