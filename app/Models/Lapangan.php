<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Lapangan extends Model
{
    protected $table = 'lapangan';
    public $timestamps = false;
    protected $fillable = ['nama', 'jenis_id', 'gambar', 'jam_buka', 'jam_tutup', 'jam_mulai_lampu', 'status'];

    public function jenis() {
        return $this->belongsTo(JenisLapangan::class, 'jenis_id');
    }
    public function tarifs() {
        return $this->hasMany(Tarif::class, 'lapangan_id');
    }
}