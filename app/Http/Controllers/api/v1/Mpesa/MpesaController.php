<?php

namespace App\Http\Controllers\api\v1\Mpesa;

use App\Http\Controllers\Controller;
use App\Services\MpesaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class MpesaController extends Controller
{
    protected $mpesaService;

    public function __construct(MpesaService $mpesaService)
    {
        $this->mpesaService = $mpesaService;
    }

    /**
     * Initiate STK Push
     */
    public function stkPush(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone_number' => 'required|string',
            'amount' => 'required|numeric|min:1|max:70000',
            'account_reference' => 'required|string|max:20',
            'transaction_desc' => 'required|string|max:100',
            'parcel_id' => 'required|integer|exists:parcels,id',
            'user_id' => 'required|integer|exists:parcels,id',
            'user_type' => 'nullable|string',

        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $result = $this->mpesaService->stkPush(
                $request->phone_number,
                1, // $request->amount
                $request->account_reference,
                $request->transaction_desc,
                $request->parcel_id,
                $request->user_id,
                $request->user_type,
            );
            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => $result['message'],
                    'data' => [
                        'checkout_request_id' => $result['checkout_request_id'],
                        'merchant_request_id' => $result['merchant_request_id'],
                        'transaction_id' => $result['transaction_id'],
                    ]
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                    'error_code' => $result['error_code'] ?? null,
                ], 400);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to initiate payment. Please try again.',
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}
