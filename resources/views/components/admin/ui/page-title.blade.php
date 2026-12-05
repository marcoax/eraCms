<h1 class="mb-0 min-w-0 text-[22px] font-semibold text-foreground wrap-anywhere">
    @if ($article != '')
        @if ($article->title != '')
            {{ trans('admin.label.edit') }}
            <strong>{{ $article->title }}</strong>
        @elseif ($article->name != '')
            {{ trans('admin.label.edit') }}
            <strong>{{ $article->name }}</strong>
        @endif
    @else
        {{ (\Lang::has('admin.models.' . $model)) ? trans('admin.models.' . $model) : ucwords($model) }}
    @endif
</h1>
