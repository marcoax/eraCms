@props([
    'class' => 'bg-accent',
    'title' => '',
])
<x-website.ui.breadcrumbs class="{{ $class??'bg-accent' }}">
    <div class="page-breadcrumb flex items-end text-white">
        <div class="page-breadcrumb__item">{{ $title }}</div>
    </div>
</x-website.ui.breadcrumbs>
