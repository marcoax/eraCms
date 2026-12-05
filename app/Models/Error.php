<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use Illuminate\Database\Eloquent\Model;

/**
 * Class Article.
 */
class Error extends Model implements HasFieldSpec
{
    protected $fillable = ['message', 'file', 'line', 'trace'];

    protected array $fieldspec = [];

    public array $sluggable = [];

    /*
    |--------------------------------------------------------------------------
    |  Fieldspec for admin form
    |--------------------------------------------------------------------------
    */
    public function getFieldSpec(): array
    {
        return $this->fieldspec;
    }
}
