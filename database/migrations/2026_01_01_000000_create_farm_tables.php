<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('phone')->nullable();
            $t->string('password');
            $t->string('role')->default('buyer');
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->decimal('min_weight', 6, 2);
            $t->decimal('max_weight', 6, 2);
            $t->unsignedBigInteger('price');
            $t->string('photo')->nullable();
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('buyer_id')->nullable()->constrained('users');
            $t->foreignId('category_id')->constrained();
            $t->foreignId('driver_id')->nullable()->constrained('users');
            $t->unsignedInteger('qty');
            $t->string('source')->default('online');
            $t->string('status')->default('Menunggu Konfirmasi')->index();
            $t->string('delivery_status')->default('Belum Dijadwalkan');
            $t->string('method');
            $t->string('name');
            $t->string('phone');
            $t->text('address')->nullable();
            $t->text('note')->nullable();
            $t->text('reason')->nullable();
            $t->boolean('illustration_accepted')->default(false);
            $t->unsignedBigInteger('subtotal')->default(0);
            $t->unsignedBigInteger('shipping')->default(0);
            $t->unsignedBigInteger('deposit')->default(0);
            $t->unsignedBigInteger('paid')->default(0);
            $t->boolean('cash_allowed')->default(false);
            $t->dateTime('deadline')->nullable()->index();
            $t->dateTime('scheduled_at')->nullable();
            $t->text('driver_note')->nullable();
            $t->dateTime('handed_at')->nullable();
            $t->dateTime('confirmed_at')->nullable();
            $t->string('proof')->nullable();
            $t->string('recipient')->nullable();
            $t->timestamps();
        });
        Schema::create('goats', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained();
            $t->foreignId('order_id')->nullable()->constrained();
            $t->string('tag')->unique();
            $t->string('status')->default('Tersedia');
        });
        Schema::create('stock_logs', function (Blueprint $t) {
            $t->id();
            $t->string('tag');
            $t->string('action');
            $t->text('reason');
            $t->dateTime('created_at');
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained();
            $t->foreignId('driver_id')->nullable()->constrained('users');
            $t->unsignedBigInteger('amount');
            $t->string('method');
            $t->dateTime('created_at');
        });
        Schema::create('cash_deposits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_id')->unique()->constrained();
            $t->dateTime('created_at');
            $t->foreignId('confirmed_by')->nullable()->constrained('users');
            $t->dateTime('confirmed_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['cash_deposits','payments','stock_logs','goats','orders','categories','users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
