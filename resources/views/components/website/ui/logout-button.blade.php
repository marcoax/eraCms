<form method="POST" action="{{ url_locale('logout') }}">
    @csrf
    <button type="submit" {{ $attributes }}>{{ $slot }}</button>
</form>
