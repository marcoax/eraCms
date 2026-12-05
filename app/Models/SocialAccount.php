<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use Database\Factories\SocialAccountFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @method static firstWhere(array $providerAccount)
 */
#[UseFactory(SocialAccountFactory::class)]
class SocialAccount extends Model implements HasFieldSpec
{
    use HasFactory;

    protected array $fieldspec = [];

    protected $guarded = [];

    /*
    |--------------------------------------------------------------------------
    |  RELATION
    |--------------------------------------------------------------------------
    */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getFieldSpec(): array
    {
        return $this->fieldspec;
    }
}
