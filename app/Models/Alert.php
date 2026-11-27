<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class Alert extends Model
{
    use HasFactory, Notifiable;
    protected $table='alerts';
    protected $guarded = [];
    public $timestamps = false;

    /** Recheck the subscription owner's current authority when sending. */
    public function scopeForDelivery($query)
    {
        return $query->whereHas('facility', fn ($facility) => $facility->whereNull('deleted_at'))
            ->whereHas('user', fn ($user) => $user->where('enabled', 1)->where('status', 1)->whereNull('deleted_at')
                ->where(fn ($access) => $access
                    ->whereHas('roles', fn ($roles) => $roles->where('name', 'super'))
                    ->orWhere(fn ($admin) => $admin->whereColumn('users.facility_id', 'alerts.facility_id')
                        ->whereHas('roles', fn ($roles) => $roles->where('name', 'admin')))));
    }
    
    /**
     * Route notifications for the mail channel.
     *
     * @param  \Illuminate\Notifications\Notification  $notification
     * @return string
     */
    public function routeNotificationForMail($notification)
    {
        return $this->email;
    }

    // Private 
    private function sendEmail($result) {
        
    }
    
    public function facility(){
        return $this->belongsTo('App\Models\Facility');
    }

    public function user(){
        return $this->belongsTo('App\Models\User');
    }
}
