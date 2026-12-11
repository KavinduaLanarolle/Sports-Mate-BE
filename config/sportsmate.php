<?php

return [
    'payment_driver' => env('PAYMENT_DRIVER', 'fake'), // fake | payhere

    'payhere' => [
        'merchant_id' => env('PAYHERE_MERCHANT_ID', ''),
        'merchant_secret' => env('PAYHERE_MERCHANT_SECRET', ''),
        'sandbox' => env('PAYHERE_SANDBOX', true),
    ],

    // In local/testing the OTP is returned in the API response so you can sign in without SMS.
    'otp_debug' => env('OTP_DEBUG', env('APP_ENV') !== 'production'),

    'repeat_weeks' => 4,
];
