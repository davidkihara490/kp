<?php

namespace App\Http\Controllers\api\v1\ParcelBooking;

use App\Http\Controllers\Controller;
use App\Http\Resources\ParcelApi\DriverResource;
use App\Http\Resources\ParcelApi\TransportPartnerResource;
use App\Services\ParcelApi\BookingOptions;
use Illuminate\Http\Request;

class TransportPartnerController extends Controller
{
    public function index(Request $request, BookingOptions $options)
    {
        return TransportPartnerResource::collection($options->quotes($request->validate(BookingOptions::quoteRules())));
    }

    /**
     * Active drivers belonging to the signed-in transport partner.
     *
     * The partner is resolved from the bearer token, never from the request,
     * so a caller cannot list another partner's drivers.
     */
    public function drivers(Request $request)
    {
        $user = $request->user();
        abort_unless($user?->user_type === 'transport', 403, 'Transport partner access required.');

        $partner = $user->partner;
        abort_unless($partner && $partner->verification_status === 'verified', 403, 'Verified partner access required.');

        $drivers = BookingOptions::active($partner->drivers())
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        return DriverResource::collection($drivers);
    }
}
