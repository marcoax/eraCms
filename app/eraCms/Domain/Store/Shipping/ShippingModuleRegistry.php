<?php

namespace App\eraCms\Domain\Store\Shipping;

use App\eraCms\Domain\Store\Contracts\ShippingRate;

/**
 * The shipping modules a ShipmentMethod can use, by stable id. A project adds its own with register() from a service provider.
 */
class ShippingModuleRegistry
{
    /** @var array<string, array{label: string, module: class-string<ShippingRate>|ShippingRate}> */
    private array $modules = [
        'standard' => ['label' => 'Standard', 'module' => StandardShippingRate::class],
    ];

    /**
     * @param  class-string<ShippingRate>|ShippingRate  $module
     */
    public function register(string $id, string $label, string|ShippingRate $module): void
    {
        $this->modules[$id] = ['label' => $label, 'module' => $module];
    }

    /**
     * @return array<string, string> module id => readable label
     */
    public function labels(): array
    {
        return array_map(fn (array $module): string => $module['label'], $this->modules);
    }

    public function module(string $id): ?ShippingRate
    {
        $module = $this->modules[$id]['module'] ?? null;

        return is_string($module) ? app($module) : $module;
    }
}
