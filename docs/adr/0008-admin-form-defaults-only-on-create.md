# ADR-0008: Apply admin form defaults only to new records

## Status

Accepted. Existing behavior recorded during the Admin comment audit.

## Context and decision

`AdminForm::renderField()` applies the field spec's `default_value` only to unsaved records. Components render the value supplied to them; they do not supply a fallback for an empty persisted value.

## Consequences

A blank date on an existing record stays blank when an operator saves an unrelated change. A rendering fallback previously substituted today's date and caused unintended writes.
