<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Dictionary\AiFeature;
use App\eraCms\Builders\EraCmsBuilder;
use App\eraCms\Domain\AiGeneration\AiGenerationPresenter;
use Database\Factories\AiGenerationFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One AI Generation, written by `AiGenerator` for every call, successful or failed (ADR-0005).
 * Its prompt is never kept; the `ai_generations` Admin Section only reads it.
 *
 * @property AiFeature $feature
 * @property list<string> $locales
 * @property array<mixed>|null $output
 * @property Carbon $created_at
 */
#[UseFactory(AiGenerationFactory::class)]
#[UseEloquentBuilder(EraCmsBuilder::class)]
class AiGeneration extends Model implements HasFieldSpec
{
    use AiGenerationPresenter;

    /** @use HasFactory<AiGenerationFactory> */
    use HasFactory;

    public const string SUCCESS = 'success';

    public const string FAILED = 'failed';

    /**
     * A row is written once and never updated.
     */
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'feature',
        'section',
        'locales',
        'driver',
        'model',
        'input_tokens',
        'output_tokens',
        'status',
        'error_kind',
        'duration_ms',
        'output',
    ];

    /** @var array<string, array<string, mixed>> */
    protected array $fieldspec = [];

    protected function casts(): array
    {
        return [
            'feature' => AiFeature::class,
            'locales' => 'array',
            'output' => 'array',
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'duration_ms' => 'integer',
        ];
    }

    /**
     * The admin user who asked for it; null from the command line or once that user is deleted.
     *
     * @return BelongsTo<AdminUser, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'user_id');
    }

    /**
     * No form: the section is read-only and its detail page is `admin.views.ai_generation`.
     */
    public function getFieldSpec(): array
    {
        return $this->fieldspec;
    }
}
