---
paths:
  - '**'
---

# General 2

## Consolidate workflow reviews already included by skills
When composing engineering workflows, inspect the selected skills' invoked phases and count each activity once. mattpocock/implement already includes TDD and code review: present these inside implementation, not as additional numbered workflow steps. Default to one consolidated review covering standards, specification, authorization and relevant regression risks. Propose additional separate review passes only with a concrete, non-overlapping purpose and explicit maintainer approval.

## Comments explain non-obvious reasoning
Outside `app/eraCms/Admin/**` (see `.ai/rules/era-cms-admin.md`), keep prose comments only when they explain complex logic, a non-obvious constraint, a workaround, or reasoning an agent cannot readily infer from the code. Remove comments that merely paraphrase names, signatures, or nearby operations. Keep useful PHPDoc type information (generics, array shapes, tooling annotations), and keep retained explanations accurate and concise. Keep external references (issue numbers, upstream bug links). When a comment only compensates for unclear code, rename or extract a method instead of just deleting it. In a cleanup pass, re-read the diff for removed comments that looked obvious but recorded a constraint.
