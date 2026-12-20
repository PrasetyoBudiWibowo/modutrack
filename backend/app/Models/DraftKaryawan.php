<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DraftKaryawan extends Model
{
    protected $table = 'draft_karyawan';
    protected $primaryKey = 'kd_draft';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_draft',
        'kd_user',
        'judul',
        'data',
        'langkah_terakhir',
        'versi',
        'status',
        'kd_karyawan',
        'tgl_ubah',
        'waktu_ubah',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    protected $casts = [
        'data'             => 'encrypted:array',
        'langkah_terakhir' => 'integer',
        'versi'            => 'integer',
    ];

    public function karyawan()
    {
        return $this->belongsTo(MasterKaryawan::class, 'kd_karyawan', 'kd_karyawan');
    }
}