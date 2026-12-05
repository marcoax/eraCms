<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Domain\Newsletter\NewsletterPresenter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Newsletter extends Model implements HasFieldSpec
{
    use NewsletterPresenter;

    protected $fillable = ['locale', 'name', 'email', 'coupon_code', 'sort'];

    protected array $fieldspec = [];

    /*
    |--------------------------------------------------------------------------
    |  RELATION
    |--------------------------------------------------------------------------
    */

    public function coupon_code(): BelongsTo
    {
        return $this->belongsTo(Discount::class, 'coupon_code', 'code');
    }

    public function getFieldSpec(): array
    {
        return $this->fieldspec;
    }
}
