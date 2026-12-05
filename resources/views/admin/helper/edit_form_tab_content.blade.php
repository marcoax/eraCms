@inject('adminForm', 'App\eraCms\Admin\AdminForm')

<tabs-content value="{{ $tab['context'] }}_tab" force-mount>
    {{ $adminForm->context($tab['context'])->get($article, textRevision: $textRevision ?? null) }}
</tabs-content>
