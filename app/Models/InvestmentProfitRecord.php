<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class InvestmentProfitRecord extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'investor_id',
        'investment_id',
        'profit_release_month',
        'profit_amount',
        'release_status',
        'released_total_amount',
        'last_released_at',
        'last_released_by',
        'has_profit_amount',
        'renewal_count'
    ];

    protected $casts = [
        'profit_release_month'  => 'date',
        'last_released_at'  => 'date',
        'profit_amount'  => 'decimal:2',
        'released_total_amount'  => 'decimal:2',
    ];

    public function investor()
    {
        return $this->belongsTo(Investor::class);
    }

    public function investment()
    {
        return $this->belongsTo(Investment::class);
    }

    public function investorPayouts()
    {
        return $this->hasone(InvestorPayout::class, 'investment_profit_record_id');
    }

    // -----------------------
    // Scopes
    // -----------------------

    public function scopePending($query)
    {
        return $query->where('release_status', 'pending');
    }

    public function scopeReleased($query)
    {
        return $query->where('release_status', 'released');
    }

    public function scopePartiallyReleased($query)
    {
        return $query->where('release_status', 'partially_released');
    }

    public function scopeOnHold($query)
    {
        return $query->where('release_status', 'hold');
    }

    public function scopeForInvestor($query, int $investorId)
    {
        return $query->where('investor_id', $investorId);
    }

    public function scopeForInvestment($query, int $investmentId)
    {
        return $query->where('investment_id', $investmentId);
    }

    public function scopeHasProfit($query, int $investmentId)
    {
        return $query->where('has_profit_amount', $investmentId);
    }

    public function scopeEditable(Builder $query): Builder
    {
        return $query
            ->whereDate(
                'profit_release_month',
                '>=',
                today()->toDateString()
            )
            ->where(function (Builder $query) {
                $query
                    ->whereNull('released_total_amount')
                    ->orWhere('released_total_amount', 0);
            });
    }

    // -----------------------
    // Helpers
    // -----------------------

    public function markReleased(): void
    {
        $this->update([
            'release_status' => 'released',
            'released_at'    => now(),
        ]);
    }

    public function isReleased(): bool
    {
        return $this->release_status === 'released';
    }

    public function getProfitReleaseMonthAttribute($value)
    {
        return Carbon::parse($value)->format('d-m-Y');
    }
    public function scopeUnreleased(Builder $query): Builder
    {
        return $query
            ->where('release_status', 'pending')
            ->where(function (Builder $q) {
                $q->whereNull('released_total_amount')
                    ->orWhere('released_total_amount', 0);
            })
            // lock only if the payout is processed or has any payment made
            ->whereDoesntHave('investorPayouts', function (Builder $payout) {
                $payout->where(function (Builder $p) {
                    $p->where('is_processed', 1)
                        ->orWhereHas('latestPaymentDistribution');
                });
            });
    }

    public function scopeForRenewal(Builder $query, int $renewalCount): Builder
    {
        return $renewalCount === 0
            ? $query->where(fn($q) => $q->whereNull('renewal_count')->orWhere('renewal_count', 0))
            : $query->where('renewal_count', $renewalCount);
    }
}
