<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Traits\Auditable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    use Auditable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected function getAuditTransactionType(): string
    {
        return 'User Management';
    }
    protected function getAuditDescription(string $action): string
    {
        return "User '{$this->name}' was {$action}";
    }
    protected function getAuditDetails(): array
    {
        return [
            'user_name' => $this->name,
            'email' => $this->email,
            'role' => $this->role->name ?? 'Unknown Role',
        ];
    }
    protected function getAuditableAttributes(): array
    {
        return [
            'user_name' => $this->name,
            'email' => $this->email,
            'role' => $this->role->name ?? 'Unknown Role',
        ];
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }
}
