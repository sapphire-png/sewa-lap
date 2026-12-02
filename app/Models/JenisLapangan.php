<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class JenisLapangan extends Model
{
    protected $table = 'jenis_lapangan';
    public $timestamps = false;
    protected $fillable = ['nama'];

    public function lapangans() {
        return $this->hasMany(Lapangan::class, 'jenis_id');
    }
}