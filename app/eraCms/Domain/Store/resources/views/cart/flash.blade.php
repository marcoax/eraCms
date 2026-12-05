@if (Session::has('message'))
    <div class="checkout-alert" role="alert">{{ session('message') }}</div>
@endif
