{{-- Notification to the selected transport partner --}}
@extends('emails.components.layout')

@section('email-content')
@php
    $isArrived = $type === 'arrived';
    $origin = $parcel->senderPickUpDropOffPoint;
    $destination = $parcel->deliveryStation;
    $originTown = $parcel->senderTown?->name;
    $destinationTown = $parcel->receiverTown?->name;
@endphp

<div class="text-center mb-3">
    <div class="status-icon">
        <i class="bi {{ $isArrived ? 'bi-check-circle' : 'bi-truck' }}"></i>
    </div>

    <h1>{{ $isArrived ? 'Parcel Arrived at Destination' : 'New Parcel Ready for Transport' }}</h1>
    <p class="text-muted">
        @if($isArrived)
            The parcel you are transporting has arrived at its destination PUDO and is ready for collection by the recipient.
        @else
            A parcel has been booked and paid for, and has been assigned to your transport line.
        @endif
    </p>
</div>

<div class="info-card text-center" style="background: linear-gradient(135deg, rgba(40, 167, 69, 0.05), rgba(32, 201, 151, 0.05));">
    <span class="badge badge-success" style="margin-bottom: 10px;">Parcel Number</span>
    <h2 style="font-size: 28px; letter-spacing: 2px; margin: 10px 0;">{{ $parcel->parcel_id }}</h2>
</div>

<!-- Item -->
<div class="info-card" style="margin-top: 12px;">
    <h4><i class="bi bi-box"></i> Item</h4>
    <p style="font-size: 16px; font-weight: 700; margin: 6px 0;">{{ $parcel->item_name ?: 'Parcel' }}</p>
    <p class="text-muted" style="margin: 0;">{{ $parcel->content_description ?: 'No description provided.' }}</p>
</div>

<!-- Origin PUDO -->
<div class="info-card" style="margin-top: 12px;">
    <h4><i class="bi bi-geo-alt"></i> Origin PUDO</h4>
    <table class="data-table" style="margin-top: 8px;">
        <tr>
            <td><strong>Station</strong></td>
            <td>{{ $origin?->name ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td><strong>Town</strong></td>
            <td>{{ $originTown ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td><strong>Location</strong></td>
            <td>{{ $origin?->address ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td><strong>Contact number</strong></td>
            <td>{{ $origin?->contact_phone_number ?? 'N/A' }}</td>
        </tr>
    </table>
</div>

<!-- Destination PUDO -->
<div class="info-card" style="margin-top: 12px;">
    <h4><i class="bi bi-flag"></i> Destination PUDO</h4>
    <table class="data-table" style="margin-top: 8px;">
        <tr>
            <td><strong>Station</strong></td>
            <td>{{ $destination?->name ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td><strong>Town</strong></td>
            <td>{{ $destinationTown ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td><strong>Location</strong></td>
            <td>{{ $destination?->address ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td><strong>Contact number</strong></td>
            <td>{{ $destination?->contact_phone_number ?? 'N/A' }}</td>
        </tr>
    </table>
</div>

<!-- Amount payable to transport partner -->
<div class="info-card" style="margin-top: 12px; background: rgba(40, 167, 69, 0.05);">
    <h4><i class="bi bi-cash-coin"></i> Amount Payable to You</h4>
    <p class="text-muted" style="margin: 4px 0;">Amount payable by PUDO Express to your transport partner account for transporting this parcel:</p>
    <p style="font-size: 22px; font-weight: 800; color: #28a745; margin: 6px 0;">
        KES {{ $transportAmount ?? 'N/A' }}
    </p>
</div>

<p class="text-muted" style="margin-top: 16px;">
    @if($isArrived)
        Thank you for completing this delivery. The payout has been approved and will be processed accordingly.
    @else
        Please arrange for a driver to collect this parcel from the origin PUDO. The driver details will be recorded by the origin station at handover.
    @endif
</p>

<p style="margin-top: 14px;">Thank you for partnering with <strong>PUDO Express</strong>.</p>
@endsection
