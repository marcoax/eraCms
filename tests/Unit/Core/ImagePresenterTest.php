<?php

namespace Tests\Unit\Core;

use App\Models\Article;
use App\Models\Course;
use App\Models\Links;
use App\Models\Team;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ImagePresenterTest extends TestCase
{
    #[Test]
    public function an_image_only_model_serves_its_image_and_its_thumbnail(): void
    {
        foreach ([Course::make(), Links::make(), Team::make()] as $model) {
            $model->setRawAttributes(['image' => 'image.jpg']);
            $model->setRelation('imageMedia', null);

            $this->assertStringContainsString('image', $model->getImageUrl());
            $this->assertNotEmpty($model->thumbnailUrl());
        }
    }

    #[Test]
    public function a_mediable_model_serves_its_image_document_and_video(): void
    {
        $article = Article::make();
        $article->setRawAttributes(['image' => 'article.jpg', 'doc' => 'contract.pdf', 'video' => 'clip.mp4']);
        $article->setRelation('imageMedia', null);

        $this->assertSame(era_image_url('article.jpg', [], 'articles'), $article->getImageUrl());
        $this->assertStringEndsWith('contract.pdf', $article->getDocUrl());
        $this->assertStringEndsWith('clip.mp4', $article->getVideoUrl());
    }

    #[Test]
    public function a_missing_image_does_not_serve_a_placeholder_by_default(): void
    {
        $course = Course::make();
        $course->setRelation('imageMedia', null);

        $this->assertNull($course->getImageUrl());
        $this->assertNull($course->thumbnailUrl());
    }
}
