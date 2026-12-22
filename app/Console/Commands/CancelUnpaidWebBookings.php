<?php

namespace App\Console\Commands;

use App\Models\Parcel;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;

class CancelUnpaidWebBookings extends Command
{
    protected $signature = 'parcels:cancel-unpaid';

    protected $description = 'Cancel unpaid customer web bookings older than 24 hours';

    /** Laravel 11 auto-registers commands with a schedule() method. */
    public function schedule(): \Illuminate\Console\Scheduling\Event
    {
        return $this->hourly();
    }

    public function handle(): int
    {
        $cutoff = now()->subHours(24);
        $count = 0;

        Parcel::query()
            ->where('current_status', Parcel::STATUS_CREATED)
            ->where('payment_status', 'pending')
            ->where('booking_source', 'web')
            ->where('created_at', '<', $cutoff)
            ->chunkById(100, function ($parcels) use (&$count) {
                foreach ($parcels as $parcel) {
                    DB::transaction(function () use ($parcel) {
                        $parcel->updateParcelStatus(
                            'cancelled',
                            $parcel->sender_pick_up_drop_off_point_id,
                            null,
                            'system',
                            'Auto-cancelled: unpaid for more than 24 hours'
                        );
                        $parcel->addTracking(
                            'cancelled',
                            null,
                            'system',
                            'Auto-cancelled: unpaid for more than 24 hours'
                        );
                    });
                    $count++;
                }
            });

        Log::info('Auto-cancelled unpaid web bookings', ['count' => $count]);
        $this->info("Cancelled {$count} unpaid web booking(s).");

        return self::SUCCESS;
    }
}
