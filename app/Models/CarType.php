<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarType extends Model
{
    use HasFactory;

    protected $table = 'car_types';

    public $timestamps = true; 

    protected $fillable = ['title_ar', 'title_en', 'active'];

    protected $hidden = [
        'updated_at', 'created_at',
    ];

    protected $casts = [
        'active' => 'integer',
    ];

    public function models()
    {
      return $this->hasMany(CarModel::class, 'type_id');
    }

    public function cars()
    {
      return $this->hasMany(Car::class, 'type_id');
    }
}
