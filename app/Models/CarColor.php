<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarColor extends Model
{
    use HasFactory;

    protected $table = 'car_colors';

    public $timestamps = true; 


    protected $fillable = ['title_ar', 'title_en', 'code', 'images', 'car_id', 'active'];

    protected $hidden = [
        'updated_at', 'created_at',
    ];

    protected $casts = [
        'active' => 'integer',
    ];

    public function car()
    {
      return $this->belongsTo(Car::class, 'car_id');
    }
}
