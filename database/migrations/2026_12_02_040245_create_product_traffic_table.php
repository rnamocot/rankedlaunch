<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Product page views per day, broken down by dimension (source, device, country).
     * Feeds the Pro analytics panel in the launch hub.
     */
    public function up(): void
    {
        Schema::create('product_traffic', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('dimension', 16);
            $table->string('value', 64);
            $table->unsignedInteger('views')->default(0);
            $table->unique(['product_id', 'date', 'dimension', 'value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_traffic');
    }
};
