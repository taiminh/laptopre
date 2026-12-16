<?php
// app/Model/WarrantyBrand.php
namespace App\Model;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WarrantyBrand extends Model
{
    protected $fillable = [
        'slug', 'name', 'logo_url', 'policy_url',
        'policy_content', 'source_url', 'last_synced_at',
    ];

    protected $casts = [
        'last_synced_at' => 'datetime',
    ];

    /**
     * Quan hệ 1-n với WarrantyCenter - dùng cho Blade và Controller
     */
    public function centers(): HasMany
    {
        return $this->hasMany('App\Model\WarrantyCenter', 'warranty_brand_id');
    }
}