<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Apps their makers want to sell, and the messages buyers send. Amounts are whole US dollars. */
    public function up(): void
    {
        Schema::create('sale_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('price');
            $table->unsignedInteger('monthly_revenue')->nullable();
            $table->unsignedInteger('monthly_users')->nullable();
            $table->json('includes');
            $table->text('notes');
            $table->timestamp('sold_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sale_inquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('offer')->nullable();
            $table->text('message');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_inquiries');
        Schema::dropIfExists('sale_listings');
    }
};
