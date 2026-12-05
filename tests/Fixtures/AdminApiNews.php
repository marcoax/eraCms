<?php

namespace Tests\Fixtures;

use App\eraCms\Tools\ValueObject\Form\HiddenObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\JsonTextAreaObject;
use App\eraCms\Tools\ValueObject\Form\PasswordGeneratorObjectObject;
use App\eraCms\Tools\ValueObject\Form\PasswordObject;
use App\Models\News;
use App\Models\NewsTranslation;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class AdminApiNews extends News
{
    protected $table = 'news';

    public $translationModel = NewsTranslation::class;

    public $translationForeignKey = 'news_id';

    protected $hidden = ['subtitle', 'updated_at'];

    public static int $fieldSpecCalls = 0;

    public static int $fieldSpecNanoseconds = 0;

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'news_tag', 'news_id', 'tag_id');
    }

    public function getFieldSpec(): array
    {
        self::$fieldSpecCalls++;
        $start = hrtime(true);
        $fields = parent::getFieldSpec();
        $fields['description']['roles'] = ['su'];
        $fields['tag']['roles'] = ['su'];
        $fields['link'] = new JsonTextAreaObject()->toArray();
        $fields['doc'] = new PasswordObject()->toArray();
        $fields['image_media_id'] = new HiddenObject()->toArray();
        $fields['abstract'] = PasswordGeneratorObjectObject::fromString('string');
        $fields['video'] = new InputObject(type: 'unmapped')->toArray();

        if ($this->is_active) {
            unset($fields['video']);
        }

        self::$fieldSpecNanoseconds += hrtime(true) - $start;

        return $fields;
    }
}
