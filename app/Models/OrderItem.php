<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory;

    protected $table = 'order_items';
    protected $primaryKey = 'order_item_id';

    // The legacy order_items table has no created_at / updated_at.
    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'product_id',
        'quantity',
        'price',
        'discount_percent',
        'discount_amount',
        'unit_cost',
        'applied_offer_id',
        'applied_offer_product_name',
        'applied_offer_regular_price',
        'applied_offer_discount_percent',
        'applied_offer_discount_amount',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'price' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'applied_offer_id' => 'integer',
        'applied_offer_regular_price' => 'decimal:2',
        'applied_offer_discount_percent' => 'decimal:2',
        'applied_offer_discount_amount' => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id', 'order_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }

    public function appliedOffer()
    {
        return $this->belongsTo(Offer::class, 'applied_offer_id', 'offer_id');
    }
}
