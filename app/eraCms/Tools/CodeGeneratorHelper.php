<?php

namespace App\eraCms\Tools;

use Random\RandomException;

class CodeGeneratorHelper
{
    public const int DEFAULT_LENGTH = 10;

    public const int MAX_ATTEMPTS = 100;

    private const string LOWERCASE = 'abcdefghijklmnopqrstuvwxyz';

    private const string UPPERCASE = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    private const string NUMBERS = '0123456789';

    private const string SPECIALS = '!?$*#^-_~()[]{}.,:;<>&%@';

    /**
     * @param  array<string, mixed>  $recipe
     *
     * @throws \InvalidArgumentException when the length cannot hold one character per required class
     * @throws \RuntimeException when no free token is drawn within MAX_ATTEMPTS
     * @throws RandomException when the random source fails
     */
    public function handleGenerator(array $recipe, ?string $prefix = ''): string
    {
        $classes = $this->characterClasses((string) data_get($recipe, 'type'));
        $length = (int) data_get($recipe, 'length', self::DEFAULT_LENGTH);

        if ($length < count($classes)) {
            throw new \InvalidArgumentException(
                'Error, a length of '.$length.' cannot hold the '.count($classes).' character classes the recipe requires.'
            );
        }

        $usePrefix = (bool) data_get($recipe, 'usePrefix');
        $unique = (bool) data_get($recipe, 'unique');

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $token = $this->generateToken($classes, $length);
            $token = $usePrefix ? $prefix.$token : $token;

            if (! $unique || ! $this->isTaken($recipe, $token)) {
                return $token;
            }
        }

        throw new \RuntimeException('Error, unable to generate a unique code after '.self::MAX_ATTEMPTS.' attempts.');
    }

    /**
     * The character classes a code of the given type is drawn from, one entry per class.
     *
     * An unknown type yields digits and uppercase letters.
     *
     * @return list<string>
     */
    private function characterClasses(string $type): array
    {
        return match ($type) {
            'number' => [self::NUMBERS],
            'alpha_num' => [self::NUMBERS, self::UPPERCASE, self::LOWERCASE],
            'alpha_num_uppercase' => [self::NUMBERS, self::UPPERCASE],
            'string' => [self::UPPERCASE, self::LOWERCASE],
            'string_uppercase' => [self::UPPERCASE],
            'password' => [self::NUMBERS, self::UPPERCASE, self::LOWERCASE, self::SPECIALS],
            default => [self::NUMBERS, self::UPPERCASE],
        };
    }

    /**
     * A token holding one character of every required class, filled up to the length.
     *
     * @param  list<string>  $classes
     *
     * @throws RandomException
     */
    private function generateToken(array $classes, int $length): string
    {
        $dictionary = implode('', $classes);

        $token = '';

        foreach ($classes as $class) {
            $token .= $class[random_int(0, strlen($class) - 1)];
        }

        for ($i = strlen($token); $i < $length; $i++) {
            $token .= $dictionary[random_int(0, strlen($dictionary) - 1)];
        }

        return $this->shuffleToken($token);
    }

    /**
     * @param  array<string, mixed>  $recipe
     */
    private function isTaken(array $recipe, string $token): bool
    {
        $model = getModelFromString((string) data_get($recipe, 'model'));

        return $model->newQuery()->where((string) data_get($recipe, 'field'), $token)->exists();
    }

    /**
     * @throws RandomException
     */
    private function shuffleToken(string $token): string
    {
        for ($i = strlen($token) - 1; $i > 0; $i--) {
            $swapIndex = random_int(0, $i);
            $character = $token[$i];
            $token[$i] = $token[$swapIndex];
            $token[$swapIndex] = $character;
        }

        return $token;
    }
}
