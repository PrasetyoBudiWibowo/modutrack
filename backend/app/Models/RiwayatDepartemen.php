<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatDepartemen extends Model
{
    protected $table = 'riwayat_departemen';
    protected $primaryKey = 'kd_riwayat_departemen';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_riwayat_departemen',
        'kd_departemen',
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
        return $this->belongsTo(MasterJenisRiwayatDepartemen::class, 'kd_jenis_riwayat', 'kd_jenis_riwayat');
    }

    public function departemen()
    {
        return $this->belongsTo(MasterDepartemen::class, 'kd_departemen', 'kd_departemen');
    }
}
