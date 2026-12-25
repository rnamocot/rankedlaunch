<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Who follows which maker, and whether a launch has been announced to its maker's followers. */
    public function up(): void
    {
        Schema::create('follows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('follower_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('maker_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['follower_id', 'maker_id']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->timestamp('followers_notified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follows');
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('followers_notified_at'));
    }
};
