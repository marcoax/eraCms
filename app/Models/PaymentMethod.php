<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Builders\EraCmsBuilder;
use App\eraCms\Domain\Store\Payment\PaymentMethodPresenter;
use App\eraCms\Optionable\HasListableTrait;
use App\eraCms\Optionable\Listable;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\NumberObject;
use App\eraCms\Tools\ValueObject\Form\SortObject;
use App\eraCms\Tools\ValueObject\Form\WysiwygObject;
use App\eraCms\Translatable\MaTranslatableHelperTrait;
use App\eraCms\Translatable\Translatable;
use Database\Factories\PaymentMethodFactory;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Listable(label: 'title', sort: 'sort')]
#[UseFactory(PaymentMethodFactory::class)]
#[UseEloquentBuilder(EraCmsBuilder::class)]
class PaymentMethod extends Model implements HasFieldSpec
{
    use HasFactory;
    use HasListableTrait, PaymentMethodPresenter;
    use MaTranslatableHelperTrait, Translatable;

    const string PAYPAL = 'paypal';

    const string BANK_TRANSFER = 'bank_transfer';

    const string CASH_ON_DELIVERY = 'cash_on_delivery';

    protected $with = ['translations'];

    protected $fillable = [
        'title',
        'description',
        'fee',
        'free_from',
        'note',
        'code',
        'is_active',
        'sort',
    ];

    protected array $fieldspec = [];

    /*
    |--------------------------------------------------------------------------
    |  Sluggable & Translatable
    |--------------------------------------------------------------------------
    */
    public array $translatedAttributes = [
        'title',
        'description',
        'note',
    ];

    public array $sluggable = [];

    /*
    |--------------------------------------------------------------------------
    |  Fieldspec for admin form
    |--------------------------------------------------------------------------
    */
    public function getFieldSpec(): array
    {
        return new DataTypeFactory(fieldspec: $this->fieldspec)
            ->addId()
            ->addStartItem(key: 'code', dataType: new InputObject(required: true))
            ->addValidation('code', ['required', 'is_unique'])
            ->addStopItem(key: 'title', dataType: new InputObject(required: true))
            ->add(key: 'description', dataType: new WysiwygObject(required: true))
            ->add(key: 'note', dataType: new WysiwygObject)
            ->addStartItem(key: 'fee', dataType: new InputObject)
            ->addStopItem(key: 'free_from', dataType: new NumberObject)
            ->add(key: 'sort', dataType: new SortObject)
            ->add(key: 'is_active', dataType: new CheckBoxObject)
            ->get();

    }
}
