<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppointmentItem extends Model
{
    use HasFactory;

    protected $table = 'appointment_items';

    public $timestamps = true; //by default timestamp false

    protected $fillable = [
        'amount', 'price', 'appointment_id', 'service_id'
      ];

    protected $hidden = [
        'updated_at', 'created_at',
    ];

    public function appointment()
    {
      return $this->belongsTo(Appointment::class);
    }
}
