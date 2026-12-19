<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterBank extends Model
{
    protected $table = 'master_bank';
    protected $primaryKey = 'kd_bank';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'kd_bank',
        'kode',
        'nama',
        'keterangan',
        'status',
        'tgl_input',
        'waktu_input',
        'user_input',
        'alamat_device',
        'type_device',
        'device',
    ];

    public function rekening()
    {
        return $this->hasMany(KaryawanRekening::class, 'kd_bank', 'kd_bank');
    }
}
