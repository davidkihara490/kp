<?php

namespace App\Mail;

use App\Models\Parcel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TransportParcelNotification extends Mailable
{
    use Queueable, SerializesModels;

    public Parcel $parcel;
    public string $type; // 'booked' or 'arrived'

    public function __construct(Parcel $parcel, string $type)
    {
        $this->parcel = $parcel;
        $this->type = $type;
    }

    public function envelope(): Envelope
    {
        $subject = $this->type === 'arrived'
            ? 'Parcel Arrived at Destination - ' . $this->parcel->parcel_id
            : 'New Parcel Assigned for Transport - ' . $this->parcel->parcel_id;

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.parcel.transport-notification',
            with: [
                'parcel' => $this->parcel,
                'type' => $this->type,
                'transportAmount' => $this->transportAmount(),
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }

    /**
     * Amount payable by PUDO Express to the transport partner for carrying
     * this parcel.
     *
     * At booking time `base_price` is stored as the selected partner's exact
     * courier rate for the item and route (see CreateBooking.php: base_price =
     * price['courier_price']). That is the authoritative transport fee.
     *
     * The stored `transport` payout row is checked first when present, but if
     * its amount is zero/missing we fall back to the item/route courier rate —
     * the legacy percentage payout calculation returns 0 for most items and
     * must not be used as the final answer.
     */
    private function transportAmount(): ?string
    {
        $amount = null;

        $payout = $this->parcel->parcelPayouts()
            ->where('type', 'transport')
            ->first();
        if ($payout && $payout->amount !== null && (float) $payout->amount > 0) {
            $amount = (float) $payout->amount;
        }

        if ($amount === null || $amount <= 0) {
            // Exact rate for the selected transport partner, item and route.
            $amount = (float) ($this->parcel->base_price ?? 0);
        }

        if ($amount <= 0) {
            try {
                $pricing = app(\App\Services\PricingCalculator::class);
                $fallback = $pricing->courierPrice(
                    (int) $this->parcel->transport_partner_id,
                    (int) $this->parcel->sender_town_id,
                    (int) $this->parcel->receiver_town_id,
                    (int) $this->parcel->item_id,
                );
                $amount = (float) $fallback;
            } catch (\Throwable $e) {
                // Leave as 0 — the email still renders with KES 0.00.
            }
        }

        return number_format($amount, 2);
    }
}
