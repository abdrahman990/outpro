<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Supplier extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'balance',
        'contact_details',
        'last_transaction_date',
    ];

    /**
     * Get the user that owns the supplier.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    public function purchaseinvoices(){

        return $this->hasMany(PurchaseInvoice::class);
    }
    protected $casts = [
        'balance' => 'decimal:2',
        'last_transaction_date' => 'datetime'
    ];

    /**
     * Update supplier balance
     */
    public function updateBalance($amount, $type = 'add')
    {
        if ($type === 'add') {
            $this->balance += $amount;
        } elseif ($type === 'subtract') {
            $this->balance -= $amount;
        }
        
        $this->updateLastTransactionDate();
        $this->save();
        return $this;
    }

    /**
     * Update last transaction date
     */
    public function updateLastTransactionDate()
    {
        $this->last_transaction_date = now();
        return $this;
    }

    /**
     * Get balance status attribute
     */
    public function getBalanceStatusAttribute()
    {
        $totalDebt = $this->getTotalDebtAttribute();
        
        if ($this->balance > 0 && $totalDebt == 0) {
            return 'credit';
        } elseif ($totalDebt > 0) {
            return 'debt';
        } else {
            return 'balanced';
        }
    }

    /**
     * Get total debt attribute
     */
    public function getTotalDebtAttribute()
    {
        return $this->purchaseInvoices->sum(function ($invoice) {
            return $invoice->total_price - $invoice->paid_amount;
        });
    }

    /**
     * Get net balance attribute (balance - debt)
     */
    public function getNetBalanceAttribute()
    {
        return $this->balance - $this->getTotalDebtAttribute();
    }

    /**
     * Check if supplier has outstanding debt
     */
    public function hasDebt()
    {
        return $this->getTotalDebtAttribute() > 0;
    }

    /**
     * Check if supplier has credit balance
     */
    public function hasCredit()
    {
        return $this->balance > 0;
    }
}
