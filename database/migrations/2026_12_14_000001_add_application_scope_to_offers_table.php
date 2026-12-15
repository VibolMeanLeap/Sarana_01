<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('offers')) {
            throw new RuntimeException('The offers table must exist before offer application scope can be added.');
        }

        if (! Schema::hasColumn('offers', 'application_scope')) {
            Schema::table('offers', function (Blueprint $table): void {
                // Existing promotions retain website-only behavior after migration.
                $table->string('application_scope', 20)->default('website')->after('new_price');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('offers') && Schema::hasColumn('offers', 'application_scope')) {
            Schema::table('offers', function (Blueprint $table): void {
                $table->dropColumn('application_scope');
            });
        }
    }
};
