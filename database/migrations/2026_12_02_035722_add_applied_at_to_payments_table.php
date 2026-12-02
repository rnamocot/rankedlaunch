<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * When a paid plan was applied to a launch. A paid Pro payment that was never applied is a
     * prepaid credit; deleting a launch later must not turn its payment back into a credit.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->timestamp('applied_at')->nullable()->after('status');
        });

        DB::table('payments')->where('status', 'paid')->whereNotNull('product_id')->update(['applied_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('applied_at');
        });
    }
};
