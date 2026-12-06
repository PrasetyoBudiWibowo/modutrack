<?php

namespace App\Models;

use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

class PersonalAccessToken extends SanctumPersonalAccessToken
{
    public $incrementing = false;
    protected $keyType = 'string';

    protected static function booted(): void
    {
        static::creating(function (self $token) {
            $namaKunci = $token->getKeyName();

            if (empty($token->{$namaKunci})) {
                $token->{$namaKunci} = 'TKN-' . Str::ulid();
            }
        });
    }
}
