<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** When the one-time "go Pro" follow-up email was sent for a Free launch. */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->timestamp('notified_pro_offer_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('notified_pro_offer_at');
        });
    }
};
