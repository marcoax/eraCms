<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Domain\Contact\ContactPresenter;
use App\eraCms\Tools\ValueObject\Form\EmailObject;
use Database\Factories\ContactFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(ContactFactory::class)]
class Contact extends Model implements HasFieldSpec
{
    use ContactPresenter;
    use HasFactory;

    protected $fillable = ['request_product_id', 'name', 'surname', 'subject', 'company', 'email', 'phone', 'message', 'status', 'created_by'];

    protected array $fieldspec = [];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'request_product_id', 'id');
    }

    public function getFieldSpec(): array
    {
        return new DataTypeFactory(fieldspec: $this->fieldspec)
            ->addId()
            ->add('created_at', [
                'type' => 'date-readonly',
                'required' => false,
                'hidden' => 0,
                'label' => trans('admin.label.created_at'),
                'display' => 1,
            ])
            ->add('request_product_id', [
                'type' => 'integer',
                'size' => 5,
                'required' => true,
                'hidden' => 1,
                'display' => 0,
            ])
            ->add('email', new EmailObject)
            ->add('name', [
                'type' => 'readonly',
                'required' => true,
                'hidden' => 0,
                'label' => trans('admin.label.name'),
                'display' => 1,
            ])
            ->add('company', [
                'type' => 'readonly',
                'required' => true,
                'hidden' => 0,
                'label' => trans('admin.label.company'),
                'display' => 1,
            ])
            ->add('subject', [
                'type' => 'readonly',
                'required' => true,
                'hidden' => 0,
                'label' => trans('admin.label.subject'),
                'display' => 1,
            ])
            ->add('message', [
                'type' => 'readonly',
                'size' => 600,
                'h' => 300,
                'required' => true,
                'hidden' => 1,
                'label' => trans('admin.label.message'),
                'display' => 0,
            ])
            ->add('status', [
                'type' => 'boolean',
                'pkey' => 0,
                'required' => false,
                'hidden' => 0,
                'label' => trans('admin.label.read'),
                'display' => 1,
            ])
            ->get();

    }
}
