<?php

namespace App\eraCms\Domain\Admin;

use App\eraCms\Domain\Admin\PlaceholderContent\Contracts\PlaceholderContentProvider;
use App\eraCms\Domain\Admin\PlaceholderContent\PlaceholderContentSection;
use App\eraCms\Domain\Admin\SeoSuggestion\SeoSuggestionSection;
use App\eraCms\Domain\Admin\TextRevision\TextRevisionSection;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;

final readonly class AdminSectionViewModel
{
    /**
     * @param  array<string, mixed>  $data
     */
    private function __construct(
        public string $template,
        public array $data,
    ) {}

    public static function edit(AdminSectionContext $context, Model $article): self
    {
        return new self(
            template: $context->config->editTemplate(),
            data: [
                'article' => $article,
                'sectionConfig' => $context->config,
                'locales' => collect(config('app.locales'))->toJson(),
                'seoSuggestion' => SeoSuggestionSection::forSection($context->section)?->panel($article),
                'placeholderContent' => PlaceholderContentSection::forSection($context->section)?->form($article, app(PlaceholderContentProvider::class)),
                'textRevision' => TextRevisionSection::forSection($context->section)?->form(),
            ],
        );
    }

    public static function view(AdminSectionContext $context, Model $article): self
    {
        return new self(
            template: $context->config->viewTemplate(),
            data: [
                'article' => $article,
                'sectionConfig' => $context->config,
            ],
        );
    }

    public function render(): View
    {
        return view($this->template, $this->data);
    }
}
