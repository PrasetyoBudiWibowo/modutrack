<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanHrd extends Model
{
    protected $table = 'pengaturan_hrd';
    protected $primaryKey = 'kunci';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kunci',
        'nilai',
        'tipe',
        'keterangan',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    public function riwayat()
    {
        return $this->hasMany(RiwayatPengaturanHrd::class, 'kunci', 'kunci');
    }
}
