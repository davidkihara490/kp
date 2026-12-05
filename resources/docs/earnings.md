# Karibu Parcels — Earnings API

## Installation
Copy `app/` and `routes/earnings.php` into the Laravel project. Add `require __DIR__.'/earnings.php';` to the existing API routes file, inside the desired version prefix but outside any incompatible guard. Run `php artisan route:list --path=earnings`. No migration is needed. Verify the controller's partner resolver against your authentication model; drivers are denied until an authorized partner mapping is implemented. Verify assistant permissions before enabling access to partner-wide financial data.

## Authentication
All endpoints require `Authorization: Bearer <token>` and `Accept: application/json`. Paths below are relative to your configured API base URL. The partner is resolved server-side, never from a request partner ID.

## GET /earnings
Returns unique parcel counts and payout totals for the authenticated partner. Filters: `period` (all, today, this_week, this_month, this_year), `start_date`, `end_date` (YYYY-MM-DD), `point_id`, `town_id`. Dates filter payout creation date, not disbursement date; explicit bounds override the corresponding period bounds. Station/town filters match either recorded payout endpoint. Currency KES.

```json
{"data":{"partner_id":12,"partner_type":"pickup-dropoff","currency":"KES","parcels":{"total":10,"by_status":{"delivered":8,"in_transit":2,"failed":0,"created":0,"booked":0,"accepted":0,"assigned":0,"warehouse":0,"arrived_at_destination":0,"picked":0,"returned":0}},"earnings":{"total_allocated":1000,"total_earnings":800,"pending_earnings":200,"amount_paid":500,"available_balance":300,"cancelled_earnings":0}},"success":true}
```
Transport partners use the same response structure with `partner_type: transport`. Counts include canceled payout records but exclude soft-deleted records. A parcel is counted once even if multiple payouts exist. Status counts use current parcel status, not historical status. Unrecognized statuses may make the breakdown smaller than the total.

Confirmed earnings = approved + complete; pending = pending; canceled excluded from allocated and confirmed. Paid = non-canceled records with paid_out_on set. Available = approved/complete records without paid_out_on. A pending record with a payout date is a data inconsistency and can prevent reconciliation. Amounts are rounded to two decimal places for display. Approval is assumed to enforce parcel eligibility and customer payment; this read-only API does not approve payouts.

## GET /earnings/transactions
Supports the same filters plus `status` (pending, approved, complete, canceled), `page`, `per_page` (default 20, max 100). One row per payout, not per parcel. Standard Laravel pagination returns `data`, `links`, `meta`, and `success`.

Example data item:
```json
{"id":125,"parcel_id":"KP20261204AB1234","source_town":"Nairobi","destination_town":"Nakuru","parcel_status":"delivered","parcel_amount":450,"transaction_type":"pickup-dropoff","destination":"final","origin_id":5,"destination_id":9,"warehouse_id":null,"partner_earning":50,"earning_status":"approved","payout_status":"unpaid","paid_out_on":null,"cancelation_reason":null,"transaction_date":"2026-12-04T10:30:00+03:00"}
```
`paid_out_on` is a nullable Unix timestamp, matching the supplied model cast. `transaction_type` is the stored payout type, not an inferred origin/destination role.

## GET /earnings/transactions/{id}
Use the numeric payout ID from the transaction list. Returns `{ "data": { ...transaction fields }, "success": true }`. A payout belonging to another partner returns 404.

## Errors
Laravel standard JSON errors: 401 unauthenticated, 403 unauthorized, 404 missing or inaccessible payout, 422 validation error (`message`, `errors`), 500 unexpected error. No custom error envelope is installed.

## Integration limitations
The migration does not explicitly identify whether a pickup-dropoff payout rewards the origin or destination role. Both point IDs may be populated, so origin/destination earnings splits are deliberately omitted until the payout creation rules are confirmed. Source/destination zone fields are also omitted. This is a proposed implementation, not tested against the live database. Verify user types, assistant authorization, status values on Parcel, and payout eligibility rules before deployment. Summary `status` filter is not applied; it is for transaction listing only.

## Frontend integration guide

### Base URL and headers

Use the same API base URL and access token as the parcel endpoints. For example, if the configured base ends in `/api`, the summary URL is `/api/earnings`. Do not append `/api` twice.

```http
Accept: application/json
Authorization: Bearer <access_token>
```

All three endpoints are GET requests; send filters as query parameters, not a JSON body.

### Dashboard screen

On opening the Earnings screen, request `GET /earnings?period=this_month`. The backend defaults to `all` if no period is supplied. The suggested initial selection is This Month.

| UI element | Response path | Example |
|---|---|---|
| Total parcels | `data.parcels.total` | 10 |
| Delivered parcels | `data.parcels.by_status.delivered` | 8 |
| Total earnings | `data.earnings.total_earnings` | KES 800.00 |
| Pending earnings | `data.earnings.pending_earnings` | KES 200.00 |
| Amount received | `data.earnings.amount_paid` | KES 500.00 |
| Available balance | `data.earnings.available_balance` | KES 300.00 |
| Total allocated | `data.earnings.total_allocated` | KES 1,000.00 |
| Cancelled earnings | `data.earnings.cancelled_earnings` | KES 0.00 |

