<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Car extends Model
{
    use HasFactory;

    protected $table = 'cars';

    public $timestamps = true; 

    protected $fillable = ['title_ar', 'title_en', 'horse_power', 'max_torque', 'fuel_tank_capacity', 'fuel_type', 
    'seating_capacity', 'year_of_manufacture', 'engine_capacity', 'transmission_type', 'litre_100km', 'max_speed', 
    'number_of_cylinder', 'trunk_size', 'price', 'price_usd', 'price_jd', 'images', 'brand_id', 'model_id', 'type_id', 'category_id','active',
    'type', 'condition', 'brochure', 'test_drive', 'installment_factor', 'battery_capacity', 'battery_distance', 'drive_modes'];


    protected $hidden = [
        'updated_at', 'created_at',
    ];

    protected $casts = [
        'horse_power' => 'integer',
        'max_torque' => 'integer',
        'fuel_tank_capacity' => 'integer',
        'seating_capacity' => 'integer',
        'year_of_manufacture' => 'integer',
        'engine_capacity' => 'integer',
        'max_speed' => 'integer',
        'number_of_cylinder' =>  'integer',
        'trunk_size' =>  'integer',        
    ];

    public function brand()
    {
      return $this->belongsTo(CarBrand::class, 'brand_id');
    }

    public function model()
    {
      return $this->belongsTo(CarModel::class, 'model_id');
    }

    public function type()
    {
      return $this->belongsTo(CarType::class, 'type_id');
    }

    public function category()
    {
      return $this->belongsTo(CarCategory::class, 'category_id');
    }

    public function colors()
    {
      return $this->hasMany(CarColor::class, 'car_id');
    }

    public function features()
    {
      return $this->belongsToMany(Feature::class,'car_features', 'car_id', 'feature_id');
    }

}
