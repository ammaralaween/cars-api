<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FreelacerService extends Model
{
    use HasFactory;

    protected $table = 'services';

    public $timestamps = true; //by default timestamp false

    protected $fillable = ['uid','cate_id', 'is_sub_category','parent_id','name','name_ar','cover','duration','price','off','discount','descriptions', 'descriptions_ar','order','images','status','extra_field'];

    public function providers()
    {
      return $this->belongsToMany(Freelancer::class, 'provider_services', 'service_id', 'provider_id');
    }

    protected $hidden = [
        'updated_at', 'created_at',
    ];

    protected $casts = [
        'uid' => 'integer',
        'cate_id' => 'integer',
        'parent_id' => 'integer',
        'status' => 'integer',
    ];

    public function childs()
    {
      return $this->hasMany(FreelacerService::class, 'parent_id');
    }
    
    public function parent()
    {
      return $this->belongsTo(FreelacerService::class, 'parent_id');
    }
}
