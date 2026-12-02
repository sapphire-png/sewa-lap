<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Tarif extends Model
{
    protected $table = 'tarif';
    public $timestamps = false;
    protected $fillable = ['lapangan_id', 'tipe_hari', 'pakai_lampu', 'harga_per_jam'];

    public function lapangan() {
        return $this->belongsTo(Lapangan::class, 'lapangan_id');
    }
}