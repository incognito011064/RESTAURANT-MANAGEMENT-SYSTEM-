<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\Offer;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('offers:expire', function () {
    $count = Offer::whereDate('ends_at', '<', today())->where('is_active', true)->update(['is_active' => false]);
    $this->info("{$count} expired offers marked inactive.");
})->purpose('Mark expired restaurant offers inactive');
