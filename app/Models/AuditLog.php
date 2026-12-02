<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'audit_log';
    public $timestamps = false;
    protected $fillable = ['user_id', 'aksi', 'booking_id', 'keterangan'];

    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }
    public function booking() {
        return $this->belongsTo(Booking::class, 'booking_id');
    }
}