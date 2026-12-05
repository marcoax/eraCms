# ADR-0009: Treat one admin date-range bound as an exact day

## Status

Accepted. Existing behavior recorded during the Admin comment audit.

## Context and decision

`SearchFieldType::applyDateRange()` treats either bound on its own as an exact-day filter. This lets an operator find one day's records without entering the same date twice. With both bounds present, the filter includes both calendar dates, using the next day as the exclusive upper bound.

## Consequences

A blank bound does not mean an unbounded interval.
