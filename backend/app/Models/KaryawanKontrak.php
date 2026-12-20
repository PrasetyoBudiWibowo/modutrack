<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KaryawanKontrak extends Model
{
    protected $table = 'karyawan_kontrak';
    protected $primaryKey = 'kd_kontrak';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_kontrak',
        'kd_karyawan',
        'kd_perusahaan',
        'kd_jenis_kontrak',
        'nomor_kontrak',
        'perpanjangan_ke',
        'kd_kontrak_sebelumnya',
        'kd_kontrak_awal',
        'tgl_mulai',
        'tgl_selesai',
        'tgl_efektif',
        'tgl_bergabung',
        'tgl_selesai_rencana',
        'sebab_berakhir',
        'alasan_berakhir',
        'keterangan',
        'dibatalkan',
        'alasan_batal',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    public function karyawan()
    {
        return $this->belongsTo(MasterKaryawan::class, 'kd_karyawan', 'kd_karyawan');
    }

    public function perusahaan()
    {
        return $this->belongsTo(MasterPerusahaan::class, 'kd_perusahaan', 'kd_perusahaan');
    }

    public function jenis()
    {
        return $this->belongsTo(MasterJenisKontrak::class, 'kd_jenis_kontrak', 'kd_jenis_kontrak');
    }

    public function sebelumnya()
    {
        return $this->belongsTo(KaryawanKontrak::class, 'kd_kontrak_sebelumnya', 'kd_kontrak');
    }

    public function penerus()
    {
        return $this->hasMany(KaryawanKontrak::class, 'kd_kontrak_sebelumnya', 'kd_kontrak');
    }

    public function dokumen()
    {
        return $this->hasMany(KaryawanDokumen::class, 'kd_kontrak', 'kd_kontrak');
    }
}
