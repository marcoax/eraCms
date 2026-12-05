<div class="home-container">
    <div class="checkout-heading">
        <h1 class="home-title-hero">{{ __('store.cart.checkout') }}</h1>
        <ol class="checkout-steps" aria-label="{{ __('store.cart.checkout') }}">
            @foreach ($steps as $number => $label)
                <li @if ($number === $step) aria-current="step" @endif @class(['is-current' => $number === $step])>
                    {{ $number }} · {{ $label }}
                </li>
            @endforeach
        </ol>
        <div class="checkout-progress" aria-hidden="true">
            @foreach ($steps as $number => $label)
                <span @class(['is-done' => $number <= $step])></span>
            @endforeach
        </div>
    </div>
</div>
