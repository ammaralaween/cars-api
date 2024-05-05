<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppointmentBidItem extends Model
{
    use HasFactory;

    protected $table = 'appointment_bid_items';

    public $timestamps = true; //by default timestamp false

    protected $fillable = ['price','status','user_id','provider_id','bid_id','extra_field'];

    protected $hidden = [
        'updated_at', 'created_at',
    ];

    public function bid()
    {
      return $this->belongsTo(AppointmentBid::class);
    }

    public function provider()
    {
      return $this->belongsTo(User::class, "provider_id");
    }

    
}
