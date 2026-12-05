{{ $label ?? '' }}
<select name="{{ $name }}" id="{{ $name }}" {{ $attributes->merge(['class' => $class]) }}>
    <option value="">{{ trans('admin.label.'.$fieldConfig->get('label')) }}</option>
    @foreach ($items as $item)
        <option value="{{ $item->$value }}" @selected($isSelected($item->$value))>{{ $item->$caption }}</option>
    @endforeach
</select>
