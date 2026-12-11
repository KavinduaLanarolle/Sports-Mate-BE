<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sports', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('area');
            $table->string('address')->nullable();
            $table->decimal('lat', 9, 6)->nullable();
            $table->decimal('lng', 9, 6)->nullable();
            $table->string('phone', 20)->nullable();
            $table->text('description')->nullable();
            $table->string('photo_url')->nullable();
            $table->unsignedTinyInteger('opens_at')->default(6);   // hour 0-23
            $table->unsignedTinyInteger('closes_at')->default(22); // hour 1-24
            $table->unsignedTinyInteger('free_cancel_hours')->default(4);
            $table->boolean('requires_approval')->default(false);
            $table->unsignedSmallInteger('approval_reply_minutes')->default(60);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('courts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sport_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->boolean('indoor')->default(true);
            $table->unsignedInteger('price_per_hour'); // LKR
            $table->unsignedInteger('peak_price_per_hour')->nullable(); // LKR, applies from peak_from
            $table->unsignedTinyInteger('peak_from')->nullable(); // hour
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Admin-managed closures: a court (or whole venue) is unavailable for an hour range on a date.
        Schema::create('slot_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->foreignId('court_id')->nullable()->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedTinyInteger('start_hour');
            $table->unsignedTinyInteger('end_hour');
            $table->string('reason')->nullable();
            $table->timestamps();
            $table->index(['venue_id', 'date']);
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 12)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('court_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->unsignedTinyInteger('start_hour');
            $table->unsignedTinyInteger('end_hour');
            $table->unsignedInteger('amount'); // LKR
            $table->unsignedInteger('wallet_used')->default(0);
            // pending_payment -> (pending_venue) -> confirmed -> cancelled
            $table->string('status', 20)->index();
            $table->boolean('repeats_weekly')->default(false);
            $table->foreignId('series_id')->nullable()->index(); // first booking of a weekly series
            $table->string('cancelled_by', 10)->nullable(); // user | venue | system
            $table->string('cancel_reason')->nullable();
            $table->unsignedInteger('refund_amount')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('hold_expires_at')->nullable();
            $table->timestamps();
            $table->index(['court_id', 'date']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 20);
            $table->string('order_id')->unique();
            $table->unsignedInteger('amount'); // LKR
            $table->string('currency', 3)->default('LKR');
            $table->string('status', 20)->default('initiated'); // initiated | paid | failed | refunded
            $table->string('provider_ref')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();
        });

        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('amount'); // + credit, - debit, LKR
            $table->string('description');
            $table->timestamps();
        });

        Schema::create('phone_otps', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20)->index();
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['phone_otps', 'wallet_transactions', 'payments', 'bookings', 'slot_blocks', 'courts', 'venues', 'sports'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
