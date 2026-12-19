<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KaryawanPendidikan extends Model
{
    protected $table = 'karyawan_pendidikan';
    protected $primaryKey = 'kd_pendidikan';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_pendidikan',
        'kd_karyawan',
        'kd_jenjang',
        'nama_institusi',
        'jurusan',
        'tahun_masuk',
        'tahun_lulus',
        'nilai_akhir',
        'no_ijazah',
        'status',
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

    public function jenjang()
    {
        return $this->belongsTo(MasterJenjangPendidikan::class, 'kd_jenjang', 'kd_jenjang');
    }
}
