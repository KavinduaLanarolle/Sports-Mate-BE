<?php

use Illuminate\Support\Carbon;

if (! function_exists('lkr')) {
    function lkr(int $amount): string
    {
        return 'LKR '.number_format($amount);
    }
}

if (! function_exists('format_hour')) {
    /** 18 -> "6:00 PM", 24 -> "12:00 AM" */
    function format_hour(int $hour): string
    {
        return Carbon::today()->setTime(0, 0)->addHours($hour)->format('g:i A');
    }
}
