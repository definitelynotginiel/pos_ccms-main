<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\Auditable;

class CcmsUser extends Model
{
    /** @use HasFactory<\Database\Factories\CcmsUserFactory> */
    use HasFactory;

    use Auditable;

    protected $guarded = [];

    protected $casts = [
        'isActive' => 'boolean',
    ];
    protected $attributes = [
        'isActive' => true,
    ];

    protected function getAuditTransactionType(): string
    {
        return 'CCMS User Management';
    }
    protected function getAuditDescription(string $action): string
    {
        return "CCMS User '{$this->name}' was {$action}";
    }
    protected function getAuditDetails(): array
    {
        return [
            'ccms_user_name' => $this->name,
            'active_status' => $this->isActive ? 'Active' : 'Inactive',
            'has_qr_code' => $this->qr_code_path ? 'Yes' : 'No',
        ];
    }
    protected function getAuditableAttributes(): array
    {
        return [
            'ccms_user_name' => $this->name,
            'active_status' => $this->isActive ? 'Active' : 'Inactive',
        ];
    }
    public function  ccmsUser(){
        return $this->belongsTo(User::class);
    }

        // para makita mo lahat ng evaluation niya
    public function ratings() {
        return $this->hasMany(CcmsRating::class, 'ccms_user_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function targets(): HasMany
    {
        return $this->hasMany(CcmsTarget::class, 'user_id', 'user_id');
    }

}
