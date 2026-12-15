<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Supplier;
use Illuminate\Support\Facades\Auth;
class Product extends Model
{
    use HasFactory;

    /**
     * Table & primary key match the existing "product" table structure
     * (product_id is AUTO_INCREMENT, not the Laravel default "id").
     */
    protected $table = 'product';
    protected $primaryKey = 'product_id';

    public $timestamps = false; 

    protected $fillable = [
        'product_name',
        'category_id',
        'supplier_id',
        'price',
        'qty',
        'product_type',
        'image',
        'description',
        'status',
        'cost',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'qty'   => 'integer',
        'cost'  => 'decimal:2',
    ];

    /**
     * Keep price history centralised on the Product model so prices are audited
     * whether a product is created from the catalogue form, POS quick-add, or
     * another Eloquent-based workflow. Stock-only saves are ignored.
     */
    protected static function booted(): void
    {
        static::created(function (Product $product) {
            $product->recordPriceHistory('selling_price', null, $product->price, 'created');
            $product->recordPriceHistory('unit_cost', null, $product->cost, 'created');
        });

        static::updated(function (Product $product) {
            if ($product->wasChanged('price')) {
                $product->recordPriceHistory('selling_price', $product->getOriginal('price'), $product->price, 'updated');
            }

            if ($product->wasChanged('cost')) {
                $product->recordPriceHistory('unit_cost', $product->getOriginal('cost'), $product->cost, 'updated');
            }
        });
    }

    private function recordPriceHistory(string $priceType, $previousPrice, $newPrice, string $changeType): void
    {
        ProductPriceHistory::create([
            'product_id' => $this->product_id,
            'price_type' => $priceType,
            'previous_price' => $previousPrice,
            'new_price' => $newPrice,
            'change_type' => $changeType,
            'changed_by' => Auth::id(),
        ]);
    }

    /**
     * Adjust the FK / model names below if your Category / Supplier
     * models use different keys.
     */
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id', 'category_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'supplier_id');
    }

    /** Stock-tracked unless explicitly classified as non-stock. Legacy Drink/Food values remain stock-tracked. */
    public function isStockTracked(): bool
    {
        $type = strtolower(trim((string) $this->product_type));
        return ! in_array($type, ['non-stock', 'non stock', 'nonstock', 'no stock', 'service', 'digital', 'untracked'], true);
    }
}