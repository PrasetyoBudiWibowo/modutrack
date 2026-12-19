<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KaryawanIdentitas extends Model
{
    protected $table = 'karyawan_identitas';
    protected $primaryKey = 'kd_karyawan';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_karyawan',
        'no_ktp',
        'no_ktp_hash',
        'no_kk',
        'no_npwp',
        'no_bpjs_kesehatan',
        'no_bpjs_ketenagakerjaan',
        'no_paspor',
        'masa_berlaku_paspor',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    protected $hidden = ['no_ktp_hash'];

    protected $casts = [
        'no_ktp'                  => 'encrypted',
        'no_kk'                   => 'encrypted',
        'no_npwp'                 => 'encrypted',
        'no_bpjs_kesehatan'       => 'encrypted',
        'no_bpjs_ketenagakerjaan' => 'encrypted',
        'no_paspor'               => 'encrypted',
    ];

    public function karyawan()
    {
        return $this->belongsTo(MasterKaryawan::class, 'kd_karyawan', 'kd_karyawan');
    }
}
