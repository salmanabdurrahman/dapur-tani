<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $table = 'users';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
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
            'role' => UserRole::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function ($user) {
            $user->remember_token = Str::random(32);
        });
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'supplier') {
            return $this->role->value === 'supplier';
        }

        if ($panel->getId() === 'admin') {
            return $this->role->value === 'superadmin';
        }

        return false;
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->profile->profile_photo_path
            ? asset('storage/' . $this->profile->profile_photo_path)
            : null;
    }

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function recurringOrders(): HasMany
    {
        return $this->hasMany(RecurringOrder::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'supplier_id');
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function hasInWishlist(Product $product): bool
    {
        return $this->wishlists()->where('product_id', $product->id)->exists();
    }

    public function buyerContracts(): HasMany
    {
        return $this->hasMany(FarmingContract::class, 'buyer_id');
    }

    public function supplierContracts(): HasMany
    {
        return $this->hasMany(FarmingContract::class, 'supplier_id');
    }

    public function buyerCreditLimits(): HasMany
    {
        return $this->hasMany(CreditLimit::class, 'buyer_id');
    }

    public function supplierCreditLimits(): HasMany
    {
        return $this->hasMany(CreditLimit::class, 'supplier_id');
    }

    public function getCreditLimitForSupplier(int $supplierId): ?CreditLimit
    {
        return $this->buyerCreditLimits()
            ->where('supplier_id', $supplierId)
            ->where('status', \App\Enums\CreditStatus::APPROVED)
            ->first();
    }
}
