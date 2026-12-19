<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArsipBerkasKaryawan extends Model
{
    protected $table = 'arsip_berkas_karyawan';
    protected $primaryKey = 'kd_arsip';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_arsip',
        'kd_dokumen',
        'kd_karyawan',
        'tgl_arsip',
        'alasan_arsip',
        'kd_status_kerja_pemicu',
        'path_asal',
        'path_arsip',
        'checksum',
        'status',
        'tgl_pulih',
        'user_pulih',
        'alasan_pulih',
        'tgl_musnah',
        'user_musnah',
        'alasan_musnah',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    protected $hidden = ['path_asal', 'path_arsip'];

    public function dokumen()
    {
        return $this->belongsTo(KaryawanDokumen::class, 'kd_dokumen', 'kd_dokumen');
    }
    public function karyawan()
    {
        return $this->belongsTo(MasterKaryawan::class, 'kd_karyawan', 'kd_karyawan');
    }
    public function statusKerjaPemicu()
    {
        return $this->belongsTo(KaryawanStatusKerja::class, 'kd_status_kerja_pemicu', 'kd_status_kerja');
    }
}
