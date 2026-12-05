@props([
    'heading' => '',
    'footer' => '',
])
@if ($show())
    @props([
        'heading' => '',
        'footer' => '',
    ])

    <div
        id="{{ $getModalId() }}"
        class="modal eraModal fixed inset-0 z-[5000] flex items-center justify-center bg-black/75 transition-all duration-300 ease-in-out"
        tabindex="-1"
    >
        <div {!! $attributes->merge(['class' =>"modal-dialog m-auto max-w-[90%] md:max-w-[40%] max-h-4/5 bg-white p-2 border-0 rounded-xs overflow-y-auto"]) !!}>
            <div class="modal-content relative">
                <div class="modal-wrapper rounded-xs border-1 border-gray-900 p-3">
                    <div class="modal-header">
                        @if ($heading)
                            <h1 {{ $heading->attributes->class(['']) }}>{{ $heading }}</h1>
                        @endif
                        <button
                            type="button"
                            onclick="closeModal('{{ $getModalId() }}');return false"
                            class="btn-close absolute top-2 right-1.5 cursor-pointer rounded-full px-2 font-semibold hover:bg-gray-200 hover:inset-ring-1"
                            data-bs-dismiss="modal"
                            aria-label="Close"
                        >
                            X
                        </button>
                    </div>
                    {{ $slot }}
                    @if ($footer)
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="button" class="btn btn-primary">Save</button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @once
        @push('scripts')
            <script type="text/javascript">
                const closeModal = (id) => {
                    document.getElementById(id).classList.add('hidden');
                };
            </script>
        @endpush
    @endonce
@endif
