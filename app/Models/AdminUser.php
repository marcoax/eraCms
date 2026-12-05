<?php

namespace App\Models;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\Decorators\DataTypeFactory;
use App\eraCms\Builders\AdminUserBuilder;
use App\eraCms\Domain\Admin\AdminAcl;
use App\eraCms\Domain\Admin\AdminApiTokens;
use App\eraCms\Domain\Admin\AdminUserPresenter;
use App\eraCms\Domain\Admin\Notifications\AdminResetPasswordNotification as AdminUserResetPasswordNotification;
use App\eraCms\Permission\EraEntrustUserTrait;
use App\eraCms\Tools\ValueObject\Form\CheckBoxObject;
use App\eraCms\Tools\ValueObject\Form\EmailObject;
use App\eraCms\Tools\ValueObject\Form\InputObject;
use App\eraCms\Tools\ValueObject\Form\PasswordObject;
use App\eraCms\Tools\ValueObject\Form\RelationObject;
use Database\Factories\AdminUserFactory;
use Illuminate\Auth\Authenticatable;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Notifications\Notifiable;

/**
 * The accessor lives in AdminUserPresenter; Larastan does not read Attribute
 * accessors off a trait.
 *
 * @property-read string $full_name
 */
#[UseEloquentBuilder(AdminUserBuilder::class)]
#[UseFactory(AdminUserFactory::class)]
class AdminUser extends Model implements AuthenticatableContract, CanResetPasswordContract, HasFieldSpec
{
    use AdminAcl;
    use AdminApiTokens;
    use AdminUserPresenter;
    use Authenticatable, CanResetPassword;
    use EraEntrustUserTrait;
    use HasFactory;
    use Notifiable;

    protected string $role_user_table = 'adminuser_role';

    protected string $user_foreign_key = 'adminuser_id';

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'adminusers';

    protected $fillable = ['first_name', 'last_name', 'email', 'password', 'is_active', 'locale'];

    /**
     * The attributes excluded from the model's JSON form.
     *
     * @var array<int, string>
     */
    protected $hidden = ['password', 'remember_token'];

    protected array $fieldspec = [];

    public function setPasswordAttribute(?string $password): void
    {
        if ($password != '') {
            $this->attributes['password'] = bcrypt($password);
        }
    }

    public function saveRoles($roles): void
    {
        if (! empty($roles)) {
            $this->roles()->sync($roles);
        } else {
            $this->roles()->detach();
        }
    }

    /*
    |--------------------------------------------------------------------------
    |  RELATIONS
    |--------------------------------------------------------------------------
    */
    public function locales(): BelongsTo
    {
        return $this->belongsTo(Domain::class, 'locale', 'value');
    }

    /*
    |--------------------------------------------------------------------------
    |  Fieldspec for admin form
    |--------------------------------------------------------------------------
    */
    public function getFieldSpec(): array
    {
        $fieldSpec = new DataTypeFactory(fieldspec: $this->fieldspec)
            ->addId()
            ->addStartItem('first_name', new InputObject(required: true))
            ->addStopItem('last_name', new InputObject(required: true))
            ->add('role', dataType : RelationObject::fromArray(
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
            ->add('email', new EmailObject)
            ->add('locale', RelationObject::locale())
            ->add('password', new PasswordObject(required : ! $this->id, show_confirm: true))
            ->add('is_active', new CheckBoxObject);

        $apiTokensField = $this->apiTokensField();
        if ($apiTokensField !== null) {
            $fieldSpec->add('api_tokens', $apiTokensField);
        }

        return $fieldSpec->get();
    }

    /*
    |--------------------------------------------------------------------------
    | NOTIFIABLE OVERRIDE THE SENDPASSWORDRESETNOTIFICATION
    |--------------------------------------------------------------------------
    |
    */

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new AdminUserResetPasswordNotification($token));
    }
}
