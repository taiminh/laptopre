<?php
namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class StoreOrderItem extends Model
{
    protected $table = 'store_order_items';

    protected $fillable = [
        'order_id', 'product_id', 'config_id', 'product_name', 'qty', 'price', 
        'is_combo', 'parent_product_id', 'promotion_detail', 'gift_type', 'gift_detail'
    ];

    // Ép kiểu JSON thành Array
    protected $casts = [
        'promotion_detail' => 'array',
        'gift_detail' => 'array',
        'is_combo' => 'boolean',
    ];

    public function config()
    {
        return $this->belongsTo('App\Model\Config', 'config_id');
    }

    public function product()
    {
        return $this->belongsTo('App\Model\Product', 'product_id');
    }

    /**
     * Resolve parent Product via direct product_id or fallback through Config -> Color -> Product.
     */
    public function resolvedProduct()
    {
        if ($this->relationLoaded('product') && $this->product) {
            return $this->product;
        }
        if ($this->relationLoaded('config') && $this->config && $this->config->color && $this->config->color->product) {
            return $this->config->color->product;
        }
        return $this->product ?: ($this->config && $this->config->color ? $this->config->color->product : null);
    }
}