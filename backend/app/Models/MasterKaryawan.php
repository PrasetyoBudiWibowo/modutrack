<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterKaryawan extends Model
{
    protected $table = 'master_karyawan';
    protected $primaryKey = 'kd_karyawan';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_karyawan',
        'nomor_induk',
        'nama_lengkap',
        'nama_panggilan',
        'gelar_depan',
        'gelar_belakang',
        'no_hp',
        'foto_path',
        'tgl_masuk_pertama',
        'kd_user',
        'keterangan',
        'kd_jenis_kontrak',
        'tgl_mulai_kontrak',
        'tgl_akhir_kontrak',
        'kd_kontrak_terbaru',
        'kd_perusahaan',
        'kd_divisi',
        'kd_departemen',
        'kd_jabatan',
        'kd_penempatan_berlaku',
        'kd_atasan',
        'status_kerja',
        'kd_status_kerja_berlaku',
        'tgl_sinkron_terakhir',
        'status',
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
    public function atasan()
    {
        return $this->belongsTo(MasterKaryawan::class, 'kd_atasan', 'kd_karyawan');
    }
    public function bawahan()
    {
        return $this->hasMany(MasterKaryawan::class, 'kd_atasan', 'kd_karyawan');
    }
    public function jenisKontrak()
    {
        return $this->belongsTo(MasterJenisKontrak::class, 'kd_jenis_kontrak', 'kd_jenis_kontrak');
    }

    public function profil()
    {
        return $this->hasOne(KaryawanProfil::class, 'kd_karyawan', 'kd_karyawan');
    }
    public function identitas()
    {
        return $this->hasOne(KaryawanIdentitas::class, 'kd_karyawan', 'kd_karyawan');
    }
    public function alamat()
    {
        return $this->hasMany(KaryawanAlamat::class, 'kd_karyawan', 'kd_karyawan');
    }
    public function keluarga()
    {
        return $this->hasMany(KaryawanKeluarga::class, 'kd_karyawan', 'kd_karyawan');
    }
    public function rekening()
    {
        return $this->hasMany(KaryawanRekening::class, 'kd_karyawan', 'kd_karyawan');
    }
    public function pendidikan()
    {
        return $this->hasMany(KaryawanPendidikan::class, 'kd_karyawan', 'kd_karyawan');
    }
    public function pengalaman()
    {
        return $this->hasMany(KaryawanPengalaman::class, 'kd_karyawan', 'kd_karyawan');
    }
    public function dokumen()
    {
        return $this->hasMany(KaryawanDokumen::class, 'kd_karyawan', 'kd_karyawan');
    }
    public function kontrak()
    {
        return $this->hasMany(KaryawanKontrak::class, 'kd_karyawan', 'kd_karyawan');
    }
    public function penempatan()
    {
        return $this->hasMany(KaryawanPenempatan::class, 'kd_karyawan', 'kd_karyawan');
    }
    public function riwayatAtasan()
    {
        return $this->hasMany(KaryawanAtasan::class, 'kd_karyawan', 'kd_karyawan');
    }
    public function statusKerja()
    {
        return $this->hasMany(KaryawanStatusKerja::class, 'kd_karyawan', 'kd_karyawan');
    }
    public function riwayat()
    {
        return $this->hasMany(RiwayatKaryawan::class, 'kd_karyawan', 'kd_karyawan');
    }
}
