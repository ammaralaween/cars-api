<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarCategory extends Model
{
    use HasFactory;

    protected $table = 'car_categories';

    public $timestamps = true; 

    protected $fillable = ['title_ar', 'title_en', 'model_id', 'active'];

    protected $hidden = [
        'updated_at', 'created_at',
    ];

    protected $casts = [
        'active' => 'integer',
    ];

    public function cars()
    {
      return $this->hasMany(Car::class, 'category_id');
    }
    
    public function model()
    {
      return $this->belongsTo(CarModel::class, 'model_id');
    }
}
