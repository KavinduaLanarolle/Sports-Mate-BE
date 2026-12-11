<?php

namespace App\Providers;

use App\Services\Payments\FakeGateway;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\PayHereGateway;
use App\Services\Sms\LogSmsSender;
use App\Services\Sms\SmsSender;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, function () {
            return match (config('sportsmate.payment_driver')) {
                'payhere' => new PayHereGateway(
                    (string) config('sportsmate.payhere.merchant_id'),
                    (string) config('sportsmate.payhere.merchant_secret'),
                    (bool) config('sportsmate.payhere.sandbox'),
                ),
                default => new FakeGateway,
            };
        });

        $this->app->bind(SmsSender::class, LogSmsSender::class);
    }

    public function boot(): void
    {
        //
    }
}
