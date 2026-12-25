<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KaryawanDraftBerkas extends Model
{
    protected $table = 'karyawan_draft_berkas';
    protected $primaryKey = 'kd_berkas';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_berkas',
        'kd_draft',
        'jenis',
        'nama_file_asli',
        'path_penyimpanan',
        'path_thumbnail',
        'mime',
        'ukuran_byte',
        'checksum',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    protected $hidden = ['path_penyimpanan', 'path_thumbnail'];

    protected $casts = ['ukuran_byte' => 'integer'];

    public function draft()
    {
        return $this->belongsTo(DraftKaryawan::class, 'kd_draft', 'kd_draft');
    }
}
