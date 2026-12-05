# ADR-0011: Authorize admin writes through the named section

## Status

Accepted. Existing behavior recorded during the Admin comment audit.

## Context and decision

Two Admin Sections can configure the same model. Quick Edit must therefore name the section explicitly and match the model in the route; `AdminCrudRole` does not pick a section on the caller's behalf. An unknown or mismatched section is not found; lack of access to a known, matching section is forbidden.

`AdminStoreRole` uses the same authorization as opening the record form. A separate write shortcut previously allowed an admin to update a super user. Section access cannot override that target protection: only a super user may reach a super-user target through these checks.

## Consequences

The model name alone is insufficient for a Quick Edit request. Page and modal actions still have their own action checks, including separate duplication permissions.
