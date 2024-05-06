<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $table = 'orders';

    public $timestamps = true; 

    protected $fillable = ['car_name_ar', 'car_name_en', 'first_name', 'last_name', 'email', 'phone', 'car_brand', 'car_category', 'year_of_manufacture', 'message', 'car_id']; //todo: status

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
