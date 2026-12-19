<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HakAksesKategoriBerkas extends Model
{
    protected $table = 'hak_akses_kategori_berkas';
    protected $primaryKey = 'kd_hak_akses_berkas';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_hak_akses_berkas',
        'kd_user',
        'kd_kategori_berkas',
        'bisa_lihat',
        'bisa_unduh',
        'bisa_unggah',
        'bisa_hapus',
        'bisa_lihat_arsip',
        'bisa_pulihkan_arsip',
        'bisa_musnahkan_arsip',
        'cakupan',
        'berlaku_sampai',
        'status_akses',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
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
