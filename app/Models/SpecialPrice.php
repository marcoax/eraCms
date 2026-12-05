<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpecialPrice extends Model implements HasFieldSpec
{
    protected $fillable = [
        'product_code',
        'list_code',
        'price',
    ];

    protected array $fieldspec = [];

    public array $sluggable = [];

    /*
    |--------------------------------------------------------------------------
    |  RELATION
    |--------------------------------------------------------------------------
    */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_code', 'code');
    }

    public function getFieldSpec(): array
    {
        return $this->fieldspec;
    }
}
