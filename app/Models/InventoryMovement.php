<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class InventoryMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'item_id',
        'type',
        'quantity_change',
        'unit_price',
        'total_value',
        'reason',
        'notes',
        'reference_type',
        'reference_id',
        'quantity_before',
        'quantity_after',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'total_value' => 'decimal:2',
        'quantity_change' => 'integer',
        'quantity_before' => 'integer',
        'quantity_after' => 'integer',
    ];

    /**
     * العلاقة مع المستخدم
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * العلاقة مع العنصر
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * العلاقة المرجعية (فاتورة شراء، فاتورة بيع، إلخ)
     */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * تسجيل حركة مخزون جديدة
     */
    public static function recordMovement(
        int $userId,
        int $itemId,
        string $movementType,
        int $quantityChange,
        ?float $unitPrice = null,
        ?string $reason = null,
        ?string $notes = null,
        ?Model $reference = null
    ): self {
        $item = Item::findOrFail($itemId);
        $quantityBefore = $item->quantity;
        $quantityAfter = $quantityBefore + $quantityChange;
        
        $totalValue = $unitPrice ? abs($quantityChange) * $unitPrice : null;

        return self::create([
            'user_id' => $userId,
            'item_id' => $itemId,
            'type' => $movementType,
            'quantity_change' => $quantityChange,
            'unit_price' => $unitPrice,
            'total_value' => $totalValue,
            'reason' => $reason,
            'notes' => $notes,
            'reference_type' => $reference ? get_class($reference) : null,
            'reference_id' => $reference?->id,
            'quantity_before' => $quantityBefore,
            'quantity_after' => $quantityAfter,
        ]);
    }

    /**
     * الحصول على حركات المخزون لمستخدم معين
     */
    public static function getMovementsForUser(int $userId, ?string $movementType = null)
    {
        $query = self::where('user_id', $userId)
            ->with(['item', 'reference'])
            ->orderBy('created_at', 'desc');

        if ($movementType) {
            $query->where('type', $movementType);
        }

        return $query;
    }

    /**
     * الحصول على حركات المخزون لعنصر معين
     */
    public static function getMovementsForItem(int $itemId, int $userId)
    {
        return self::where('item_id', $itemId)
            ->where('user_id', $userId)
            ->with(['reference'])
            ->orderBy('created_at', 'desc');
    }

    /**
     * حساب إجمالي الحركات حسب النوع
     */
    public static function getTotalByType(int $userId, string $movementType): array
    {
        $movements = self::where('user_id', $userId)
            ->where('type', $movementType)
            ->selectRaw('SUM(ABS(quantity_change)) as total_quantity, SUM(total_value) as total_value')
            ->first();

        return [
            'total_quantity' => $movements->total_quantity ?? 0,
            'total_value' => $movements->total_value ?? 0,
        ];
    }
}