<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatPengaturanHrd extends Model
{
    protected $table = 'riwayat_pengaturan_hrd';
    protected $primaryKey = 'kd_riwayat_pengaturan';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_riwayat_pengaturan',
        'kunci',
        'nilai_lama',
        'nilai_baru',
        'alasan',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    public function pengaturan()
    {
        return $this->belongsTo(PengaturanHrd::class, 'kunci', 'kunci');
    }
}
