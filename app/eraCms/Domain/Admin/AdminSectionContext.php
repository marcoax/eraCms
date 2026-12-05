<?php

namespace App\eraCms\Domain\Admin;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;

final readonly class AdminSectionContext
{
    private function __construct(
        public string $section,
        public ?string $modelId,
        public bool $isList,
        public AdminSectionConfig $config,
    ) {}

    public static function fromRoute(Request $request): ?self
    {
        $section = $request->route('section');

        if (! is_string($section)) {
            return null;
        }

        return self::build(
            section: $section,
            modelId: $request->route('id'),
            isList: $request->routeIs('admin_list', 'admin_list_data'),
        );
    }

    public static function fromSectionParameter(Request $request): ?self
    {
        $section = $request->input('section');

        if (! is_string($section) || $section === '') {
            return null;
        }

        return self::build(section: $section, modelId: $request->route('id'), isList: false);
    }

    public function modelName(): string
    {
        return $this->config->modelName();
    }

    public function model(): Model&HasFieldSpec
    {
        return getAdminModelFromString($this->modelName());
    }

    /**
     * @return class-string<Model>
     */
    public function modelClass(): string
    {
        return $this->model()::class;
    }

    /**
     * @throws ModelNotFoundException<Model>
     */
    public function findOrFail(int|string $id): Model&HasFieldSpec
    {
        return $this->model()->newQuery()->findOrFail($id);
    }

    /**
     * @return array<int, string>
     */
    public function listQueryStringParameters(): array
    {
        return $this->config->listQueryStringParameters();
    }

    /**
     * @return array<int, string>|string|null
     */
    public function roles(): array|string|null
    {
        return $this->config->roles();
    }

    public static function forSection(string $section): ?self
    {
        return self::build(section: $section, modelId: null, isList: false);
    }

    private static function build(string $section, mixed $modelId, bool $isList): ?self
    {
        $config = AdminSectionConfig::forSection($section);

        if ($config === null) {
            return null;
        }

        return new self(
            section: $section,
            modelId: is_scalar($modelId) ? (string) $modelId : null,
            isList: $isList,
            config: $config,
        );
    }
}
