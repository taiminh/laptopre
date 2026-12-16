<?php
// app/Model/WarrantyCenter.php
namespace App\Model;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarrantyCenter extends Model
{
    protected $fillable = [
        'warranty_brand_id', 'city', 'address',
        'phone', 'fax', 'products', 'source_hash',
    ];

    public function brand(): BelongsTo
    {
        return $this->belongsTo('App\Model\WarrantyBrand', 'warranty_brand_id');
    }
}