@if ($sectionConfig->showMediaCategory() && $article->id != '')
    @inject('domain', 'App\Models\Domain')
    {{-- The category belongs to the next persisted upload, not to the record form. --}}
    <fieldset class="flex min-w-0 flex-col gap-2" data-unsaved-ignore>
        <legend class="mb-2 text-sm font-medium">{!! trans('admin.message.media_doc_type') !!}</legend>
        <div class="flex min-w-0 flex-col gap-2 sm:flex-row sm:items-center">
            <admin-tooltip text="{{ trans('admin.media.filter_help') }}">
                <button
                    type="button"
                    class="media-filter-toggle self-end sm:order-2 sm:self-auto"
                    data-media-filter
                    aria-pressed="false"
                    aria-label="{{ trans('admin.media.filter_category') }}"
                >
                    <x-ui.icon name="filter" />
                </button>
            </admin-tooltip>
            <div class="flex w-full min-w-0 gap-1.5 overflow-x-auto px-1 py-1 sm:w-auto sm:flex-1 sm:flex-wrap">
                <label class="chip">
                    <input type="radio" name="myImgType" value="" class="sr-only" checked />
                    {{ trans('admin.media.no_category') }}
                </label>
                @foreach ($domain->byDomain('imagetype')->get() as $item)
                    <label class="chip">
                        <input type="radio" name="myImgType" value="{{ $item->id }}" class="sr-only" />
                        {{ $item->title }}
                    </label>
                @endforeach
            </div>
        </div>
    </fieldset>
@endif
