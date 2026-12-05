<div class="faq-list">
    @foreach ($items as $item)
        <div class="faq-item">
            <button type="button" class="faq-item__question" aria-expanded="{{ $loop->first ? 'true' : 'false' }}" aria-controls="item_{{ $item->id }}" onclick="toggleItem(this)">
                <span class="faq-item__number" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
                <span class="faq-item__title">{{ $item->title }}</span>
                <span class="faq-item__toggle" aria-hidden="true"></span>
            </button>
            <div class="faq-item__answer" id="item_{{ $item->id }}" @if (! $loop->first) hidden @endif>
                {!! $item->description !!}
            </div>
        </div>
    @endforeach
</div>
@once
    @push('scripts')
        <script type="text/javascript">
            function toggleItem(button) {
                const answer = document.getElementById(button.getAttribute('aria-controls'));
                const isOpen = button.getAttribute('aria-expanded') === 'true';

                button.setAttribute('aria-expanded', String(!isOpen));
                answer.hidden = isOpen;
            }
        </script>
    @endpush
@endonce