Display monetary values with two decimal places and the returned currency. Use the server totals rather than summing the currently loaded transaction page. Available balance is a reporting figure, not a withdrawal authorization. This API does not initiate payouts.

### Filters

| Query parameter | Type | Default / accepted values |
|---|---|---|
| `period` | string | `all`, `today`, `this_week`, `this_month`, `this_year` |
| `start_date` | string | Optional, YYYY-MM-DD |
| `end_date` | string | Optional, YYYY-MM-DD; not before explicit start date |
| `point_id` | integer | Optional, positive station ID |
| `town_id` | integer | Optional, positive town ID |
| `status` | string | Transactions only: `pending`, `approved`, `complete`, `canceled` |
| `page` | integer | Transactions only, default 1 |
| `per_page` | integer | Transactions only, default 20, maximum 100 |

Examples:

```http
GET /earnings?period=today
GET /earnings?period=all&start_date=2026-12-01&end_date=2026-12-31
GET /earnings?period=this_month&point_id=5
GET /earnings/transactions?period=this_month&status=approved&page=1&per_page=20
```

Dates are inclusive and based on payout creation. Predefined periods end today, using the backend clock. For custom ranges use `period=all` with both dates. A date-filtered balance is not necessarily the partner's lifetime balance. Refresh both summary and list when common filters change; reset pagination to page 1. The status filter affects the list only.

### Transaction list response

Example of a one-page response (URLs illustrative):

```json
{
  "data": [
    {
      "id": 125,
      "parcel_id": "KP20261204AB1234",
      "source_town": "Nairobi",
      "destination_town": "Nakuru",
      "parcel_status": "delivered",
      "parcel_amount": 450,
      "transaction_type": "pickup-dropoff",
      "destination": "final",
      "origin_id": 5,
      "destination_id": 9,
      "warehouse_id": null,
      "partner_earning": 50,
      "earning_status": "approved",
      "payout_status": "unpaid",
      "paid_out_on": null,
      "cancelation_reason": null,
      "transaction_date": "2026-12-04T10:30:00+03:00"
    }
  ],
  "links": {
    "first": "/api/earnings/transactions?page=1",
    "last": "/api/earnings/transactions?page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "path": "/api/earnings/transactions",
    "per_page": 20,
    "to": 1,
    "total": 1
  },
  "success": true
}
```

Laravel may include additional pagination metadata. Use `links.next` or compare `meta.current_page` with `meta.last_page` to load more. The list is ordered newest first. `meta.total` counts payout records, not unique parcels. Use `id` as the row key and detail identifier; several rows can share a parcel ID.

### Transaction detail screen

```http
GET /earnings/transactions/125
```

Returns HTTP 200 with `success: true` and `data` containing the same transaction object shown above (not an array). Show the parcel reference, route, parcel status, earning amount, earning status, payout status and dates. Display the cancellation reason when present.

| Field | Frontend handling |
|---|---|
| `id` | Numeric payout identifier |
| `parcel_id` | Public parcel reference; may be null |
| `parcel_amount` | Customer parcel total, not partner earnings; may be null |
| `partner_earning` | Numeric allocated earning |
| `transaction_type` | `transport` or `pickup-dropoff` |
| `destination` | `final`, `warehouse` or null |
| `earning_status` | Approval lifecycle; see below |
| `payout_status` | `paid`, `unpaid`, `canceled` |
| `paid_out_on` | Nullable Unix timestamp in seconds; convert to local date/time |
| `transaction_date` | ISO 8601 creation timestamp or null |
| `cancelation_reason` | Nullable text; preserve exact API spelling |
| Towns, parcel status and station IDs | May be null; render a fallback such as an em dash |

### Status badges

| `earning_status` | Suggested label |
|---|---|
| `pending` | Awaiting approval |
| `approved` | Approved |
| `complete` | Complete |
| `canceled` | Cancelled |

Show payout status separately: `paid` = Paid, `unpaid` = Not paid, `canceled` = Cancelled. Do not infer payment from approval or completion alone. An unpaid pending record is not an available balance.

### Error and empty states

A validation error typically looks like:

```json
{
  "message": "The selected period is invalid.",
  "errors": {"period": ["The selected period is invalid."]}
}
```

| HTTP status | Frontend action |
|---|---|
| 200 | Render returned data, including zero totals or an empty list |
| 401 | Follow existing authentication/session-expiry flow |
| 403 | Show access denied; do not retry automatically |
| 404 | Show transaction unavailable |
| 422 | Show field validation errors |
| 500 | Show a retry option without exposing server internals |

Handle network failures separately. Show loading indicators on initial load, preserve existing content during refresh where practical, and ignore stale responses when filters change. Do not display zero earnings as a substitute for a failed request. Pull-to-refresh can reload both summary and the first transaction page.

### Frontend acceptance checklist

- Both partner types use the same response schema.
- No partner ID is sent to select another account.
- Dashboard totals are read from the summary endpoint.
- Multiple payouts for one parcel appear separately in the list.
- Paid and approval badges remain distinct.
- Empty results, nullable fields, expired tokens and pagination are handled.
- No origin/destination earning split or withdrawal button is inferred from this API.

All examples are illustrative, not live responses. Suggested UI labels and initial period are frontend recommendations, not additional backend requirements.
