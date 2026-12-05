# ADR-0004: One agent per AI feature behind a thin boundary

## Status

Accepted — 2026-11-04. Replaces the earlier dependency rule.

Amended by ADR-0005: `AiGenerator` also times and records every call.

## Context

The earlier rule made `App\eraCms\Tools\Ai\AiGenerator` the only class that depended on `Laravel\Ai`,
because the SDK was `0.x`. Every feature passed its instructions, schema, provider, model and
timeout to `generateStructured()` one by one, and a generic `StructuredPromptAgent` rebuilt
what the SDK already offers as a structured agent. `laravel/ai` is now `1.3.0`, and the SDK
reads provider, model and timeout from the agent's own `provider()`, `model()` and
`timeout()` methods: one agent class per feature is its idiom (`make:agent --structured`).

Rejected:

- **Keep the six-argument boundary over the SDK's anonymous structured agent.** Removes one
  class but keeps a signature that copies the agent's configuration.
- **Drop the boundary.** Every feature would translate the SDK exceptions itself.

## Decision

- Each AI feature has its own agent, `{Feature}Agent`, in the feature's folder
  (`Domain/Admin/SeoSuggestion/SeoSuggestionAgent` or
  `Console/Commands/Support/EraAiPlaygroundAgent`). Structured agents implement
  `Tools\Ai\StructuredAgent`; text agents implement `Tools\Ai\TextAgent` without a schema.
  Agents carry instructions and request settings. The playground keeps empty instructions,
  no tools or history, and receives the model selected for each prompt.
- `Tools\Ai\AiGenerator` keeps only what no agent can do: `hasCredentials()` and
  `generateStructured($agent, $prompt)` and `generateText($agent, $prompt)`, which turn
  `AiException|HttpClientException` into `AiGenerationFailedException` without the SDK
  exception in the chain. A safe `sdkErrorKind` preserves the short exception type without
  parsing messages or retaining SDK objects; existing structured diagnostic context is unchanged.
- Text generation returns `TextGenerationResult`: raw text, nullable effective model, input
  and output token counts. Callers handle model fallback and elapsed time; zero usage is valid.
  Structured generation continues to return the schema-decoded array.
- Only agent classes and `Tools\Ai` import `Laravel\Ai`. Callers depend on `AiGenerator`,
  and tests fake the feature's agent.
- No tools: an agent gets tools only when its feature must look up data the prompt cannot
  carry.

## Consequences

- A per-call model choice becomes an override of the agent's `model()`.
- `StructuredAgent` narrows `provider()` to one provider name, so it supports no failover
  lists. If a feature ever needs failover, `AiGenerationFailedException` must take the
  failing provider from the SDK.
