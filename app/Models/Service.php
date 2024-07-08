<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use HasFactory;

    protected $table = 'services';

    public $timestamps = true; //by default timestamp false

    protected $fillable = ['name','email', 'phone', 'model', 'km', 'date', 'active', 'status','extra_field'];

    protected $hidden = [
        'updated_at', 'created_at',
    ];
}
