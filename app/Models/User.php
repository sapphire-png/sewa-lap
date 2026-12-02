<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;
    protected $table = 'users';
    public $timestamps = false;

    protected $fillable = ['nama', 'username', 'password', 'role', 'no_hp'];
    protected $hidden = ['password'];

    public function bookings() {
        return $this->hasMany(Booking::class, 'user_id');
    }
}