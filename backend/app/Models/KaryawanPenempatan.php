<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KaryawanPenempatan extends Model
{
    protected $table = 'karyawan_penempatan';
    protected $primaryKey = 'kd_penempatan';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_penempatan',
        'kd_karyawan',
        'kd_jenis_penempatan',
        'kd_perusahaan',
        'kd_divisi',
        'kd_departemen',
        'kd_jabatan',
        'sifat',
        'nomor_sk',
        'tgl_sk',
        'tgl_mulai',
        'tgl_selesai',
        'alasan',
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
    public function jenis()
    {
        return $this->belongsTo(MasterJenisPenempatan::class, 'kd_jenis_penempatan', 'kd_jenis_penempatan');
    }
    public function perusahaan()
    {
        return $this->belongsTo(MasterPerusahaan::class, 'kd_perusahaan', 'kd_perusahaan');
    }
    public function divisi()
    {
        return $this->belongsTo(MasterDivisi::class, 'kd_divisi', 'kd_divisi');
    }
    public function departemen()
    {
        return $this->belongsTo(MasterDepartemen::class, 'kd_departemen', 'kd_departemen');
    }
    public function jabatan()
    {
        return $this->belongsTo(MasterJabatan::class, 'kd_jabatan', 'kd_jabatan');
    }
    public function dokumen()
    {
        return $this->hasMany(KaryawanDokumen::class, 'kd_penempatan', 'kd_penempatan');
    }
}
