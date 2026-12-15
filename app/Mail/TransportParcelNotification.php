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

    /** Amount payable by PUDO Express to the transport partner. */
    private function transportAmount(): ?string
    {
        $payout = $this->parcel->parcelPayouts()
            ->where('type', 'transport')
            ->first();
        if ($payout && $payout->amount !== null) {
            return number_format((float) $payout->amount, 2);
        }
        try {
            $flow = $this->parcel->delivery_flow === 'warehouse'
                ? 'warehouse_split'
                : 'direct';
            $calc = $this->parcel->calculateParcelPayout(
                (float) ($this->parcel->base_price + $this->parcel->tax_amount),
                $flow,
            );
            return number_format((float) ($calc['transport_partner']['amount'] ?? 0), 2);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
