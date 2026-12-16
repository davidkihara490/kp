<?php
namespace App\Services;

use App\Models\ParcelPayout;
use Illuminate\Database\Eloquent\Builder;

class EarningService
{
    public function query(int $partnerId, array $filters): Builder
    {
        $q = ParcelPayout::query()->where('partner_id', $partnerId);
        $period = $filters['period'] ?? 'all';
        $start = $filters['start_date'] ?? match ($period) {
            'today' => now()->toDateString(),
            'this_week' => now()->startOfWeek()->toDateString(),
            'this_month' => now()->startOfMonth()->toDateString(),
            'this_year' => now()->startOfYear()->toDateString(),
            default => null,
        };
        $end = $filters['end_date'] ?? ($period !== 'all' ? now()->toDateString() : null);
        if ($start) $q->whereDate('created_at', '>=', $start);
        if ($end) $q->whereDate('created_at', '<=', $end);
        if (isset($filters['point_id'])) {
            $q->where(function ($q) use ($filters) {
                $q->where('origin_id', $filters['point_id'])->orWhere('destination_id', $filters['point_id']);
            });
        }
        if (isset($filters['town_id'])) {
            $q->where(function ($q) use ($filters) {
                $q->whereHas('origin', fn ($p) => $p->where('town_id', $filters['town_id']))
                    ->orWhereHas('parcelDestination', fn ($p) => $p->where('town_id', $filters['town_id']));
            });
        }
        return $q;
    }

    public function summary(Builder $q): array
    {
        // Both spellings are used across the app (admin writes 'cancelled',
        // legacy APIs use 'canceled'); and payouts marked 'paid'/'completed'
        // are confirmed too — otherwise paid-out earnings vanish from totals.
        $cancelledStatuses = ['canceled', 'cancelled'];
        $confirmedStatuses = ['approved', 'complete', 'completed', 'paid'];
        $active = (clone $q)->whereNotIn('status', $cancelledStatuses);
        $confirmed = (clone $active)->whereIn('status', $confirmedStatuses);
        $sum = fn (Builder $b) => round((float) $b->sum('amount'), 2);
        $count = fn (Builder $b) => (clone $b)->distinct()->count('parcel_id');
        $statuses = [];
        foreach (['delivered', 'in_transit', 'failed', 'created', 'booked', 'accepted', 'assigned', 'warehouse', 'arrived_at_destination', 'picked', 'returned'] as $status) {
            $statuses[$status] = $count((clone $q)->whereHas('parcel', fn ($p) => $p->where('current_status', $status)));
        }
        return [
            'parcels' => ['total' => $count($q), 'by_status' => $statuses],
            'earnings' => [
                'total_allocated' => $sum($active),
                'total_earnings' => $sum($confirmed),
                'pending_earnings' => $sum((clone $active)->where('status', 'pending')),
                'amount_paid' => $sum((clone $active)->whereNotNull('paid_out_on')),
                'available_balance' => $sum((clone $confirmed)->whereNull('paid_out_on')),
                'cancelled_earnings' => $sum((clone $q)->whereIn('status', $cancelledStatuses)),
            ],
        ];
    }
}
