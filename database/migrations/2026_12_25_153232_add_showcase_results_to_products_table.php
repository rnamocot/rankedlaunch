<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The maker agreed to show this app's real numbers publicly. */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('showcase_results')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('showcase_results'));
    }
};
