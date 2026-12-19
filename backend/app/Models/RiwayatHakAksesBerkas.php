<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatHakAksesBerkas extends Model
{
    protected $table = 'riwayat_hak_akses_berkas';
    protected $primaryKey = 'kd_riwayat_hak_akses';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_riwayat_hak_akses',
        'kd_hak_akses_berkas',
        'kd_user',
        'kd_kategori_berkas',
        'aksi',
        'nilai_lama',
        'nilai_baru',
        'alasan',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    protected $casts = [
        'nilai_lama' => 'array',
        'nilai_baru' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(tbl_user::class, 'kd_user', 'kd_user');
    }
    public function kategori()
    {
        return $this->belongsTo(MasterKategoriBerkas::class, 'kd_kategori_berkas', 'kd_kategori_berkas');
    }
}
