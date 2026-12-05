<ul class="list-unstyled">
    <li>value : {{ $item->getValue() }}</li>
    <li>field :{{ $item->getItemProperty('field') }}</li>
    <li>model :{{ $item->getSectionModelName() }}</li>
    @foreach (\App\Models\Example::all() as $user)
        {{ $user->title }}
    @endforeach
</ul>
