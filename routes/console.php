<?php

use Illuminate\Support\Facades\Schedule;

// Perintah artisan aplikasi ada di app/Console/Commands (mis. admin:buat).

// Butuh cron `php artisan schedule:run` setiap menit di server.
Schedule::command('program:anonimkan')->dailyAt('00:30')->withoutOverlapping();
