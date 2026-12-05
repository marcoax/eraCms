@extends('website.app')
@section('content')
    <x-website.users.reserved-area
        :title="__('users.greeting', ['name' => auth_user()->firstname])"
        current="orders"
        :show-orders="true"
    >
        <x-eracms_store-order-list-component />
    </x-website.users.reserved-area>
@endsection
