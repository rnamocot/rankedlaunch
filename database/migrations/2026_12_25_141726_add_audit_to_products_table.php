<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Latest website audit (see App\Services\SiteAudit) and when it ran. */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->json('audit')->nullable();
            $table->timestamp('audited_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['audit', 'audited_at']);
        });
    }
};
