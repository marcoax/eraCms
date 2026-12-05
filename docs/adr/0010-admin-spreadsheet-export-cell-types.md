# ADR-0010: Neutralize formulas using each export format's cell model

## Status

Accepted. Existing behavior recorded during the Admin comment audit.

## Context and decision

CSV has no cell type, so `SafeCellValue::forCsv()` prefixes formula-like text with an apostrophe. XLSX can represent a string explicitly: `AdminListExporter::bindValue()` binds text as text, without changing its contents, and keeps numeric cells numeric.

## Consequences

CSV may add a character to exported text. XLSX preserves the original text without interpreting it as a spreadsheet formula.
