<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterJenisKontrak extends Model
{
    protected $table = 'master_jenis_kontrak';
    protected $primaryKey = 'kd_jenis_kontrak';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_jenis_kontrak',
        'kode',
        'nama',
        'keterangan',
        'wajib_tanggal',
        'wajib_dokumen',
        'maks_perpanjangan',
        'maks_total_bulan',
        'aksi_batas',
        'hari_peringatan',
        'status',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    public function kontrak()
    {
        return $this->hasMany(KaryawanKontrak::class, 'kd_jenis_kontrak', 'kd_jenis_kontrak');
    }
}
