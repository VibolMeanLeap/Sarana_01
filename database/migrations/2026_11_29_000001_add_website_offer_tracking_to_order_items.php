<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Store immutable offer attribution on website order lines.
     *
     * Deliberately no foreign key is added to offers: the numeric offer reference
     * remains readable in historical order lines even if old data is imported
     * or an offer was removed before the deletion guard was introduced.
     */
    public function up(): void
    {
        if (! Schema::hasTable('order_items')) {
            throw new RuntimeException('The order_items table must exist before website offer tracking can be installed.');
        }

        $missing = [];
        foreach ([
            'applied_offer_id',
            'applied_offer_product_name',
            'applied_offer_regular_price',
            'applied_offer_discount_percent',
            'applied_offer_discount_amount',
        ] as $column) {
            if (! Schema::hasColumn('order_items', $column)) {
                $missing[] = $column;
            }
        }

        if ($missing !== []) {
            Schema::table('order_items', function (Blueprint $table) use ($missing): void {
                if (in_array('applied_offer_id', $missing, true)) {
                    $table->bigInteger('applied_offer_id')->nullable();
                }
                if (in_array('applied_offer_product_name', $missing, true)) {
                    $table->string('applied_offer_product_name', 255)->nullable();
                }
                if (in_array('applied_offer_regular_price', $missing, true)) {
                    $table->decimal('applied_offer_regular_price', 10, 2)->nullable();
                }
                if (in_array('applied_offer_discount_percent', $missing, true)) {
                    $table->decimal('applied_offer_discount_percent', 5, 2)->nullable();
                }
                if (in_array('applied_offer_discount_amount', $missing, true)) {
                    $table->decimal('applied_offer_discount_amount', 10, 2)->nullable();
                }
            });
        }

        $indexes = collect(DB::select('SHOW INDEX FROM `order_items`'))
            ->pluck('Key_name')
            ->map(fn ($name) => (string) $name);

        if (! $indexes->contains('order_items_applied_offer_idx')) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->index('applied_offer_id', 'order_items_applied_offer_idx');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('order_items')) {
            return;
        }

        $indexes = collect(DB::select('SHOW INDEX FROM `order_items`'))->pluck('Key_name');
        if ($indexes->contains('order_items_applied_offer_idx')) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->dropIndex('order_items_applied_offer_idx');
            });
        }

        $columns = [
            'applied_offer_discount_amount',
            'applied_offer_discount_percent',
            'applied_offer_regular_price',
            'applied_offer_product_name',
            'applied_offer_id',
        ];
        foreach ($columns as $column) {
            if (Schema::hasColumn('order_items', $column)) {
                Schema::table('order_items', function (Blueprint $table) use ($column): void {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
