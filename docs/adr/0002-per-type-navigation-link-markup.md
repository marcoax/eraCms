# ADR-0002: Give each Navigation Menu Type its own link markup family

## Status

Accepted — 2026-08-19

## Context

`HtmlMenu::getArticlesLinks()` renders the main navigation links and picks the views to
render them with based on the active Navigation Menu Type. Until now only the Fullscreen
Menu had its own family (`overlay_dropdown` / `overlay_item`, dispatched through
`HtmlOverlayMenu`); the Default Menu and the Slide Menu shared `dropdown` / `item` through
`HtmlItemMenu`.

That sharing broke once the Slide Menu had to hide its links behind the hamburger at every
viewport width. `dropdown.blade.php` encodes two different behaviours in one class list:
below `md` a sub-menu expands in place, from `md` up it becomes a floating panel
(`md:absolute md:w-56`). The Slide Menu needs the in-place expansion at all widths; the
Default Menu needs the floating panel. One file cannot serve both.

Two alternatives were rejected:

- **Strip the `md:` variants from the shared view.** Cheapest change, but it silently
  changes the Default Menu, a type that was not being modified.
- **Neutralise the `md:` variants with CSS scoped under `body.slide`.** No new files, but it
  requires out-specifying Tailwind utilities, so it leans on `!important` or long selectors
  and leaves the markup describing a layout the CSS then contradicts.

## Decision

Every Navigation Menu Type gets its own decorator and its own pair of link views.
`HtmlSlideMenu` with `slide_dropdown` / `slide_item` joins the two families that already
exist, and `getArticlesLinks()` dispatches to all three explicitly.

## Consequences

- The three decorators are near-identical: they differ only in the view names they resolve.
  This duplication is deliberate — it is what keeps each type's markup independent — and
  should not be refactored into a shared base with a configurable view prefix without
  revisiting this decision.
- Adding a Navigation Menu Type means a decorator, two views, a dispatch arm and a Blade
  layout. The cost is visible and mechanical rather than hidden in conditional CSS.
- No type's presentation can be changed by editing another type's markup, which is the
  failure mode this decision exists to prevent.
