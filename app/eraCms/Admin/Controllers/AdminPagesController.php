<?php

namespace App\eraCms\Admin\Controllers;

use App\eraCms\Admin\AdminFormFieldsProcessor;
use App\eraCms\Admin\AdminList;
use App\eraCms\Admin\AdminListData;
use App\eraCms\Admin\Helpers\HasModelReplicator;
use App\eraCms\Admin\Requests\AdminFormRequest;
use App\eraCms\Builders\AdminUserBuilder;
use App\eraCms\Domain\Admin\AdminFieldFile;
use App\eraCms\Domain\Admin\AdminSectionContext;
use App\eraCms\Domain\Admin\AdminSectionViewModel;
use App\eraCms\Searchable\SearchableQueryStringParameters;
use App\eraCms\Searchable\SearchService;
use App\eraCms\Sluggable\Sluggable;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The admin pages of a configured section.
 *
 * Every action opens by resolving the `{section}` route parameter into an
 * AdminSectionContext, which carries the configuration, the model and the record
 * loader the action needs. The `$section` parameter itself stays in the
 * signatures so the route parameters keep lining up positionally.
 */
class AdminPagesController extends Controller
{
    use HasModelReplicator;
    use SearchableQueryStringParameters;
    use Sluggable;

    public function home(): View
    {
        return view('admin.home');
    }

    public function lista(Request $request, string $section): View
    {
        $context = $this->sectionContext();

        return view('admin.list', [
            'sectionConfig' => $context->config,
            'dataUrl' => route('admin_list_data', ['section' => $context->section] + $request->query()),
        ]);
    }

    public function listData(Request $request, string $section): JsonResponse
    {
        $context = $this->sectionContext();
        $list = new AdminList($context->config);
        $builder = new SearchService(model: $context->model(), section: $context->config)->handle($request);

        if ($builder instanceof AdminUserBuilder && ! cmsUserHasRole('su')) {
            $builder->withoutSuperUsers();
        }

        return response()->json(['status' => 'OK', 'data' => new AdminListData($context->config, $list)->toArray(
            $builder->paginate($list->pageSize()),
        )]);
    }

    public function create(string $section): View
    {
        $context = $this->sectionContext();

        return AdminSectionViewModel::edit($context, $context->model())->render();
    }

    public function edit(string $section, int|string $id): View
    {
        $context = $this->sectionContext();

        return AdminSectionViewModel::edit($context, $context->findOrFail($id))->render();
    }

    public function view(string $section, int|string $id): View
    {
        $context = $this->sectionContext();

        return AdminSectionViewModel::view($context, $context->findOrFail($id))->render();
    }

    public function store(string $section, AdminFormRequest $request): RedirectResponse
    {
        $context = $this->sectionContext();
        $article = $context->model();
        (new AdminFormFieldsProcessor($request))->requestFieldHandler($article);
        session()->flash('success', 'The item "'.$article->getAttribute('title').'" has been created!');

        return $this->redirectToEdit($context, $article);
    }

    public function update(string $section, int|string $id, AdminFormRequest $request): RedirectResponse
    {
        $context = $this->sectionContext();
        $article = $context->findOrFail($id);
        (new AdminFormFieldsProcessor($request))->requestFieldHandler($article);

        return $this->redirectToEdit($context, $article);
    }

    /**
     * Saves a duplicate and returns its section's edit destination: JSON for adminRequest, a redirect for native POST.
     */
    public function duplicate(Request $request, string $section, int|string $id): RedirectResponse|JsonResponse
    {
        $context = $this->sectionContext();

        $redirect = $this->redirectToEdit($context, $this->duplicateModel($context->findOrFail($id)));

        return $request->expectsJson()
            ? response()->json(['status' => 'OK', 'data' => ['redirect' => $redirect->getTargetUrl()]])
            : $redirect;
    }

    public function file_view(string $section, int|string $id, string $key): Response
    {
        $context = $this->sectionContext();
        $file = AdminFieldFile::fromField($context->findOrFail($id), $key);

        abort_if($file === null, 404);

        return response()->make($file->contents, 200, [
            'Content-Type' => $file->mimeType,
            'Content-Disposition' => 'inline; filename="'.$file->fileName.'"',
        ]);
    }

    private function sectionContext(): AdminSectionContext
    {
        $context = AdminSectionContext::fromRoute(request());

        abort_if($context === null, 404);

        return $context;
    }

    /**
     * Back to the record's form in the section the request targeted, which is not
     * always the one its model name derives.
     */
    private function redirectToEdit(AdminSectionContext $context, Model $article): RedirectResponse
    {
        return redirect()->to(
            ma_get_admin_section_url('/edit', $context->section, id: $article->getKey()).$this->getSearchQueryStringParameters($context->listQueryStringParameters())
        );
    }
}
