<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SaleInvoice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'buyer_name',
        'total_price',
        'invoice_date',
        'user_id',
        'warehouse_owner_name',
    ];

    protected $casts = [
        'total_price' => 'decimal:2',
        'invoice_date' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'sale_invoice_items')
                    ->withPivot('quantity', 'selling_price')
                    ->withTimestamps();
    }
}
