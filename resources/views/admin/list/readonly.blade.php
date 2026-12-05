<copyable-input-component
    id="{!! $item->getSectionModelName().'_'.$item->getItemProperty('field').'_'.$item->getId() !!}"
    :readonly="true"
    name="{!! $item->getItemProperty('field') !!}[]"
    data-list-value="{{ $item->getSectionModelName().'_'.$item->getId() }}"
    data-list-name="{{ $item->getItemProperty('field') }}"
    input-text="{{ $item->getValue() }}"
>
</copyable-input-component>
