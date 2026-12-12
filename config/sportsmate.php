<?php

return [
    'payment_driver' => env('PAYMENT_DRIVER', 'fake'), // fake | payhere

    'payhere' => [
        'merchant_id' => env('PAYHERE_MERCHANT_ID', ''),
        'merchant_secret' => env('PAYHERE_MERCHANT_SECRET', ''),
        'sandbox' => env('PAYHERE_SANDBOX', true),
    ],

    // In local/testing the sign-in code is shown on screen / returned by the API so you can sign in without email.
    // Hosts without a scheduler (e.g. Vercel) release unpaid holds during requests instead, at most once a minute.
    'release_holds_on_request' => (bool) env('HOLD_RELEASE_ON_REQUEST', false),
    'otp_debug' => env('OTP_DEBUG', env('APP_ENV') !== 'production'),

    'repeat_weeks' => 4,

    // Owners who register their venue themselves: free trial, then a monthly plan paid by bank transfer.
    // The venue stays bookable for grace_days after the plan ends, then hides until a receipt is approved.
    'owners' => [
        'trial_days' => (int) env('OWNER_TRIAL_DAYS', 30),
        'grace_days' => (int) env('OWNER_GRACE_DAYS', 7),
        'monthly_fee' => (int) env('OWNER_MONTHLY_FEE', 2500), // LKR
        'bank' => [
            'bank' => env('BANK_NAME', ''),
            'branch' => env('BANK_BRANCH', ''),
            'account_name' => env('BANK_ACCOUNT_NAME', ''),
            'account_number' => env('BANK_ACCOUNT_NUMBER', ''),
        ],
    ],

    // The mobile app. Once a player has booked, the website sends them to the app for
    // their games, tickets, changes and wallet. Store links show as "coming soon" until set.
    'app' => [
        'only_after_booking' => (bool) env('APP_ONLY_AFTER_BOOKING', true),
        'android_url' => env('ANDROID_APP_URL'),
        'ios_url' => env('IOS_APP_URL'),
    ],
];
