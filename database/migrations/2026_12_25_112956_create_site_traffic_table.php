<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Visits to the whole site per day: where they came from and the page they landed on.
     * Totals only, never tied to a person. Feeds Admin → Analytics.
     */
    public function up(): void
    {
        Schema::create('site_traffic', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('source', 64);
            $table->string('referrer', 191)->default('');
            $table->string('landing', 191);
            $table->unsignedInteger('visits')->default(0);
            $table->unique(['date', 'source', 'referrer', 'landing']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_traffic');
    }
};
