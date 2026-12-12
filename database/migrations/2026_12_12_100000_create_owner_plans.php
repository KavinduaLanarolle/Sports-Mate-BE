<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('venues', function (Blueprint $table) {
            // Venues an owner registered themselves. Venues the team added have no owner and no plan.
            $table->foreignId('owner_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->timestamp('trial_ends_at')->nullable();
            $table->date('paid_until')->nullable();
        });

        // Bank transfers owners make for their plan, with the receipt they upload.
        Schema::create('plan_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venue_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('amount'); // LKR
            $table->unsignedTinyInteger('months');
            $table->date('paid_on');
            $table->string('bank_reference', 80)->nullable();
            $table->string('receipt_name', 160);
            $table->string('receipt_mime', 60);
            $table->longText('receipt_data'); // base64; serverless hosts have no lasting disk
            $table->string('status', 12)->default('pending'); // pending | approved | rejected
            $table->string('admin_note', 300)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_payments');
        Schema::table('venues', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_id');
            $table->dropColumn(['trial_ends_at', 'paid_until']);
        });
    }
};
