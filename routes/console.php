<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Evaluasi otomatis keterlambatan/Alpha berbasis shift aktif masing-masing pegawai & hari libur
Schedule::command('absensi:alpha')
    ->timezone('Asia/Makassar')
    ->hourly()
    ->between('10:00', '20:00')
    ->withoutOverlapping();

// Backup harian otomatis database MySQL & lampiran privat (pukul 01:00 WITA, retensi 14 hari)
Schedule::command('sip:backup --keep=14')
    ->timezone('Asia/Makassar')
    ->dailyAt('01:00')
    ->withoutOverlapping();
