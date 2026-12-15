<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('product_price_histories')) {
            Schema::create('product_price_histories', function (Blueprint $table) {
                $table->bigIncrements('id');
                // No FK is added because the legacy product table uses a custom,
                // separately-managed primary key. This avoids changing its schema.
                $table->unsignedBigInteger('product_id');
                $table->string('price_type', 32);
                $table->decimal('previous_price', 10, 2)->nullable();
                $table->decimal('new_price', 10, 2);
                $table->string('change_type', 24)->default('updated');
                $table->unsignedBigInteger('changed_by')->nullable();
                $table->timestamp('changed_at')->useCurrent();
                $table->index(['product_id', 'changed_at'], 'product_price_histories_product_changed_at_index');
            });
        }

        // Existing products have no recoverable pre-deployment audit trail.
        // Save their current values as an explicitly-labelled starting snapshot.
        if (Schema::hasTable('product')) {
            DB::table('product')
                ->select('product_id', 'price', 'cost')
                ->chunkById(500, function ($products) {
                    $rows = [];
                    $productIds = $products->pluck('product_id')->all();
                    $baselineKeys = [];

                    // Keep the backfill safe to retry if a migration is interrupted.
                    DB::table('product_price_histories')
                        ->whereIn('product_id', $productIds)
                        ->where('change_type', 'baseline')
                        ->get(['product_id', 'price_type'])
                        ->each(function ($entry) use (&$baselineKeys) {
                            $baselineKeys[$entry->product_id.':'.$entry->price_type] = true;
                        });

                    foreach ($products as $product) {
                        $sellingKey = $product->product_id.':selling_price';
                        if ($product->price !== null && ! isset($baselineKeys[$sellingKey])) {
                            $rows[] = [
                                'product_id' => $product->product_id,
                                'price_type' => 'selling_price',
                                'previous_price' => null,
                                'new_price' => $product->price,
                                'change_type' => 'baseline',
                                'changed_by' => null,
                                'changed_at' => now(),
                            ];
                        }

                        $costKey = $product->product_id.':unit_cost';
                        if ($product->cost !== null && ! isset($baselineKeys[$costKey])) {
                            $rows[] = [
                                'product_id' => $product->product_id,
                                'price_type' => 'unit_cost',
                                'previous_price' => null,
                                'new_price' => $product->cost,
                                'change_type' => 'baseline',
                                'changed_by' => null,
                                'changed_at' => now(),
                            ];
                        }
                    }

                    if ($rows !== []) {
                        DB::table('product_price_histories')->insert($rows);
                    }
                }, 'product_id');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_price_histories');
    }
};
