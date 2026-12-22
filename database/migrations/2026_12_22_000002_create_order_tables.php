<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Digits only (60123456789), so people can log in with a phone number typed any way.
        Schema::table('users', fn (Blueprint $table) => $table->string('phone_key', 20)->nullable()->unique());

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('package_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('kg');
            $table->timestamps();
        });

        // One row per delivery day, created at cut-off.
        Schema::create('delivery_runs', function (Blueprint $table) {
            $table->id();
            $table->date('delivery_date')->unique();
            $table->dateTime('cutoff_at')->nullable();
            $table->string('truck_name')->nullable();
            $table->decimal('truck_cost', 10, 2)->default(0);
            $table->unsignedInteger('truck_cap')->default(0);
            $table->dateTime('departed_at')->nullable();
            $table->dateTime('settled_at')->nullable();
            $table->json('summary')->nullable();
            $table->timestamps();
        });

        Schema::create('temperature_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_run_id')->constrained()->cascadeOnDelete();
            $table->decimal('celsius', 4, 1);
            $table->dateTime('read_at');
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained();
            $table->date('delivery_date')->index();
            $table->string('source', 10); // one-off, sub
            $table->string('pay_method', 10);
            $table->string('pickup', 4); // door, hub
            $table->string('status', 12)->index();
            $table->decimal('base_rate', 5, 2);
            $table->decimal('buyer_rate', 5, 2);
            $table->decimal('goods', 10, 2);
            $table->decimal('discount', 10, 2);
            $table->decimal('fee', 10, 2);
            $table->decimal('total', 10, 2);
            $table->string('received_by')->nullable();
            $table->dateTime('placed_at');
            $table->dateTime('delivered_at')->nullable();
            $table->string('invoice_no', 20)->nullable()->unique();
            $table->unsignedTinyInteger('stars')->nullable();
            $table->timestamps();
        });

        // One item is one crate with one QR code.
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('listing_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('farm_id')->constrained();
            $table->foreignId('crop_id')->constrained();
            $table->foreignId('package_id')->nullable()->constrained();
            $table->unsignedInteger('kg');
            $table->decimal('price', 8, 2);
            $table->boolean('backup')->default(false);
            $table->string('code', 12)->nullable()->unique();
            $table->string('removed_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('stage'); // 1 farm, 2 Brinchang, 3 hub, 4 delivered
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('scanned_at');
            $table->decimal('weight_kg', 8, 2)->nullable();
            $table->string('grade', 1)->nullable();
            $table->timestamps();
            $table->unique(['order_item_id', 'stage']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10); // charge, refund
            $table->string('method', 10);
            $table->decimal('amount', 10, 2);
            $table->string('reference', 40);
            $table->string('note')->nullable();
            $table->dateTime('paid_at');
            $table->timestamps();
        });

        Schema::create('shortages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('crop_id')->constrained();
            $table->date('delivery_date')->index();
            $table->unsignedInteger('kg');
            $table->timestamps();
        });

        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained();
            $table->date('paid_on');
            $table->decimal('gross', 10, 2);
            $table->decimal('commission', 10, 2);
            $table->decimal('refunds', 10, 2);
            $table->decimal('net', 10, 2);
            $table->timestamps();
        });

        // Money owed to or by a farm. payout_id is empty until the weekly payout includes it.
        Schema::create('farm_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained();
            $table->foreignId('order_item_id')->constrained();
            $table->string('type', 10); // sale, refund
            $table->decimal('gross', 10, 2)->default(0);
            $table->decimal('commission', 10, 2)->default(0);
            $table->decimal('refund', 10, 2)->default(0);
            $table->foreignId('payout_id')->nullable()->constrained();
            $table->timestamps();
            $table->unique(['order_item_id', 'type']);
        });

        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->unique()->constrained();
            $table->string('reason', 40);
            $table->string('note')->nullable();
            $table->string('photo_path')->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('status', 10)->default('open'); // open, refunded, rejected
            $table->timestamps();
        });

        // A chat thread belongs to one farm or buyer account; the other side is always HasilSegar.
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('thread_user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('from_admin');
            $table->text('body');
            $table->dateTime('sent_at');
            $table->dateTime('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('body', 500);
            $table->dateTime('sent_at');
            $table->dateTime('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('demand_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crop_id')->constrained();
            $table->date('date');
            $table->unsignedInteger('kg');
            $table->timestamps();
            $table->unique(['crop_id', 'date']);
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->string('actor', 60);
            $table->string('message', 500);
            $table->boolean('warning')->default(false);
            $table->dateTime('happened_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['activity_logs', 'demand_history', 'notices', 'chat_messages', 'complaints', 'farm_ledger', 'payouts', 'shortages',
            'payments', 'scans', 'order_items', 'orders', 'temperature_readings', 'delivery_runs', 'cart_items'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('phone_key'));
    }
};
