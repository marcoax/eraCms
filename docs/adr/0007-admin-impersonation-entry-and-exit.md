# ADR-0007: Resolve impersonation entry and exit in their own identity contexts

## Status

Accepted. Existing behavior recorded during the Admin comment audit.

## Context and decision

`AdminImpersonateController` sends an operator who borrows a front-end user's identity to the localized, named dashboard route. An admin request carries no front-end locale segment, so generating the route without localization would omit the prefix the front end redirects to.

Stopping requires an active impersonation, not a role on the current identity. A role check at that point would examine the borrowed identity and could prevent the operator from returning to their own session.

## Consequences

Front-end entry does not rely on a second redirect to localize the path. Exit remains available while borrowing an identity that lacks the operator's roles, but is refused when no impersonation is active.
