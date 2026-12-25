<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** review_notes: why the automatic check left a listing for a person. auto_approved_at: when it approved one itself. */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('review_notes')->nullable();
            $table->timestamp('auto_approved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['review_notes', 'auto_approved_at']);
        });
    }
};
