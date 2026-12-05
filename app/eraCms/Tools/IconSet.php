<?php

namespace App\eraCms\Tools;

/**
 * Holds the surface the current request renders for, so icons resolve their set
 * from the admin configuration instead of the website one.
 *
 * The surface is declared, never deduced: nothing here inspects the route or the
 * request. Outside an admin request — website, queue, console — it stays website.
 */
class IconSet
{
    private bool $admin = false;

    public function useAdmin(): void
    {
        $this->admin = true;
    }

    public function current(): string
    {
        return (string) config($this->admin
            ? 'eraCms.admin.option.icons'
            : 'eraCms.website.option.icons');
    }
}
