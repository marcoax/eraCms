@extends('admin.master')
@section('title', trans('admin.api_docs.title'))
@section('content')
    <main id="api-docs-main" class="px-page pt-[18px] pb-12 md:pt-[28px]">
        <div class="card flex flex-col gap-3">
            <h1 class="m-0 text-xl font-semibold">{{ trans('admin.api_docs.title') }}</h1>
            <p class="m-0 text-muted-foreground">{{ trans('admin.api_docs.intro') }}</p>
            <div class="flex flex-wrap gap-2">
                <a class="btn btn-primary" href="{{ route('admin_api_docs_postman') }}" download>{{ trans('admin.api_docs.download_postman') }}</a>
                <a class="btn btn-outline" href="{{ route('admin_api_docs_openapi', ['download' => 1]) }}" download>{{ trans('admin.api_docs.download_openapi') }}</a>
            </div>
        </div>
        {{-- v-pre: Swagger UI owns this subtree, the admin Vue app must not compile it. --}}
        <div id="api-docs-swagger" class="card mt-5 min-w-0" data-url="{{ route('admin_api_docs_openapi') }}" v-pre></div>
    </main>
@endsection
@section('footerjs')
    @vite(['resources/js/admin/api-docs.js'])
@endsection
