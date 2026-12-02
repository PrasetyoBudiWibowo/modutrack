<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanKeamanan extends Model
{
    protected $table = 'master_pengaturan_keamanan';
    protected $primaryKey = 'kunci';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kunci',
        'nilai',
        'tipe',
        'nilai_min',
        'nilai_maks',
        'kelompok',
        'judul',
        'keterangan',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];
}
