# ADR-0012: Project admin list data before sending it to Vue

## Status

Accepted. Existing behavior recorded during the Admin comment audit.

## Context and decision

`AdminListData` sends an explicit projection of authorized columns rather than serializing models or server-side section configuration. Standard text cells accept scalars and dates, not model or collection JSON. Server-rendered Blade extensions remain a separate cell kind.

Record IDs and numeric cell values are strings on the wire rather than JavaScript numbers. Pagination counters remain numbers.

## Consequences

When a standard text field resolves to a model or collection, the cell's `value` is `null`. If that column supplies the mobile title, the row's `label` can contain the object's string representation. The client must not infer the type of a record ID or numeric cell from its display value.
