<?php

namespace App\Console\Commands\Support\Traits;

use Dotenv\Dotenv;
use Dotenv\Exception\ExceptionInterface as DotenvException;
use Illuminate\Support\Env;

trait DetectsDeclaredProduction
{
    /**
     * The server, the base .env and the loaded environment file can disagree: --env=local loads .env.local instead of .env, and a cached configuration loads none of them.
     */
    private function productionIsDeclared(): bool
    {
        if (Env::get('APP_ENV') === 'production') {
            return true;
        }

        $laravel = $this->getLaravel();
        $files = array_unique([$laravel->environmentPath().DIRECTORY_SEPARATOR.'.env', $laravel->environmentFilePath()]);

        foreach ($files as $file) {
            if ($this->declaredEnvironmentIn($file) === 'production') {
                return true;
            }
        }

        return false;
    }

    private function declaredEnvironmentIn(string $file): ?string
    {
        $contents = is_file($file) ? @file_get_contents($file) : false;

        if ($contents === false) {
            return null;
        }

        try {
            return $this->declaredEnvironmentOf($contents);
        } catch (DotenvException) {
            return null;
        }
    }

    /**
     * The APP_ENV that Laravel reads from the given environment file contents.
     *
     * @throws DotenvException when the contents are not a valid environment file
     */
    private function declaredEnvironmentOf(string $contents): ?string
    {
        $declared = Dotenv::parse($contents)['APP_ENV'] ?? null;

        // Env::get strips one pair of matching quotes left inside the parsed value.
        return $declared !== null && preg_match('/\A([\'"])(.*)\1\z/', $declared, $matches) ? $matches[2] : $declared;
    }
}
