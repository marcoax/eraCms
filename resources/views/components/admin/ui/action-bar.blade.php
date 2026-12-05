@if (Str::contains($viewName, '-edit'))
    <div class="action-bar flex items-center gap-3 px-page py-4 lg:py-6">
        @php($canViewList = auth_user('admin')->canViewSection($sectionConfig))
        @if ($canViewList)
            <x-admin.buttons.back_to_list class="btn-outline w-[38px] px-0 any-pointer-coarse:w-[44px]" :article="$article" :section="$sectionConfig->section" />
        @endif
        <div class="min-w-0 flex-1">
            <nav aria-label="{{ trans('admin.label.breadcrumb') }}">
                <ol class="flex min-w-0 items-center gap-1.5 text-[13px] text-muted-foreground">
                    <li class="min-w-0">
                        @if ($canViewList)
                            <a href="{{ ma_get_admin_section_url('/list', $sectionConfig->section, admin_list_query_string_parameters()) }}" class="block truncate hover:text-foreground">{{ $sectionConfig->label() }}</a>
                        @else
                            <span class="block truncate">{{ $sectionConfig->label() }}</span>
                        @endif
                    </li>
                    <li aria-hidden="true" class="shrink-0 max-md:hidden">/</li>
                    <li aria-current="page" class="min-w-0 truncate max-md:hidden">{{ $recordName() }}</li>
                </ol>
            </nav>
            <h1 class="m-0 truncate text-[22px] font-semibold text-foreground lg:text-[24px]">{{ $recordName() }}</h1>
        </div>
        <div class="actions flex items-center gap-2">
            @if (auth_user('admin')->action('preview', $sectionConfig) && $article->id)
                <x-admin.buttons.preview class="btn-outline" :article="$article" :label="trans('admin.label.preview')" />
            @endif
            @if (auth_user('admin')->action('copy', $sectionConfig) && $article->id)
                <x-admin.buttons.copy class="btn-outline" :article="$article" :section="$sectionConfig->section" :label="trans('admin.label.copy')" />
            @endif
            @if (auth_user('admin')->action('create', $sectionConfig))
                <x-admin.buttons.create class="btn-outline w-[38px] px-0 any-pointer-coarse:w-[44px]" :article="$sectionConfig->modelName()" :section="$sectionConfig->section" />
            @endif
            {{-- Below 1024px the form's own Save bar is fixed to the screen. --}}
            <button type="submit" form="edit-form" class="btn btn-primary h-[38px] gap-2 any-pointer-coarse:h-[44px] px-[18px] font-medium tracking-normal normal-case max-lg:hidden">
                <x-ui.icon name="save" /> {{ trans('admin.label.save') }}
            </button>
        </div>
    </div>
@else
    <div class="action-bar flex items-center gap-3 px-page py-[1em]">
        <x-admin.ui.page-title :article="$article" :model="$model"></x-admin.ui.page-title>
        <div class="actions ml-auto flex shrink-0 items-center gap-2">
            @if (auth_user('admin')->action('create', $sectionConfig))
                <x-admin.buttons.create class="btn-default btn-circle" :article="$sectionConfig->modelName()" :section="$sectionConfig->section" />
            @endif
            @if (auth_user('admin')->action('create-modal', $sectionConfig))
                <modal-create-button></modal-create-button>
            @endif
        </div>
    </div>
@endif
