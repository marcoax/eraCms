<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Guards the single definition of the Password Policy.
 *
 * The policy previously existed twice — Password::defaults() and a config regex —
 * and nothing detected the divergence. These tests are that detector.
 */
class PasswordPolicyComplianceTest extends TestCase
{
    private const PASSWORD_RULE_PATTERN = '/Validation\\\\Rules\\\\Password|Password::(defaults|min)\s*\(|[\'"]password[\'"]\s*=>\s*[\'"][^\'"]*(?:min:\d+|regex:|confirmed)/';

    /**
     * Files allowed to build a Password rule directly.
     *
     * @var list<string>
     */
    private const ALLOWED = [
        'eraCms/Tools/PasswordRules.php',
        'eraCms/Providers/SystemServiceProvider.php',
    ];

    /**
     * @return \Generator<string, string>
     */
    private function phpFiles(string $path): \Generator
    {
        $root = realpath(__DIR__.'/../../'.$path);

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($files as $file) {
            if ($file->getExtension() === 'php') {
                yield str_replace($root.'/', '', $file->getPathname()) => $file->getPathname();
            }
        }
    }

    #[Test]
    public function no_password_rule_is_built_outside_password_rules(): void
    {
        $violations = [];

        foreach (['app', 'resources/views'] as $path) {
            foreach ($this->phpFiles($path) as $relative => $absolute) {
                if (in_array($relative, self::ALLOWED, true)) {
                    continue;
                }

                if (preg_match(self::PASSWORD_RULE_PATTERN, file_get_contents($absolute))) {
                    $violations[] = $path.'/'.$relative;
                }
            }
        }

        $this->assertEmpty(
            $violations,
            'Password rules built outside PasswordRules (use PasswordRules::required()/optional()/browserRules()): '.implode(', ', $violations)
        );
    }

    #[Test]
    public function string_based_password_rules_are_detected(): void
    {
        $this->assertMatchesRegularExpression(
            self::PASSWORD_RULE_PATTERN,
            "'password' => 'sometimes|required|string|min:6'"
        );
    }

    #[Test]
    public function the_retired_password_regex_is_referenced_nowhere(): void
    {
        $violations = [];

        foreach (['app', 'config', 'tests'] as $path) {
            foreach ($this->phpFiles($path) as $relative => $absolute) {
                if (str_ends_with($absolute, 'PasswordPolicyComplianceTest.php')) {
                    continue;
                }

                if (str_contains(file_get_contents($absolute), 'password_regex')) {
                    $violations[] = $path.'/'.$relative;
                }
            }
        }

        $this->assertEmpty(
            $violations,
            'password_regex was retired but is still referenced in: '.implode(', ', $violations)
        );
    }

    /**
     * The message takes :min, so reaching for the translation key directly
     * renders the literal placeholder to the user. Only PasswordRules may.
     */
    #[Test]
    public function the_policy_message_is_only_built_by_password_rules(): void
    {
        $violations = [];

        foreach (['app', 'resources/views'] as $path) {
            foreach ($this->phpFiles($path) as $relative => $absolute) {
                if ($relative === 'eraCms/Tools/PasswordRules.php') {
                    continue;
                }

                if (str_contains(file_get_contents($absolute), 'website.message.password')) {
                    $violations[] = $path.'/'.$relative;
                }
            }
        }

        $this->assertEmpty(
            $violations,
            'The Password Policy message must come from PasswordRules::message(): '.implode(', ', $violations)
        );
    }
}
