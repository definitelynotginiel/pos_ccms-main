<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\Auditable;

class Order extends Model
{
    use Auditable;

    protected $fillable = ['user_id', 'total_amount', 'status', 'order_type'];
    
    protected $casts = [
        'total_amount' => 'decimal:2',
    ];

    protected function getAuditTransactionType(): string
    {
        // Check if it's a void order
        if (in_array($this->status, ['void', 'cancelled', 'voided'])) {
            return 'Void Order';
        }
        return 'Order Processing';
    }

    protected function getAuditDescription(string $action): string
    {
        if (in_array($this->status, ['void', 'cancelled', 'voided'])) {
            return "Order #{$this->id} was voided/cancelled";
        }
        return "Order #{$this->id} - {$this->status}";
    }

    protected function getAuditDetails(): array
    {
        $isDiscounted = $this->discount_amount > 0;

        if (in_array($this->status, ['void', 'cancelled', 'voided'])) {
            return [
                'original_order_id' => $this->id,
                'voided_amount' => $this->total_amount,
                'void_status' => ucfirst($this->status),
                'void_reason' => 'Order was cancelled/voided'
            ];
        }
        return [
            'order_id' => $this->id,
            'total_amount' => $this->total_amount,
            'discount_type' => $this->discount_type,
            'discount_value' => $this->discount_value,
            'discount_amount' => $this->discount_amount,
            'status' => ucfirst($this->status),
            'discounted' => $isDiscounted ? 'Yes' : 'No',

        ];
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function updatedBy()
    {
    return $this->belongsTo(User::class, 'updated_by');
    }

}