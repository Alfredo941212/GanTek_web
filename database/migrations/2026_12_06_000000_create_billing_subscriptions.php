<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->uuid('reference')->unique();
            $table->string('provider_id')->nullable()->unique();
            $table->text('checkout_url')->nullable();
            $table->unsignedInteger('amount_cents');
            $table->string('status');
            $table->timestamp('next_charge_at')->nullable();
            $table->timestamps();
        });

        Schema::create('billing_invoices', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->foreignId('billing_subscription_id')->constrained();
            $table->string('status');
            $table->timestamp('due_at');
            $table->timestamp('modified_at');
            $table->timestamp('paid_until')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_invoices');
        Schema::dropIfExists('billing_subscriptions');
    }
};
