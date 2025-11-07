<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\Auditable;

class ProductInformation extends Model
{
    /** @use HasFactory<\Database\Factories\ProductInformationFactory> */
    use HasFactory;

    use Auditable;

    protected $table = 'product_information'; 
    protected $fillable = ['transaction_code',
        'user_id', 'name', 'price', 'qty',
        'critical_stacks', 'measurement', 'category',
        'isActive', 'image_path'
    ];
    
    protected $casts = [
        'price' => 'decimal:2',
        'isActive' => 'boolean',
        'qty' => 'integer',
        'critical_stacks' => 'integer',
    ];

    /**
     * Customize the transaction type for audit
     */
    protected function getAuditTransactionType(): string
    {
        return 'Product Information';
    }

    /**
     * Customize the description for audit
     */
    protected function getAuditDescription(string $action): string
    {
        return "Product '{$this->name}' was {$action}";
    }

    /**
     * Customize what details to store in audit
     */
    protected function getAuditDetails(): array
    {
        return [
            'product_name' => $this->name,
            'quantity' => $this->qty,
            'price' => $this->price,
            'category' => $this->category,
            'measurement' => $this->measurement,
            'critical_stock' => $this->critical_stacks,
            'active status' => $this->isActive ? 'Active' : 'Inactive'
        ];
    }

    /**
     * Specify which attributes should be audited
     * This determines what goes into old_values and new_values
     */
    protected function getAuditableAttributes(): array
    {
        return [
            'product_name' => $this->name,
            'quantity' => $this->qty,
            'price' => $this->price,
            'category' => $this->category,
            'measurement' => $this->measurement,
            'critical_stock' => $this->critical_stacks,
            'active status' => $this->isActive ? 'Active' : 'Inactive'
        ];
    }

    public function user(){
        return $this->belongsTo(User::class);
    }

    public function inventories(): HasMany
    {
        return $this->hasMany(Inventory::class);
    }

    public function addstacks(): HasMany
    {
        return $this->hasMany(Addstack::class);
    }
}
