<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

/**
 * Product-wise reseller discount, agreed with the reseller when Admin creates them.
 * It is the reseller's share of each sale of that product to their customers (paid as commission on the
 * GST-exclusive value). When a row exists it overrides the generic Commission Rules for that product.
 */
class ResellerProductDiscount extends Model
{
    use Auditable;

    public const PRODUCT_TYPES = ['plan' => 'Subscription plan', 'ai_package' => 'AI package', 'whatsapp_package' => 'WhatsApp package', 'physical_product' => 'Acrylic stand'];

    /** Order item type → product type */
    public const ITEM_MAP = [
        'subscription_new' => 'plan', 'subscription_renewal' => 'plan', 'additional_qr' => 'plan',
        'ai_package' => 'ai_package', 'whatsapp_package' => 'whatsapp_package', 'acrylic_stand' => 'physical_product',
    ];

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'applies_to_renewal' => 'boolean'];

    public function reseller()
    {
        return $this->belongsTo(Reseller::class);
    }

    public static function forItem(int $resellerId, string $itemType, ?int $itemId): ?self
    {
        $type = self::ITEM_MAP[$itemType] ?? null;
        if (! $type || ! $itemId) {
            return null;
        }

        return self::where('reseller_id', $resellerId)->where('product_type', $type)->where('product_id', $itemId)->where('is_active', true)->first();
    }

    public function label(): string
    {
        return $this->discount_type === 'percent' ? rtrim(rtrim($this->value, '0'), '.').'%' : inr((int) round($this->value * 100)).' per unit';
    }
}
