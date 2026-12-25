<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** How many of the Pro offer emails a launch has had; notified_pro_offer_at is when the last one went out. */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedTinyInteger('pro_offers_sent')->default(0);
        });

        DB::table('products')->whereNotNull('notified_pro_offer_at')->update(['pro_offers_sent' => 1]);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('pro_offers_sent');
        });
    }
};
