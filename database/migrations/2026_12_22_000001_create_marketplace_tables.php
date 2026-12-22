<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->decimal('value', 10, 2);
            $table->timestamps();
        });

        Schema::create('farms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('area', 40);
            $table->boolean('mygap')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('buyers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 40);
            $table->string('address');
            $table->string('area', 4);
            $table->string('sub_pickup', 4)->default('door');
            $table->date('subscribed_since')->nullable();
            $table->unsignedInteger('past_deliveries')->default(0);
            $table->timestamps();
        });

        Schema::create('crops', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 20)->unique();
            $table->string('name', 40);
            $table->string('name_en', 40);
            $table->decimal('ref_price', 8, 2);
            $table->string('emoji', 8);
            $table->timestamps();
        });

        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $table->foreignId('crop_id')->constrained();
            $table->unsignedInteger('ready_kg');
            $table->unsignedInteger('base_kg');
            $table->decimal('price', 8, 2);
            $table->unsignedInteger('moq');
            $table->timestamps();
        });

        Schema::create('farm_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $table->foreignId('crop_id')->constrained();
            $table->date('date');
            $table->string('type', 10); // tanam, baja, racun, tuai, lain
            $table->string('note');
            $table->unsignedSmallInteger('safety_days')->default(0);
            $table->timestamps();
            $table->index(['farm_id', 'crop_id', 'type']);
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 4)->unique();
            $table->string('name');
            $table->string('description');
            $table->timestamps();
        });

        Schema::create('package_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->foreignId('crop_id')->constrained();
            $table->unsignedInteger('kg');
            $table->timestamps();
        });

        // A standing order for either one crop or one package.
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('crop_id')->nullable()->constrained();
            $table->foreignId('package_id')->nullable()->constrained();
            $table->unsignedInteger('kg')->nullable();
            $table->json('days');
            $table->foreignId('preferred_farm_id')->nullable()->constrained('farms')->nullOnDelete();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['subscriptions', 'package_items', 'packages', 'farm_records', 'listings', 'crops', 'buyers', 'farms', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
