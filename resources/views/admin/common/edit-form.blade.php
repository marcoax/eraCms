@extends('admin.master')
@inject('adminForm', 'App\eraCms\Admin\AdminForm')
@section('title', \App\View\Components\Admin\Ui\ActionBar::nameOf($article).' · '.$sectionConfig->label())
@section('content')
    <x-admin.ui.action-bar :article="$article ?? ''" :model="$model ?? ''" :section-config="$sectionConfig" :viewName="$view_name">
    </x-admin.ui.action-bar>
    <main id="edit-main" class="px-page pb-28 lg:pb-12">
        @include('shared.notification')

        <admin-edit-tabs data-admin-edit>
            <tabs-list>
                <tabs-trigger value="content_tab">
                    <x-ui.icon name="file-alt" /> {{ trans('admin.label.content') }}
                </tabs-trigger>
                @if (($editBlockTabs ?? true) && $sectionConfig->showBlock() && $article->id != '')
                    <tabs-trigger value="block_tab">
                        <x-ui.icon name="newspaper" /> {{ trans('admin.label.block') }}
                    </tabs-trigger>
                @endif
                @if ($editConfiguredTabTriggers ?? true)
                    @each('admin.helper.edit_form_tab', $configuredTabs, 'tab')
                @endif
                @yield('edit-specific-tab-triggers')
                @if ($sectionConfig->showSeo())
                    <tabs-trigger value="seo_tab">
                        <x-ui.icon name="globe-africa" /> {{ trans('admin.label.seo') }}
                    </tabs-trigger>
                @endif
                @if ($sectionConfig->showMedia() && $article->id != '')
                    <tabs-trigger value="media_tab">
                        <x-ui.icon name="image" /> {{ trans('admin.label.media') }}
                    </tabs-trigger>
                @endif
            </tabs-list>
            <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1fr)_300px]">
                <div class="min-w-0">
                    <x-admin.form.form-component
                        for="edit-form"
                        :data-field-errors="isset($errors) ? $errors->toJson() : '[]'"
                        action="{{ $editFormAction ?? ($article?->id ? ma_get_admin_section_url('/edit', $sectionConfig->section, id: $article->id) : ma_get_admin_section_url('/create', $sectionConfig->section)) }}"
                    >
                        <div class="card">
                            <tabs-content value="content_tab" force-mount>
                                <x-admin.ui.help-card>
                                    <x-slot name="heading">{{ $sectionConfig->helpTitle() }}</x-slot>
                                    {{ $sectionConfig->helpMessage() }}
                                </x-admin.ui.help-card>
                                @include('admin.helper.placeholder_content')
                                {{ $adminForm->get($article, seoPreview: $sectionConfig->showSeo(), textRevision: $textRevision ?? null) }}
                            </tabs-content>
                            @if (($editBlockTabs ?? true) && $sectionConfig->showBlock())
                                <tabs-content value="block_tab" force-mount>
                                    @include('admin.helper.blocks')
                                </tabs-content>
                            @endif
                            @if ($editConfiguredTabPanels ?? true)
                                @foreach ($configuredTabs as $tab)
                                    @include('admin.helper.edit_form_tab_content', ['tab' => $tab])
                                @endforeach
                            @endif
                            @yield('edit-specific-tab-panels')
                            @if ($sectionConfig->showSeo())
                                <tabs-content value="seo_tab" force-mount>
                                    {{ $adminForm->context(null)->getSeo($article, $seoSuggestion ?? null) }}
                                </tabs-content>
                            @endif
                            @if ($sectionConfig->showMedia() && $article->id != '')
                                <tabs-content value="media_tab" force-mount class="flex flex-col gap-6">
                                    @if ($sectionConfig->showMediaCropper())
                                        @include('admin.helper.form_mediacropper', ['cropperConfig' => collect($sectionConfig->mediaCropper())])
                                    @else
                                        @include('admin.helper.form_media_upload')
                                    @endif
                                    @include('admin.helper.media_images')
                                    @include('admin.helper.media_docs')
                                </tabs-content>
                            @endif
                        </div>
                        @include('admin.common.form_submit_button')
                    </x-admin.form.form-component>
                </div>
                <div id="right-sidebar" class="min-w-0 flex flex-col gap-4">
                    @includeFirst(['admin.'.strtolower($sectionConfig->modelName()).'.side_bar_action', 'admin.common.side_bar_action'])
                </div>
            </div>
        </admin-edit-tabs>
    </main>
    <div id="info" class="hidden"></div>

    @include('admin.helper.filemanager')

@endsection
