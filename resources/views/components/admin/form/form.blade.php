<form
    id="{!! $for !!}"
    method="{{ $method }}"
    action="{{ $action }}"
    accept-charset="UTF-8"
    enctype="multipart/form-data"
    class="{{ data_get($attributes,'class','form-wrapper') }}"
    name="{!! $for !!}"
    {{ $attributes }}
>
    @csrf
    {{ $slot }}
</form>
