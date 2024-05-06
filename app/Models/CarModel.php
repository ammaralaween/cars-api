<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarModel extends Model
{
    use HasFactory;

    protected $table = 'car_models';

    public $timestamps = true; 

    protected $fillable = ['title_ar', 'title_en', 'brand_id', 'active'];

    protected $hidden = [
        'updated_at', 'created_at',
    ];

    protected $casts = [
        'active' => 'integer',
    ];

    public function categories()
    {
      return $this->hasMany(CarCategory::class, 'model_id');
    }

    public function cars()
    {
      return $this->hasMany(Car::class, 'model_id');
    }
    
    public function brand()
    {
      return $this->belongsTo(CarBrand::class, 'brand_id');
    }
}
