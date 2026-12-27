<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $guarded = ['id'];

    public const STATUSES = ['pending' => 'Pending payment', 'processing' => 'Processing', 'shipped' => 'Shipped',
        'completed' => 'Completed', 'cancelled' => 'Cancelled', 'refunded' => 'Refunded', 'on-hold' => 'On hold'];

    public const PAYMENT_METHODS = ['cod' => 'Cash on Delivery', 'bank' => 'Direct Bank Transfer', 'card' => 'Card Payment',
        'koko' => 'Koko: Buy Now Pay Later', 'mintpay' => 'Mintpay: Buy Now Pay Later'];

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getCustomerNameAttribute(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function getPaymentLabelAttribute(): string
    {
        return self::PAYMENT_METHODS[$this->payment_method] ?? $this->payment_method;
    }

    /**
     * Find the order behind a "{number}-{attempt}" payment reference, including earlier attempts.
     */
    public static function forPaymentReference(string $reference, string $method): Builder
    {
        return static::query()->where('number', Str::beforeLast($reference, '-'))->where('payment_method', $method);
    }

    /**
     * Record a successful online payment.
     */
    public function markAsPaid(?string $transactionId): void
    {
        if ($this->payment_status === 'paid') {
            return;
        }

        $this->update([
            'payment_status' => 'paid',
            'status' => $this->status === 'pending' ? 'processing' : $this->status,
            'transaction_id' => $transactionId ?: $this->transaction_id,
        ]);
    }
}
