<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\Auditable;

class Menus extends Model
{
    /** @use HasFactory<\Database\Factories\MenusFactory> */
    use HasFactory;

    use Auditable;

    protected $guarded = [];

    protected $attributes = [
        'isActive' => true,
    ];

    protected $casts = [
        'isActive' => 'boolean',
    ];

    protected function getAuditTransactionType(): string
    {
        return 'Menu Management';
    }

    protected function getAuditDescription(string $action): string
    {
        return "Menu '{$this->name}' was {$action}";
    }

    protected function getAuditDetails(): array
    {
        return [
            'menu_name' => $this->name,
            'description' => $this->description,
            'active status' => $this->isActive ? 'Active' : 'Inactive'
        ];
    }
    protected function getAuditableAttributes(): array
    {
        return [
            'menu_name' => $this->name,
            'description' => $this->description,
            'active status' => $this->isActive ? 'Active' : 'Inactive'
        ];
    }

    public function menusbyUser(){
        return $this->belongsTo(User::class);
    }

    public function user(){
        return $this->belongsTo(User::class);
    }
    
    public function sellingProducts()
    {
        return $this->hasMany(SellingProduct::class, 'menus_id');
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($menu) {
            if (empty($menu->slug)) {
                $menu->slug = 'menu-' . uniqid();
            }
        });
    }

}
