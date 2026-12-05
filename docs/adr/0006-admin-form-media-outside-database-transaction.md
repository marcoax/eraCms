# ADR-0006: Keep admin form media writes outside the database transaction

## Status

Accepted. Existing behavior recorded during the Admin comment audit.

## Context and decision

`AdminFormFieldsProcessor` stores form-destination uploads through `AdminMediaProcessor` before starting the database transaction. The transaction commits the record, relations and translations together. Putting the filesystem write inside it would not make the upload transactional: the database cannot roll back a file write.

## Consequences

A failed save can leave a newly uploaded file without a record reference. Cleanup of such files is not handled yet.
