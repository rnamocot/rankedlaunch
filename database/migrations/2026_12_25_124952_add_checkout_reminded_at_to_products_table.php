<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** When the maker got the one "you didn't finish paying" email for this product. */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->timestamp('checkout_reminded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('checkout_reminded_at');
        });
    }
};
