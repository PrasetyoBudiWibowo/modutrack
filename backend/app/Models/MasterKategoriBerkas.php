<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterKategoriBerkas extends Model
{
    protected $table = 'master_kategori_berkas';
    protected $primaryKey = 'kd_kategori_berkas';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_kategori_berkas',
        'kode',
        'nama',
        'keterangan',
        'sensitivitas',
        'punya_kedaluwarsa',
        'boleh_banyak',
        'lama_simpan_bulan',
        'bawaan_sistem',
        'status',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    public function dokumen()
    {
        return $this->hasMany(KaryawanDokumen::class, 'kd_kategori_berkas', 'kd_kategori_berkas');
    }
}
