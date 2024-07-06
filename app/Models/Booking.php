<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    protected $table = 'bookings';

    public $timestamps = true; 

    protected $fillable = ['phone', 'username', 'email', 'year', 'brand_id', 'model_id', 
    'category_id', 'car_id', 'date', 'active', 'status'];

    protected $hidden = [
        'updated_at', 'created_at',
    ];

    protected $casts = [
        'active' => 'integer',     
    ];

    public function brand()
    {
      return $this->belongsTo(CarBrand::class, 'brand_id');
    }

    public function model()
    {
      return $this->belongsTo(CarModel::class, 'model_id');
    }

    public function category()
    {
      return $this->belongsTo(CarModel::class, 'category_id');
    }

    public function car()
    {
      return $this->belongsTo(Car::class, 'car_id');
    }
}
