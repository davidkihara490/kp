# Karibu Parcels — M-Pesa Payment API

## Overview

The frontend initiates an M-Pesa STK Push and then checks the payment status until a final result is received. An accepted STK Push is not confirmation of payment.

| Method | Endpoint | Purpose |
|---|---|---|
| POST | `/mpesa/stk-push` | Initiate payment |
| POST | `/check-payment-status` | Check payment for a parcel |

All paths are relative to the configured API base URL (`{{karibu_parcels_url}}`). Include any API/version prefix configured by the backend.

```http
Accept: application/json
Content-Type: application/json
Authorization: Bearer {{token}}
```

Include the bearer token if the routes are protected; the supplied controller does not establish route middleware.

## 1. Initiate STK Push

**POST** `{{karibu_parcels_url}}/mpesa/stk-push`

### Request body

```json
{
  "phone_number": "254712345678",
  "amount": 500,
  "account_reference": "PARCEL PAYMENT",
  "transaction_desc": "PARCEL PAYMENT",
  "user_id": 15,
  "user_type": "App\\Models\\Customer"
}
```

| Field | Example type | Description |
|---|---|---|
| `phone_number` | string | M-Pesa payer's phone number; recommended format `2547XXXXXXXX` |
| `amount` | number | Amount to pay in KES |
| `account_reference` | string | Always send `PARCEL PAYMENT` |
| `transaction_desc` | string | Always send `PARCEL PAYMENT` |
| `user_id` | integer | ID of the user initiating payment |
| `user_type` | string | User model type; example assumes a customer model class name |

The `user_type` example uses PHP's fully qualified class name in JSON format. Confirm accepted user types and validation rules with the backend developer.

### Expected initiation response (illustrative)

```json
{
  "success": true,
  "message": "STK Push sent! Please check your phone and enter your M-Pesa PIN to complete payment.",
  "checkout_request_id": "ws_CO_041220261359001234567890",
  "transaction_id": "TRX20261204ABC123",
  "payment_status": "pending",
  "receipt_number": null
}
```

Save `checkout_request_id` and retain the parcel's public `parcel_id` from the booking flow. Display a message asking the payer to complete payment on their phone. Never collect the M-Pesa PIN in the application.

### Example initiation failure (illustrative)

```json
{
  "success": false,
  "message": "Payment initiation failed. Please try again.",
  "payment_status": "failed"
}
```

**Contract limitation:** The supplied `PaymentController::processPayment` returns the example response structure above, with HTTP 200 on initiation success, 400 on initiation failure, 422 on validation failure and 500 on exceptions. However, that method accepts `parcel_id`, `phone`, `amount` and `payment_method`, not the six-field STK Push payload specified here. The actual `/mpesa/stk-push` handler was not supplied. Its exact response fields, HTTP codes and validation rules must be confirmed before frontend integration. Do not assume the illustrative response is guaranteed.

## 2. Check payment status

**POST** `{{karibu_parcels_url}}/check-payment-status`

Handler: `PaymentController::checkPaymentStatus`

### Request body

```json
{
  "parcel_id": "KP20261204ABC123",
  "checkout_request_id": "ws_CO_041220261359001234567890"
}
```

| Field | Validation | Description |
|---|---|---|
| `parcel_id` | required, exists:parcels,parcel_id | Public parcel reference, not the numeric database ID |
| `checkout_request_id` | required, string | Checkout request ID returned by STK initiation |

### Responses

All result-code branches below return HTTP 200, including failed and cancelled payments. Messages are examples of the controller's fallback text; the M-Pesa service may supply different messages.

#### Paid — result code 0

```json
{
  "success": true,
  "result_code": 0,
  "message": "Payment completed successfully!",
  "payment_status": "paid",
  "receipt_number": "UL41ABC123"
}
```

The receipt number can be null. The controller attempts to update the latest payment, marks the parcel paid, sets `paid_at` and adds payment tracking.

#### Pending — no result code

