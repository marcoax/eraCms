<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\AsHtmlString;
use Illuminate\Database\Eloquent\Model;

class ArticleTranslation extends Model
{
    protected function casts(): array
    {
        return [
            'description' => AsHtmlString::class,
        ];
    }
}
