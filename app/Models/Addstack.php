<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\Auditable;

class Addstack extends Model
{
    use HasFactory;

    use Auditable;

    protected $guarded = [];

    protected $casts = [
        'qty' => 'integer',
    ];

        protected function getAuditTransactionType(): string
    {
        return 'Stock Addition';
    }

    protected function getAuditDescription(string $action): string
    {
        return "Stock added for '{$this->name}'";
    }

    protected function getAuditDetails(): array
    {
        return [
            'item_name' => $this->name,
            'quantity_added' => $this->qty,
            'product_reference' => $this->productInformation->name ?? 'N/A'
        ];
    }

    public function useraddstacklogs()
    {
        return $this->belongsTo(User::class, 'user_id')->withDefault([
            'name' => 'Unknown User',
        ]);
    }

    public function productInformation(): BelongsTo
    {
        return $this->belongsTo(ProductInformation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

}
