<?php

namespace App\eraCms\Domain\Website;

/**
 * A part of the website an installation chooses to have or not, switched in
 * config/eraCms/capabilities.php (see GLOSSARY.md).
 */
enum Capability: string
{
    case ReservedArea = 'reserved-area';
    case Store = 'store';
    case Newsletter = 'newsletter';
    case ContactForm = 'contact-form';
    case UserApi = 'user-api';

    /**
     * The effective value: off whenever a required Capability is off, whatever its own switch says.
     */
    public function enabled(): bool
    {
        if (array_any($this->requires(), fn ($required) => ! $required->enabled())) {
            return false;
        }

        return $this->configured();
    }

    /**
     * The configured switch alone, true only for a real boolean true; enabled() is the value to act on.
     */
    public function configured(): bool
    {
        return config('eraCms.capabilities.'.$this->value) === true;
    }

    public function envKey(): string
    {
        return match ($this) {
            self::ReservedArea => 'ERACMS_RESERVED_AREA',
            self::Store => 'ERACMS_STORE_ENABLED',
            self::Newsletter => 'ERACMS_NEWSLETTER',
            self::ContactForm => 'ERACMS_CONTACT_FORM',
            self::UserApi => 'ERACMS_USER_API',
        };
    }

    public function question(): string
    {
        return match ($this) {
            self::ReservedArea => 'Enable the reserved area?',
            self::Store => 'Enable the store?',
            self::Newsletter => 'Enable the newsletter?',
            self::ContactForm => 'Enable the contact form?',
            self::UserApi => 'Enable the User API?',
        };
    }

    /**
     * @return list<Capability>
     */
    public function requires(): array
    {
        return match ($this) {
            self::Store => [self::ReservedArea],
            default => [],
        };
    }
}
