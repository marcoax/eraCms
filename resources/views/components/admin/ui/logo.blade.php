{{-- Admin logo: `logo.png` on light, `logo-white.png` on dark. `class` sizes both images (e.g. `h-7`). --}}
@props(['class' => ''])
@php($logoPath = config('eraCms.admin.path.assets').'cms/images/')
<img
    src="{{ asset($logoPath.'logo.svg') }}"
    alt="{{ config('eraCms.admin.option.title') }}"
    class="{{ $class }} w-auto dark:hidden"
/>
<img
    src="{{ asset($logoPath.'logo-white.svg') }}"
    alt="{{ config('eraCms.admin.option.title') }}"
    class="{{ $class }} hidden w-auto dark:block"
/>
