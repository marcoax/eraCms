<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Domain\Store\Discounts\DiscountBuilder;
use App\eraCms\Domain\Store\Discounts\DiscountPresenter;
use App\eraCms\Tools\HasDateWindow;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\DatePickerObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\NumberObject;
use App\eraCms\Tools\ValueObject\Form\RelationObject;
use App\eraCms\Tools\ValueObject\Form\TextAreaObject;
use App\eraCms\Tools\ValueObject\NumberStepper;
use App\View\Components\Ui\Icon;
use Database\Factories\DiscountFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

#[UseFactory(DiscountFactory::class)]
#[UseEloquentBuilder(DiscountBuilder::class)]
class Discount extends Model implements HasFieldSpec
{
    use DiscountPresenter;
    use HasDateWindow;
    use HasFactory;

    const AMOUNT = 'amount';

    const PERCENT = 'percent';

    protected $fillable = [
        'code',
        'amount',
        'description',
        'date_start',
        'date_end',
        'uses',
        'type',
        'is_active',
        'is_for_newsletter',
    ];

    protected array $fieldspec = [];

    /*
    |--------------------------------------------------------------------------
    |  RELATION
    |--------------------------------------------------------------------------
    */

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'discount_code', 'code');
    }

    public function discount_type(): BelongsTo
    {
        return $this->belongsTo(Domain::class, 'type', 'value');
    }

    /*
    |--------------------------------------------------------------------------
    |  Fieldspec for admin form
    |--------------------------------------------------------------------------
    */
    public function getFieldSpec(): array
    {

        return new DataTypeFactory(fieldspec: $this->fieldspec)
            ->addId()
            ->add(key: 'type',
                dataType: RelationObject::domain(options: [
                    'filter' => ['domain' => 'discount'],
                    'foreign_key' => 'value',
                    'hint' => 'Select the discount type',
                ]),
                label: 'discount_type')
            ->addStartItem('code', new InputObject(required: true, hint: ' Discount code'))
            ->addValidation('code', ['required', 'Between:3,64', 'is_unique'])
            ->addStopItem('amount', (new NumberObject(numberStepper: new NumberStepper(step: 0.5)))->toArray(), 'value')
            ->addValidation('amount', ['required', 'numeric'])
            ->add('description', new TextAreaObject(hint: ' short description'))
            ->addStartItem('date_start', new DatePickerObject)
            ->addStopItem('date_end', new DatePickerObject(hint: ' set discount expire date, if null never expire.'))
            ->add('uses', new NumberObject(hint: ' Limit the number of use to this discount code'), 'max_number_of_use')
            ->add('is_for_newsletter', new CheckBoxObject, 'newsletters')
            ->add('is_active', new CheckBoxObject)
            ->get();

    }

    public function available(): bool
    {
        if ($this->uses) {
            $used = $this->orders()->count();

            return ($this->uses - $used) > 0;
        } else {
            return true;
        }
    }

    public function inPeriod($value = ''): bool
    {
        return $this->isWithinDateWindow();
    }

    protected function availableDisplay(): Attribute
    {
        return new Attribute(
            get: function ($value, array $attributes): int|HtmlString {
                if ($attributes['uses'] ?? null) {
                    return $attributes['uses'] - $this->orders()->count();
                }

                return new HtmlString(Blade::renderComponent(new Icon('infinity')));
            },
        );
    }

    public function checkDiscount(): bool
    {
        if (! $this->available()) {
            return false;
        }
        if (! $this->inPeriod()) {
            return false;
        }

        return true;
    }
}
