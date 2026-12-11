<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'trial_ends_at' => 'datetime',
        'subscription_ends_at' => 'datetime',
        'settings' => 'array',
    ];

    public function businessType(): BelongsTo
    {
        return $this->belongsTo(BusinessType::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Product::class)->where('type', 'service');
    }

    public function discounts(): HasMany
    {
        return $this->hasMany(Discount::class);
    }

    public function outlets(): HasMany
    {
        return $this->hasMany(Outlet::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function orderPayments(): HasMany
    {
        return $this->hasMany(OrderPayment::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function ingredients(): HasMany
    {
        return $this->hasMany(Ingredient::class);
    }

    public function productRecipes(): HasMany
    {
        return $this->hasMany(ProductRecipe::class);
    }

    public function suppliers(): HasMany
    {
        return $this->hasMany(Supplier::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function modifiers(): HasMany
    {
        return $this->hasMany(ProductModifier::class);
    }

    public function tenantSettings(): HasMany
    {
        return $this->hasMany(TenantSetting::class);
    }

    public function hasFeature(string $feature): bool
    {
        if (isset($this->settings[$feature])) {
            return (bool) $this->settings[$feature];
        }

        return (bool) ($this->businessType?->default_settings[$feature] ?? false);
    }

    public function isSalon(): bool
    {
        return in_array($this->businessType?->slug, ['salon', 'barbershop'])
            || in_array($this->attributes['business_type'] ?? null, ['salon', 'barbershop'])
            || $this->hasFeature('has_services')
            || in_array($this->settings['business_type'] ?? null, ['salon', 'barbershop']);
    }

    public function isBarbershop(): bool
    {
        return $this->businessType?->slug === 'barbershop'
            || ($this->attributes['business_type'] ?? null) === 'barbershop'
            || (isset($this->settings['business_type']) && $this->settings['business_type'] === 'barbershop');
    }

    /**
     * Apakah AI Asisten diaktifkan super admin untuk tenant ini.
     */
    public function aiAssistantEnabled(): bool
    {
        return (bool) (($this->settings ?? [])['ai_assistant_enabled'] ?? false);
    }

    /**
     * Tanggal mulai setiap pembukuan bulanan (1-28). Default 1 = awal bulan kalender.
     */
    public function financePeriodStartDay(): int
    {
        $day = (int) (($this->settings ?? [])['finance_period_start_day'] ?? 1);

        return $day >= 1 && $day <= 28 ? $day : 1;
    }

    /**
     * Awal pembukuan yang sedang berjalan pada tanggal $now.
     */
    public function financeCycleStart(Carbon $now): Carbon
    {
        $start = $now->copy()->startOfMonth()->addDays($this->financePeriodStartDay() - 1)->startOfDay();

        return $start->gt($now) ? $start->subMonthNoOverflow() : $start;
    }

    /**
     * Awal pembukuan untuk bulan kalender $month (misal periode "November" dengan tanggal 11 = 11 Nov - 10 Des).
     */
    public function financeCycleStartForMonth(Carbon $month): Carbon
    {
        return $month->copy()->startOfMonth()->addDays($this->financePeriodStartDay() - 1)->startOfDay();
    }

    /**
     * Akhir pembukuan yang dimulai pada $cycleStart.
     */
    public function financeCycleEnd(Carbon $cycleStart): Carbon
    {
        return $cycleStart->copy()->addMonthNoOverflow()->subDay()->endOfDay();
    }
}
