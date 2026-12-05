<?php

namespace Tests\Unit;

use App\eraCms\Admin\AdminToolComponent;
use App\eraCms\Admin\DashBoardComponent;
use App\eraCms\Admin\NavBarComponent;
use App\eraCms\Admin\NavigationBaseComponent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;

class AdminNavigationComponentComplianceTest extends TestCase
{
    /**
     * @return array<string, array{class-string}>
     */
    public static function navigationComponents(): array
    {
        return [
            'base' => [NavigationBaseComponent::class],
            'dashboard' => [DashBoardComponent::class],
            'navbar' => [NavBarComponent::class],
            'tools' => [AdminToolComponent::class],
        ];
    }

    /**
     * @param  class-string  $component
     */
    #[Test]
    #[DataProvider('navigationComponents')]
    public function methods_and_properties_declare_their_types(string $component): void
    {
        $untyped = [];

        foreach ($this->declaredMethods($component) as $method) {
            if (! $method->hasReturnType()) {
                $untyped[] = "{$component}::{$method->getName()}() return";
            }

            foreach ($method->getParameters() as $parameter) {
                if (! $parameter->hasType()) {
                    $untyped[] = "{$component}::{$method->getName()}(\${$parameter->getName()})";
                }
            }
        }

        foreach ($this->declaredProperties($component) as $property) {
            if (! $property->hasType()) {
                $untyped[] = "{$component}::\${$property->getName()}";
            }
        }

        $this->assertSame([], $untyped, 'Implicit contracts left in '.$component);
    }

    /**
     * @param  class-string  $component
     * @return list<ReflectionMethod>
     */
    private function declaredMethods(string $component): array
    {
        return array_values(array_filter(
            (new ReflectionClass($component))->getMethods(),
            fn (ReflectionMethod $method): bool => $method->getDeclaringClass()->getName() === $component
                && $method->getName() !== '__construct',
        ));
    }

    /**
     * @param  class-string  $component
     * @return list<ReflectionProperty>
     */
    private function declaredProperties(string $component): array
    {
        return array_values(array_filter(
            (new ReflectionClass($component))->getProperties(),
            fn (ReflectionProperty $property): bool => $property->getDeclaringClass()->getName() === $component,
        ));
    }
}
