@extends('admin.master')
@section('title', trans('admin.models.ai_generations').' #'.$article->id.' · '.$sectionConfig->label())
@section('content')
    <?php

    use App\Models\AiGeneration;

    /** @var AiGeneration $generation */
    $generation = $article;
    ?>
    <x-admin.ui.action-bar article="" model="ai_generations" :section-config="$sectionConfig" :viewName="$view_name">
    </x-admin.ui.action-bar>
    <main id="edit-main" class="px-page pb-12">
        <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_300px]">
            <div class="card min-w-0">
                <dl class="grid grid-cols-1 gap-x-6 gap-y-3 sm:grid-cols-[max-content_1fr]">
                    @foreach ([
                        'id' => $generation->id,
                        'created_at' => $generation->created_at->format('d-m-Y H:i:s'),
                        'user' => $generation->user?->full_name,
                        'feature' => $generation->feature_display,
                        'section' => $generation->section,
                        'locales' => $generation->locales_display,
                        'driver' => $generation->driver,
                        'model' => $generation->model,
                        'input_tokens' => $generation->input_tokens,
                        'output_tokens' => $generation->output_tokens,
                        'status' => $generation->status_display,
                        'error_kind' => $generation->error_kind,
                        'duration_ms' => $generation->duration_ms,
                    ] as $label => $value)
                        <dt class="font-medium text-muted-foreground">{{ trans('admin.label.'.$label) }}</dt>
                        <dd class="m-0 wrap-anywhere">{{ $value ?? '—' }}</dd>
                    @endforeach
                    <dt class="font-medium text-muted-foreground">{{ trans('admin.label.output') }}</dt>
                    <dd class="m-0 min-w-0">
                        @if ($generation->output === null)
                            —
                        @else
                            <pre class="m-0 overflow-x-auto font-mono text-[13px] whitespace-pre-wrap wrap-anywhere">{{ json_encode($generation->output, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                        @endif
                    </dd>
                </dl>
            </div>
            <aside id="right-sidebar" class="order-first min-w-0 flex flex-col gap-4 lg:order-last" aria-label="{{ trans('admin.label.actions') }}">
                @includeFirst(['admin.'.strtolower($sectionConfig->modelName()).'.side_bar_action', 'admin.common.side_bar_action'])
            </aside>
        </div>
    </main>
@endsection
