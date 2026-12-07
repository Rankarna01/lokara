<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    /**
     * Urutan tier membership dari yang terendah ke tertinggi.
     *
     * @var list<string>
     */
    public const MEMBERSHIP_TIERS = ['bronze', 'silver', 'gold', 'platinum'];

    protected $guarded = [];

    protected $casts = [
        'birth_date' => 'date',
        'points' => 'integer',
        'total_spent' => 'decimal:2',
        'visit_count' => 'integer',
        'last_visit_at' => 'datetime',
    ];

    /**
     * Tier otomatis berdasarkan poin: Platinum >= 1000, Gold >= 500, Silver >= 200, selain itu Bronze.
     */
    public static function membershipTierForPoints(int $points): string
    {
        return match (true) {
            $points >= 1000 => 'platinum',
            $points >= 500 => 'gold',
            $points >= 200 => 'silver',
            default => 'bronze',
        };
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
