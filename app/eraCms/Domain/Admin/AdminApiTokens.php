<?php

namespace App\eraCms\Domain\Admin;

use App\eraCms\Domain\Admin\Service\Impersonator;
use App\eraCms\Tools\ValueObject\Form\VueObject;
use App\Models\AdminUser;
use Laravel\Sanctum\HasApiTokens;

trait AdminApiTokens
{
    use HasApiTokens;

    /**
     * `tokenable` is polymorphic, so no foreign key removes the tokens with their operator.
     * `deleted`, not `deleting`: EraEntrustUserTrait's `deleting` listener returns true, which
     * halts that event before any later listener runs.
     */
    protected static function bootAdminApiTokens(): void
    {
        static::deleted(function (AdminUser $adminUser): void {
            $adminUser->tokens()->delete();
        });
    }

    /**
     * Whether the operator holds a role that allows API tokens: to generate them and to call the Admin API.
     * Nobody does while the Admin API is switched off: a token would have nothing to call.
     */
    public function canHoldApiTokens(): bool
    {
        return config('eraCms.api.routes.admin.enabled')
            && $this->hasRole(config('eraCms.api.routes.admin.token_roles', []));
    }

    /**
     * Tokens are generated only by the operator who will use them, never on someone else's behalf:
     * not during an impersonation either, where the token would outlive the borrowed identity.
     */
    public function canCreateApiTokensFor(AdminUser $owner): bool
    {
        return $this->is($owner) && $this->canHoldApiTokens() && ! app(Impersonator::class)->isImpersonating();
    }

    /**
     * Listing and revoking: the operator's own tokens, or any operator's for a super user.
     */
    public function canManageApiTokensOf(AdminUser $owner): bool
    {
        return ($this->is($owner) && $this->canHoldApiTokens()) || $this->hasRole('su');
    }

    /**
     * Profile and quick-edit forms are built from an unsaved model, so token URLs
     * carry `__adminUser__` until the modal opens a record. Keep `saved_record_only`
     * and `record_ids_only` restrictions so the field follows token ownership rules.
     *
     * @return array{context: string, label_css: string, saved_record_only: bool, record_ids_only: list<int|string>|null, ...}|null
     */
    private function apiTokensField(): ?array
    {
        $operator = auth_user('admin');

        if (! $operator instanceof AdminUser || ! $operator->canManageApiTokensOf($this->exists ? $this : $operator)) {
            return null;
        }

        $owner = '__adminUser__';

        $field = new VueObject(componentName: 'admin-api-tokens', cssClassElement: 'col-span-12', componentData: [
            'ownerId' => $this->exists ? $this->id : null,
            'docsUrl' => null,
            'urls' => [
                'index' => route('admin.api.api_tokens.index', $owner),
                'store' => route('admin.api.api_tokens.store', $owner),
                'destroyAll' => route('admin.api.api_tokens.destroy_all', $owner),
                'destroy' => route('admin.api.api_tokens.destroy', [$owner, '__token__']),
            ],
        ]);

        return [
            ...$field->toArray(),
            'context' => 'api_tokens',
            'label_css' => 'hidden',
            'saved_record_only' => true,
            'record_ids_only' => $operator->hasRole('su') ? null : [$operator->id],
        ];
    }
}
