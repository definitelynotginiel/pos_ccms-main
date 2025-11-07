<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\Auditable;

class SellingProduct extends Model
{
    /** @use HasFactory<\Database\Factories\SellingProductFactory> */
    use HasFactory;

    use Auditable;

    protected $guarded = [];

    protected $casts = [
        'price' => 'decimal:2',
        'isActive' => 'boolean',
    ];
    
    protected function getAuditTransactionType(): string
    {
        return 'Selling Product';
    }
    protected function getAuditDescription(string $action): string
    {
        return "Selling Product '{$this->name}' was {$action}";
    }
    protected function getAuditDetails(): array
    {
        return [
            'product_name' => $this->name,
            'description' => $this->description,
            'price' => $this->price,
            'size' => $this->sizes,
            'menu_category' => $this->menu->name ?? 'N/A',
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
            'description' => $this->description,
            'price' => $this->price,
            'size' => $this->sizes,
            'menu_category' => $this->menu->name ?? 'N/A',
            'active status' => $this->isActive ? 'Active' : 'Inactive'
        ];
    }

    public function user(){
        return $this->belongsTo(User::class);
    }

    public function menu()
    {
        return $this->belongsTo(Menus::class, 'menus_id');
    }

    // Add this method for backward compatibility
    public function menus()
    {
        return $this->belongsTo(Menus::class, 'menus_id');
    }
}
