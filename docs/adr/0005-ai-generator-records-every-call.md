# ADR-0005: AiGenerator records every call

## Status

Accepted — 2026-11-08. Amends ADR-0004.

## Context

ADR-0004 kept `Tools\Ai\AiGenerator` to "only what no agent can do" and left "model fallback
and elapsed time" to the callers. Nothing recorded the AI Generations: who asked, for which
section and locales, which model answered, the tokens it consumed, how long it took and
whether it failed. `generateStructured()` dropped model and usage, and only the playground
measured the elapsed time, for its own output.

Rejected:

- **Each feature logs its own calls.** Every new AI Feature would have to remember it, and a
  forgotten one leaves a hole in the log nobody notices.
- **Log from an SDK event listener.** The listener sees the SDK prompt, not the feature,
  section or locales, and it would also see the prompt, which is never kept.

## Decision

- `AiGenerator::generateText()` and `generateStructured()` time each call and write one
  `AiGeneration` row (`ai_generations`) whether it succeeds or fails. Their public signatures
  are unchanged.
- The row holds the admin user (null from the command line), the `AiFeature`, the section and
  the locales, the provider, the effective model (the response's, else the agent's `model()`),
  the input and output tokens, `success` or `failed` with the `sdkErrorKind`, the duration in
  milliseconds and the output: the decoded answer of a structured agent, `{"text": …}` for a
  text agent, null on failure. An undecodable answer (`[]`) and an `insufficient` verdict are
  successes. The prompt is never kept.
- `StructuredAgent` and `TextAgent` declare `model()`, `feature()`, `section()` and `locales()`.
  An agent that does not declare its context does not compile, so a new AI Feature reaches the
  log with no other code.
- A failed write is reported as a `RuntimeException` naming the exception class (and the
  SQLSTATE of a `QueryException`), never the original: its bindings hold the output. It never
  fails the generation.
- Generations from a local pool or a simulated driver do not go through `AiGenerator` and
  are not recorded.
- The `ai_generations` Admin Section shows the log read-only, to super users only.
  `read_only => true` in its section config makes the server refuse its write routes.

## Consequences

- One INSERT per AI call, never per item.
- The log grows without bound: rotation is out of scope until an installation needs it.
- Callers still format what they show; the playground keeps its own elapsed-time display.
- `ai_generations` is read-only by config (`read_only => true`): the server refuses its write
  routes, `su` included. Other sections are unaffected; general action authorization stays out
  of scope.
- A non-`su` admin is redirected to the admin home, like every su-only section.
