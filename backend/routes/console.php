<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Service\PengaturanHrdService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('login:bersihkan-percobaan')->dailyAt('02:00')->withoutOverlapping();

Schedule::command('karyawan:sinkron')
    ->everyMinute()
    ->when(fn() => app(PengaturanHrdService::class)->waktunyaSinkronKaryawan())
    ->withoutOverlapping(30);

Schedule::command('karyawan:bersihkan-draft')->dailyAt('01:30')->withoutOverlapping();

Schedule::command('akun:kedaluwarsa')->dailyAt('00:10')->withoutOverlapping();
