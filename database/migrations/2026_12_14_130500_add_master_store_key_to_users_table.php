<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'master_store_key')) {
            Schema::table('users', function (Blueprint $table) {
                // NULL for ordinary staff. A unique non-null store key identifies
                // the one protected owner account for that store.
                $table->string('master_store_key', 64)
                    ->nullable()
                    ->unique('users_master_store_key_unique')
                    ->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'master_store_key')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique('users_master_store_key_unique');
                $table->dropColumn('master_store_key');
            });
        }
    }
};
