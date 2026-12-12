<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every sports court we know about in Sri Lanka, partner or not (the court map).
        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->json('sports');                 // e.g. ["badminton","tennis"]
            $table->string('area')->nullable();
            $table->string('address')->nullable();
            $table->decimal('lat', 9, 6);
            $table->decimal('lng', 9, 6);
            $table->string('phone', 40)->nullable();
            $table->string('website')->nullable();
            $table->string('source', 20)->default('manual'); // osm | manual
            $table->string('source_ref', 40)->nullable()->unique(); // e.g. osm:way/123
            $table->foreignId('venue_id')->nullable()->constrained()->nullOnDelete(); // set once the owner joins
            $table->boolean('is_hidden')->default(false);
            $table->timestamps();
            $table->index(['lat', 'lng']);
        });

        // "Claim this venue" / "List your court" requests from owners.
        Schema::create('venue_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->nullable()->constrained()->nullOnDelete();
            $table->string('venue_name');
            $table->string('area')->nullable();
            $table->string('sports')->nullable();
            $table->string('owner_name');
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->text('message')->nullable();
            $table->string('status', 12)->default('new'); // new | contacted | joined | rejected
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('venue_claims');
        Schema::dropIfExists('listings');
    }
};
