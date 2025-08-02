<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'message',
        'type',
        'read_at',
        'data',
    ];

    protected $casts = [
        'read_at' => 'datetime',
        'data' => 'array',
    ];

    /**
     * العلاقة مع المستخدم
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * تحديد ما إذا كانت الإشعار مقروءة
     */
    public function isRead(): bool
    {
        return !is_null($this->read_at);
    }

    /**
     * تحديد الإشعار كمقروءة
     */
    public function markAsRead(): void
    {
        $this->update(['read_at' => now()]);
    }
}
