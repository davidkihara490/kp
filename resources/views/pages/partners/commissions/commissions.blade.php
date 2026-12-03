@extends('pages.partners.layouts.dashboard')
@section('user-type')
{{ auth()->guard('partner')?->user()?->user_type ?? '' }}
@endsection
@section('page-title')
{{ __('Item Commissions') }}
@endsection
@section('dashboard-content')
<div>
    <livewire:partners.commissions.item-commissions />
</div>
@endsection