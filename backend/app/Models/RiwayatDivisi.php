<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatDivisi extends Model
{
    protected $table = 'riwayat_divisi';
    protected $primaryKey = 'kd_riwayat_divisi';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_riwayat_divisi',
        'kd_divisi',
        'kd_jenis_riwayat',
        'nama_lama',
        'nama_baru',
        'tgl_berlaku',
        'alasan',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    protected $casts = [
        'nama_lama' => 'array',
        'nama_baru' => 'array',
    ];

    public function jenis()
    {
        return $this->belongsTo(MasterJenisRiwayatDivisi::class, 'kd_jenis_riwayat', 'kd_jenis_riwayat');
    }

    public function divisi()
    {
        return $this->belongsTo(MasterDivisi::class, 'kd_divisi', 'kd_divisi');
    }
}
