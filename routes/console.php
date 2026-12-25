<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('promotion:run')
    ->yearlyOn(3, 31, '00:05')
    ->timezone('Asia/Karachi');
Schedule::command('alerts:absence')->weekdays()->at('08:40')->timezone('Asia/Karachi');
Schedule::command('db:backup')->dailyAt('02:30')->timezone('Asia/Karachi');
Schedule::command('ai-tutor:prune')->dailyAt('03:15')->timezone('Asia/Karachi');
Schedule::command('attendance:prune-photos')->dailyAt('03:30')->timezone('Asia/Karachi');
Schedule::command('activity:prune')->weeklyOn(0, '03:45')->timezone('Asia/Karachi');
Schedule::command('site:health')->dailyAt('08:00')->timezone('Asia/Karachi');
