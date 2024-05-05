<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppointmentBid extends Model
{
    use HasFactory;
    
    protected $table = 'appointment_bids';

    public $timestamps = true; //by default timestamp false

    protected $fillable = ['price','status','user_id','appointment_id','extra_field'];

    protected $hidden = [
        'updated_at', 'created_at',
    ];

    public function appointment()
    {
      return $this->belongsTo(Appointments::class);
    }

    public function items()
    {
      return $this->hasMany(AppointmentBidItem::class, "bid_id");
    }


}
