<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Earnings\EarningSummaryResource;
use App\Http\Resources\Earnings\EarningTransactionResource;
use App\Services\EarningService;
use Illuminate\Http\Request;

class EarningController extends Controller
{
    public function __construct(private EarningService $earnings) {}

    private function partner(Request $request)
    {
        $user = $request->user();
        // Only partner accounts and their authorized handling assistants.
        $partner = match ($user?->user_type) {
            'pickup-dropoff', 'transport' => $user->partner,
            'pha' => $user->parcelHandlingAssistant?->partner,
            default => null,
        };
        abort_unless($partner, 403, 'Partner access required.');
        return $partner;
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'period' => 'nullable|in:all,today,this_week,this_month,this_year',
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
            'point_id' => 'nullable|integer|min:1',
            'town_id' => 'nullable|integer|min:1',
            'status' => 'nullable|in:pending,approved,complete,completed,paid,canceled,cancelled',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);
    }

    public function index(Request $request)
    {
        $partner = $this->partner($request);
        $data = $this->earnings->summary($this->earnings->query($partner->id, $this->filters($request)));
        return new EarningSummaryResource(['partner_id' => $partner->id, 'partner_type' => $partner->partner_type, 'currency' => 'KES'] + $data);
    }

    public function transactions(Request $request)
    {
        $partner = $this->partner($request);
        $filters = $this->filters($request);
        $q = $this->earnings->query($partner->id, $filters);
        if (isset($filters['status'])) {
            // Treat both spellings as the same logical status for the app's
            // single "Cancelled" filter chip.
            if ($filters['status'] === 'canceled' || $filters['status'] === 'cancelled') {
                $q->whereIn('status', ['canceled', 'cancelled']);
            } else {
                $q->where('status', $filters['status']);
            }
        }
        return EarningTransactionResource::collection($q->with(['parcel.senderTown', 'parcel.receiverTown'])->latest('created_at')->orderByDesc('id')->paginate($filters['per_page'] ?? 20)->withQueryString())->additional(['success' => true]);
    }

    public function show(Request $request, int $id)
    {
        $partner = $this->partner($request);
        $payout = $this->earnings->query($partner->id, [])->with(['parcel.senderTown', 'parcel.receiverTown'])->findOrFail($id);
        return (new EarningTransactionResource($payout))->additional(['success' => true]);
    }
}
