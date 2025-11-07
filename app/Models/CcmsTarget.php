<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\Auditable;

class CcmsTarget extends Model
{
    use Auditable;

    protected $guarded = [];

    protected $casts = [
        'target' => 'decimal:2',
        'actual_income' => 'decimal:2',
        'isAchieved' => 'boolean',
    ];
    
    protected function getAuditTransactionType(): string
    {
        return 'CCMS Target Setting';
    }
    protected function getAuditDescription(string $action): string
    {
        return "Monthly Target for '{$this->month}' was {$action}";
    }
    protected function getAuditDetails(): array
    {
        return [
            'target_revenue' => $this->target,
            'actual_revenue' => $this->actual_income ?? 'Not yet recorded',
            'month' => $this->month,
            'achievement_status' => $this->isAchieved ? 'Achieved' : 'Pending'
        ];
    }
    protected function getAuditableAttributes(): array
    {
        return [
            'target_revenue' => $this->target,
            'actual_revenue' => $this->actual_income ?? 'Not yet recorded',
            'month' => $this->month,
            'achievement_status' => $this->isAchieved ? 'Achieved' : 'Pending'
        ];
    }

    public function user(){
        return $this->belongsTo(User::class);
    }
}
