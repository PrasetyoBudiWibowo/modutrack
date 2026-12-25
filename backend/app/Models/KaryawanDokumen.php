<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KaryawanDokumen extends Model
{
    protected $table = 'karyawan_dokumen';
    protected $primaryKey = 'kd_dokumen';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_dokumen',
        'kd_karyawan',
        'kd_kategori_berkas',
        'judul',
        'nomor_dokumen',
        'nama_file_asli',
        'path_penyimpanan',
        'path_thumbnail',
        'mime',
        'ukuran_byte',
        'checksum',
        'tgl_terbit',
        'tgl_kedaluwarsa',
        'kd_kontrak',
        'kd_penempatan',
        'kd_dokumen_sebelumnya',
        'versi',
        'status',
        'lokasi_file',
        'jatuh_tempo_retensi',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    protected $hidden = ['path_penyimpanan', 'path_thumbnail'];

    public function karyawan()
    {
        return $this->belongsTo(MasterKaryawan::class, 'kd_karyawan', 'kd_karyawan');
    }
    public function kategori()
    {
        return $this->belongsTo(MasterKategoriBerkas::class, 'kd_kategori_berkas', 'kd_kategori_berkas');
    }
    public function kontrak()
    {
        return $this->belongsTo(KaryawanKontrak::class, 'kd_kontrak', 'kd_kontrak');
    }
    public function penempatan()
    {
        return $this->belongsTo(KaryawanPenempatan::class, 'kd_penempatan', 'kd_penempatan');
    }
    public function versiSebelumnya()
    {
        return $this->belongsTo(KaryawanDokumen::class, 'kd_dokumen_sebelumnya', 'kd_dokumen');
    }
    public function arsip()
    {
        return $this->hasMany(ArsipBerkasKaryawan::class, 'kd_dokumen', 'kd_dokumen');
    }
}
