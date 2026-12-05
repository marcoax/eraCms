<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Admin\Dictionary\GenderType;
use App\eraCms\Domain\Admin\AdminAcl;
use App\eraCms\Domain\Company\HasCompany;
use App\eraCms\Domain\Store\Wishlist\HasWishlist;
use App\eraCms\Domain\User\Notifications\UserResetPasswordNotification;
use App\eraCms\Domain\User\UserPresenter;
use App\eraCms\Permission\EraEntrustUserTrait;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\EmailObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\PasswordObject;
use App\eraCms\Tools\ValueObject\Form\RelationObject;
use App\eraCms\Tools\ValueObject\Form\SelectObject;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

/**
 * Larastan reads model property types from the column types, and a `date`
 * column is a string there. This says what `casts()` already does.
 *
 * @property Carbon|null $dob
 */
#[UseFactory(UserFactory::class)]
class User extends Authenticatable implements HasFieldSpec
{
    use AdminAcl;
    use EraEntrustUserTrait;
    use HasApiTokens;
    use HasCompany, HasWishlist;
    use HasFactory;
    use Notifiable;
    use UserPresenter;

    protected string $role_user_table = 'role_user';

    protected string $user_foreign_key = 'user_id';

    protected $fillable = [
        'firstname',
        'lastname',
        'company_name',
        'company_code',
        'email',
        'password',
        'gender',
        'list_code',
        'is_active',
        'is_guest',
        'dob',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected array $fieldspec = [];

    /**
     * @return array{dob: 'date'}
     */
    protected function casts(): array
    {
        return [
            'dob' => 'date',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    |  RELATION
    |--------------------------------------------------------------------------
    */

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<Cart, $this> */
    public function carts(): HasMany
    {
        return $this->hasMany(Cart::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function identities(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function saveRoles($roles): void
    {
        if (! empty($roles)) {
            $this->roles()->sync($roles);
        } else {
            $this->roles()->detach();
        }
    }

    public function setPasswordAttribute($password): void
    {
        if ($password != '') {
            $this->attributes['password'] = bcrypt($password);
        }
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
            ->addStartItem('firstname', new InputObject(required: true, label: __('website.name')))
            ->addStopItem('lastname', new InputObject(required: true, label: __('website.lastname')))
            ->addStartItem('company_code', new InputObject(label: __('website.company_code')))
            ->addStopItem('company_name', new InputObject)
            ->add('email', new EmailObject)
            ->add('role', RelationObject::fromArray(
                model: Role::class,
                options: [
                    'relation_name' => 'roles',
                    'foreign_key' => 'id',
                    'label_key' => 'display_name',
                    'required' => true,
                    'hidden' => $this->hideEditRole(),
                    'whereRaw' => ($this->isSu()) ? '' : 'name != "su"',
                    'multiple' => 1,
                    'validation' => 'required',
                    'roles' => ['su', 'admin'],
                ]))
            ->add(key: 'gender', dataType: new SelectObject(select_data: GenderType::toArray()))
            ->add('list_code', new InputObject)
            ->add('password', new PasswordObject(required: ! $this->id))
            ->add('is_active', new CheckBoxObject)
            ->get();

    }

    /**
     * create a new  user.
     *
     * @return mixed
     */
    public static function register(array $data)
    {
        $user = static::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        // event(new UserRegistered($user));

        return $user;
    }

    /*
    |--------------------------------------------------------------------------
    | NOTIFIABLE OVERRIDE THE SEND PASSWORD RESET NOTIFICATION
    |--------------------------------------------------------------------------
    |
    */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new UserResetPasswordNotification($token));
    }

    /**
     * This method is used to check whether the user is active or not.
     */
    public function isActive(): bool
    {
        return $this->is_active == 1;
    }
}
