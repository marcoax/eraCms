{{ $label ?? '' }}
<select name="{{ $name }}" id="{{ $name }}" {{ $attributes->merge(['class' => $class]) }}>
    <option value="">{{ $placeholder() }}</option>
    @foreach ($items as $key => $item)
        <option value="{{ $key }}" @selected($isSelected($key))>{{ Lang::has('admin.label.'.$item)?Lang::get('admin.label.'.$item):$item }}</option>
    @endforeach
</select>
