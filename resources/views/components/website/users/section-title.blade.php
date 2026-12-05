<div class="update-profile md:mb-10">
    <h5 class="mb-1 text-base">{{ $title }}</h5>
    <p class="form-text mb-2 text-xs">{{ $description }}</p>
    @if (isset($avatar))
        {{ $avatar }}
    @endif
</div>
