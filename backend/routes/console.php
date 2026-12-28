<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Rekonsiliasi pendapatan kemarin setiap hari. Tanpa laporan provider
// hasilnya awaiting_reports (tanpa kredit), jadi aman dijalankan
// sebelum laporan manual/CSV dimasukkan; proses ulang idempoten.
Schedule::command('dinozlink:reconcile-revenue')->daily();
