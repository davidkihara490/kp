<?php

namespace App\Http\Resources\Earnings;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EarningTransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'parcel_id' => $this->parcel?->parcel_id,
            'source_town' => $this->parcel?->senderTown?->name,
            'destination_town' => $this->parcel?->receiverTown?->name,
            'parcel_status' => $this->parcel?->current_status,
            'parcel_amount' => $this->parcel ? (float) $this->parcel->total_amount : null,
            'transaction_type' => $this->type,
            'destination' => $this->destination,
            'origin_id' => $this->origin_id,
            'destination_id' => $this->destination_id,
            'warehouse_id' => $this->warehouse_id,
            'partner_earning' => (float) $this->amount,
            'earning_status' => $this->status,
            'payout_status' => $this->status === 'canceled' ? 'canceled' : ($this->paid_out_on !== null ? 'paid' : 'unpaid'),
            'paid_out_on' => $this->paid_out_on,
            'cancelation_reason' => $this->cancelation_reason,
            'transaction_date' => $this->created_at?->toIso8601String(),
        ];
    }
}
