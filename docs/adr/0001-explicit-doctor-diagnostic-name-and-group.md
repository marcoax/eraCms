# ADR-0001: Declare `$name` and `$group` explicitly on Doctor diagnostics

## Status

Accepted — 2025-06-09

## Context

`Laravel\Doctor\Diagnostic` derives `$name` and `$group` from the class basename when they are not declared (`Str::snake(class, ' ')->ucfirst()` and `Str::kebab(class)`). For `RouteListIsAvailable` the derived name is byte-identical to the declared one, so an architecture review proposed deleting the declaration as redundant.

## Decision

Diagnostics declare `$name` and `$group` explicitly even when they match the vendor-derived defaults.

## Consequences

- The public name of a diagnostic does not change silently if the class is renamed.
- Architecture reviews should not re-suggest deleting explicit `$name`/`$group` declarations as duplication.
