<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    protected $fillable = [
        'name',
        'company',
        'wholesale_price',
        'profit_margin',
        'selling_price',
        'barcode',
        'expiry_date',
        'quantity',
        'user_id'
    ];

    protected $casts = [
        'wholesale_price' => 'decimal:2',
        'profit_margin' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'expiry_date' => 'date',
    ];

    /**
     * Get the purchase invoices that include this item.
     */
    public function purchaseInvoices()
    {
        return $this->belongsToMany(PurchaseInvoice::class, 'purchase_invoice_items')
                    ->withPivot('quantity')
                    ->withTimestamps();
    }

    /**
     * Get the sale invoices that include this item.
     */
    public function saleInvoices()
    {
        return $this->belongsToMany(SaleInvoice::class, 'sale_invoice_items')
                    ->withPivot('quantity', 'selling_price')
                    ->withTimestamps();
    }

    /**
     * Get the inventory movements for this item.
     */
    public function inventoryMovements()
    {
        return $this->hasMany(InventoryMovement::class);
    }

    /**
     * تحديث كمية العنصر مع تسجيل الحركة
     */
    public function updateQuantityWithMovement(
        int $quantityChange,
        string $movementType,
        ?float $unitPrice = null,
        ?string $reason = null,
        ?string $notes = null,
        ?Model $reference = null
    ): void {
        // تسجيل الحركة قبل تحديث الكمية
        InventoryMovement::recordMovement(
            $this->user_id,
            $this->id,
            $movementType,
            $quantityChange,
            $unitPrice,
            $reason,
            $notes,
            $reference
        );

        // تحديث الكمية
        $this->quantity += $quantityChange;
        $this->save();
    }
}
