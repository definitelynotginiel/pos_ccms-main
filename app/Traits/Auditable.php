<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Str;

trait Auditable
{
    /**
     * Boot the auditable trait
     */
    protected static function bootAuditable()
    {
        static::created(function ($model) {
            $model->auditCreated();
        });

        static::updated(function ($model) {
            $model->auditUpdated();
        });

        static::deleted(function ($model) {
            $model->auditDeleted();
        });
    }

    /**
     * Log creation event
     */
    protected function auditCreated()
    {
        AuditLog::create([
            'transaction_code' => $this->transaction_code ?? $this->generateTransactionCode(),
            'transaction_type' => $this->getAuditTransactionType(),
            'description' => $this->getAuditDescription('created'),
            'details' => $this->getAuditDetails(),
            'old_values' => null,
            'new_values' => $this->getAuditableAttributes(),
            'user_id' => auth()->id(),
            'auditable_type' => get_class($this),
            'auditable_id' => $this->id,
            'action' => 'created',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Log update event
     */
    protected function auditUpdated()
    {
        // Only log if there are actual changes
        if (empty($this->getDirty())) {
            return;
        }

        $oldValues = [];
        $newValues = [];

        foreach ($this->getDirty() as $key => $newValue) {
            $oldValues[$key] = $this->getOriginal($key);
            $newValues[$key] = $newValue;
        }

        AuditLog::create([
            'transaction_code' => $this->transaction_code ?? $this->generateTransactionCode(),
            'transaction_type' => $this->getAuditTransactionType(),
            'description' => $this->getAuditDescription('updated'),
            'details' => $this->getAuditDetails(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'user_id' => auth()->id(),
            'auditable_type' => get_class($this),
            'auditable_id' => $this->id,
            'action' => 'updated',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Log deletion event
     */
    protected function auditDeleted()
    {
        AuditLog::create([
            'transaction_code' => $this->transaction_code ?? $this->generateTransactionCode(),
            'transaction_type' => $this->getAuditTransactionType(),
            'description' => $this->getAuditDescription('deleted'),
            'details' => $this->getAuditDetails(),
            'old_values' => $this->getAuditableAttributes(),
            'new_values' => null,
            'user_id' => auth()->id(),
            'auditable_type' => get_class($this),
            'auditable_id' => $this->id,
            'action' => 'deleted',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Generate a transaction code
     */
    protected function generateTransactionCode(): string
    {
        $prefix = strtoupper(class_basename($this));
        return $prefix . '-' . Str::random(8) . '-' . time();
    }

    /**
     * Get the transaction type for audit
     * Override this method in your model to customize
     */
    protected function getAuditTransactionType(): string
    {
        // Default implementation - override in model
        return class_basename($this);
    }

    /**
     * Get the audit description
     * Override this method in your model to customize
     */
    protected function getAuditDescription(string $action): string
    {
        $name = $this->name ?? $this->title ?? "Record #{$this->id}";
        return ucfirst($action) . " {$name}";
    }

    /**
     * Get the details to store in audit log
     * Override this method in your model to customize what gets stored
     */
    protected function getAuditDetails(): array
    {
        // Default implementation - override in model for custom details
        return $this->getAuditableAttributes();
    }

    /**
     * Get auditable attributes
     * Override this to specify which attributes to audit
     */
    protected function getAuditableAttributes(): array
    {
        // By default, audit all attributes except timestamps and system fields
        $exclude = ['created_at', 'updated_at', 'deleted_at', 'password', 'remember_token'];
        
        return collect($this->getAttributes())
            ->except($exclude)
            ->toArray();
    }

    /**
     * Get audit logs for this model
     */
    public function auditLogs()
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }
}