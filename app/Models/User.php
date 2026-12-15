<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Validation\ValidationException;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $primaryKey = 'user_id';

    protected $fillable = [
        'name',
        'role_id',
        'email',
        'google_id',
        'phone',
        'username',
        'password',
        'status',
        'telegram_chat_id',
        'telegram_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** A non-null store key marks this user as the protected owner account. */
    public function getIsMasterAccountAttribute(): bool
    {
        return is_string($this->master_store_key) && $this->master_store_key !== '';
    }

    protected static function booted(): void
    {
        static::updating(function (User $user): void {
            // Once claimed, the Master Account cannot be demoted, deactivated,
            // transferred, or have its password changed by another signed-in user.
            if ($user->getOriginal('master_store_key') === 'default') {
                if ($user->isDirty('status') && $user->status !== 'active') {
                    throw ValidationException::withMessages([
                        'status' => 'The Master Account cannot be deactivated.',
                    ]);
                }

                if ($user->isDirty('role_id')) {
                    throw ValidationException::withMessages([
                        'role_id' => 'The Master Account must remain an Administrator.',
                    ]);
                }

                if ($user->isDirty('master_store_key') && $user->master_store_key !== 'default') {
                    throw ValidationException::withMessages([
                        'master_store_key' => 'The Master Account designation cannot be removed here.',
                    ]);
                }

                if ($user->isDirty('password')
                    && ! app()->runningInConsole()
                    && (int) auth()->id() !== (int) $user->user_id) {
                    throw ValidationException::withMessages([
                        'password' => 'Only the Master Account owner can change this password.',
                    ]);
                }
            }
        });

        static::deleting(function (User $user): void {
            if ($user->is_master_account) {
                throw ValidationException::withMessages([
                    'account' => 'The Master Account is protected and cannot be deleted.',
                ]);
            }
        });
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id', 'role_id');
    }

    public function customer(): HasOne
    {
        return $this->hasOne(Costumer::class, 'user_id', 'user_id');
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'telegram_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
