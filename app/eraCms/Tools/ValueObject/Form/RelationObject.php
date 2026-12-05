<?php

namespace App\eraCms\Tools\ValueObject\Form;

use App\eraCms\Admin\Decorators\DataFieldType\BaseDataType;
use App\eraCms\Admin\Dictionary\FormInputType;
use App\eraCms\Admin\Dictionary\RelationDictionary;
use App\Models\Article;
use App\Models\Category;
use App\Models\Company;
use App\Models\Country;
use App\Models\Domain;
use App\Models\Tag;

class RelationObject extends DataFormObject implements FormObjectContract
{
    public string $type;

    public string $foreign_key;

    public string $label_key;

    public string $label;

    public ?string $order_field;

    public string $relation_name;

    public string $model;

    public int $display;

    public int $hidden;

    public bool $required;

    public bool $multiple;

    public array $filter;

    public mixed $default_value;

    public string $extraMsg;

    public string $hint;

    public function __construct(
        $model,
        string $type = FormInputType::RELATION->value,
        string $foreign_key = 'id',
        string $label_key = 'title',
        ?string $order_field = null,
        string $relation_name = '',
        string $label = 'Title',
        int $display = 1,
        int $hidden = 0,
        bool $required = false,
        bool $multiple = false,
        array $filter = [],
        mixed $default_value = '',
        string $extraMsg = '',
        string $hint = ''
    ) {
        $this->type = $type;
        $this->foreign_key = $foreign_key;
        $this->label_key = $label_key;
        $this->order_field = $order_field;
        $this->relation_name = $relation_name;
        $this->label = $label;
        $this->model = $model;
        $this->display = $display;
        $this->hidden = $hidden;
        $this->required = $required;
        $this->multiple = $multiple;
        $this->filter = $filter;
        $this->default_value = $default_value;
        $this->extraMsg = $extraMsg;
        $this->hint = $hint;
    }

    public static function article(array $options = []): array
    {
        $default_options = new self(model: Article::class);

        return BaseDataType::mergeOptions($default_options->toArray(), $options);
    }

    /**
     * @throws \Exception
     */
    public static function category(array $options = []): array
    {
        $default_options = new self(
            model: Category::class,
            label: trans('admin.label.category')
        );

        return BaseDataType::mergeOptions((array) $default_options, $options);
    }

    public static function tags(array $options = []): array
    {

        $default_options = new self(
            model: Tag::class,
            relation_name: 'tags',
            label: 'Tags',
            required: true,
            multiple: true
        );

        return BaseDataType::mergeOptions($default_options->toArray(), $options);
    }

    public static function company(array $options = []): array
    {
        $default_options = new self(
            model: Company::class,
            foreign_key: 'code',
            label: trans('admin.label.company'),
            required: true
        );

        return BaseDataType::mergeOptions($default_options->toArray(), $options);
    }

    public static function country(array $options = []): array
    {

        $default_options = new self(
            model: Country::class,
            foreign_key: 'iso_code',
            label_key: 'name',
            label: trans('admin.label.country')
        );

        return BaseDataType::mergeOptions($default_options->toArray(), $options);
    }

    public static function domain(array $options = []): array
    {
        $default_options = new self(
            model: Domain::class,
            required: true
        );

        return BaseDataType::mergeOptions($default_options->toArray(), $options);
    }

    public static function locale(array $options = []): array
    {
        $item_default_options = [
            'foreign_key' => 'value',
            'filter' => ['domain' => 'admin_lang'],
        ];

        $default_options = self::domain($item_default_options);

        return BaseDataType::mergeOptions($default_options, $options);
    }

    public static function parent(array $options = []): array
    {
        $default_options = new self(model: parent::class);

        return BaseDataType::mergeOptions($default_options->toArray(), $options);
    }

    public static function template(array $options = []): array
    {
        $item_default_options = [
            'filter' => ['domain' => 'template'],
            'label' => trans('admin.label.template'),
        ];
        $default_options = self::domain($item_default_options);

        return BaseDataType::mergeOptions($default_options, $options);
    }

    public static function tree(array $options = []): array
    {
        $item_default_options = [
            'type' => FormInputType::RELATION_TREE->value,
        ];

        $default_options = self::article($item_default_options);

        return BaseDataType::mergeOptions($default_options, $options);
    }

    public static function fromArray(string $model, array $options = []): array
    {
        $default_options = new self(model: $model);

        return BaseDataType::mergeOptions($default_options->toArray(), $options);
    }

    /**
     * @throws \Exception
     */
    public static function fromString(RelationDictionary $relation, array $options = []): array
    {

        return match ($relation) {
            RelationDictionary::Country => self::country($options),
            RelationDictionary::Category => self::category($options),
            RelationDictionary::Tags => self::tags($options),
            RelationDictionary::Company => self::company($options),
            RelationDictionary::Locale => self::locale($options),
            RelationDictionary::Parent => self::parent($options),
            RelationDictionary::Template => self::template($options),
            RelationDictionary::Domain => self::domain($options),
            RelationDictionary::Tree => self::tree($options),
            RelationDictionary::Article => self::article($options),
            default => throw new \Exception('Unexpected match value'),
        };

    }
}
