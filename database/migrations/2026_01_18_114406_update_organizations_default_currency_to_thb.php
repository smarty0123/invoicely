<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('organizations')
            ->where('default_currency', 'USD')
            ->update(['default_currency' => 'THB']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('organizations')
            ->where('default_currency', 'THB')
            ->update(['default_currency' => 'USD']);
    }
};
