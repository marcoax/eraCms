---
paths:
  - 'phpstan*.neon'
  - 'app/**'
---

# General

## Regenerate the PHPStan baseline cold, never hand-edit it
Regenerate the baseline in the same commit when:

- a file is added or deleted — PHPStan re-attributes errors raised inside a trait between the trait and the classes that use it, so files the commit never touched fail with `ignore.unmatched`;
- an annotation or type (`@mixin`, `@property`, a declared type) makes errors disappear — their baseline entries stop matching;
- a class is moved or renamed — run `composer dump-autoload` first, or PHPStan reports `class.notFound` for a class that exists.

Procedure: `composer analyse:baseline` — it clears the result cache, regenerates, clears again and verifies with `composer analyse`. Never remove entries with `sed` or a script. A warm local cache reports fewer errors than CI, which always starts cold. Hand-edited paths flip again on the next commit.
