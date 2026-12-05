<div class="impersonation-banner alert alert-warning d-flex align-items-center justify-content-center gap-3 mb-0 rounded-0" role="alert">
    <span class="fw-semibold">{{ trans('admin.impersonation.banner', ['name' => $impersonatedName]) }}</span>
    <form method="POST" action="{{ route('impersonate_stop') }}">
        @csrf
        <button type="submit" class="btn btn-sm btn-primary">{{ trans('admin.impersonation.stop') }}</button>
    </form>
</div>