```json
{
  "success": false,
  "message": "Payment still pending",
  "payment_status": "pending"
}
```

#### Cancelled — result code 1032

```json
{
  "success": false,
  "result_code": 1032,
  "message": "Transaction cancelled. You did not enter your M-PESA PIN.",
  "payment_status": "cancelled"
}
```

#### Timeout — result code 1037

```json
{
  "success": false,
  "result_code": 1037,
  "message": "Payment timeout. You took too long to enter your PIN. Please try again.",
  "payment_status": "timeout"
}
```

#### Insufficient funds — result code 1

```json
{
  "success": false,
  "result_code": 1,
  "message": "Insufficient funds in your M-Pesa account. Please ensure you have enough balance and try again.",
  "payment_status": "failed"
}
```

#### Wrong PIN — result code 1019

```json
{
  "success": false,
  "result_code": 1019,
  "message": "Wrong PIN entered. Please check your M-PESA PIN and try again.",
  "payment_status": "failed"
}
```

#### Other failures — codes 1036, 2001, 1031, 1026

```json
{
  "success": false,
  "result_code": 1036,
  "message": "Payment failed. Please try again or use a different payment method.",
  "payment_status": "failed"
}
```

#### Unrecognized result code

```json
{
  "success": false,
  "result_code": 9999,
  "message": "Payment status unknown. Please check transaction history or contact support.",
  "payment_status": "pending"
}
```

The code 9999 is illustrative. Unknown result codes are mapped to `pending` by this controller.

#### Validation error — HTTP 422

```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "parcel_id": ["The parcel id field is required."],
    "checkout_request_id": ["The checkout request id field is required."]
  }
}
```

#### Server error — HTTP 500

```json
{
  "success": false,
  "message": "An error occurred while checking payment status.",
  "payment_status": "unknown"
}
```

## 3. Frontend status handling

| `payment_status` | Action |
|---|---|
| `pending` | Continue checking; `success: false` does not mean payment failed |
| `paid` | Stop checking and display payment confirmation and receipt, if available |
| `cancelled` | Stop checking and offer a retry after reconciliation |
| `timeout` | Stop checking and verify the original transaction before retrying |
| `failed` | Stop checking, show the returned message and offer a retry after reconciliation |
| `unknown` | Treat as unconfirmed; allow status recheck, not automatic new payment |

## 4. Recommended frontend flow

1. Obtain the parcel reference from the booking flow and display the payable amount.
2. Collect the payer's phone number and disable the Pay button during initiation.
3. Submit the STK Push request and retain its checkout request ID.
4. Display an awaiting-payment screen and instruct the payer to enter their PIN on their phone.
5. Check status using the original parcel reference and checkout request ID. As a suggested UI policy (not a backend requirement), poll every 5 seconds for up to 2 minutes, with only one request in flight at a time.
6. Stop polling on a final result. If the polling window expires or a network error occurs, display an unconfirmed state and offer a manual status check. Do not mark the payment failed solely because polling expired.
7. Preserve the checkout request ID across screen navigation or app restart where practical. Avoid initiating another charge until the previous attempt has been reconciled.

## 5. Backend integration checks before release

- Confirm the actual STK Push response contract and allowed `user_type` values.
- The initiation payload has no parcel ID, while the status endpoint requires one. Confirm how the backend associates the initiated transaction with the correct parcel.
- The supplied status handler queries M-Pesa using the checkout ID but does not visibly verify that it belongs to the supplied parcel or that the paid amount matches the expected amount. The backend must enforce transaction ownership, parcel association, amount verification and authorization before marking a parcel paid.
- The handler updates the latest payment rather than explicitly matching the checkout ID and adds tracking on each successful check. Make status updates idempotent and target the correct payment record before enabling repeated polling in production.
- Confirm payment model field names and callback reconciliation with the backend. A successful status response should represent a verified and persisted payment.

All sample IDs, phone numbers, amounts and receipt numbers are illustrative. The status response contract is based on the supplied controller; initiation examples are provisional pending the actual STK Push handler.
