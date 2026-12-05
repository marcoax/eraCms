import { beforeEach, describe, expect, it } from "vitest";
import { initHomeHeader } from "./homeHeader";

/**
 * Mirrors the home page: the Slide or Fullscreen bar carries `home`, and lies
 * transparent over the hero until the page scrolls.
 */
function renderBar(barClass) {
  document.body.innerHTML = `<nav id="main-bar" class="${barClass}"></nav><main style="height: 3000px"></main>`;
}

function scrollTo(y) {
  window.scrollY = y;
  window.dispatchEvent(new Event("scroll"));
}

const bar = () => document.getElementById("main-bar");

beforeEach(() => {
  window.scrollY = 0;
});

describe("the home bar", () => {
  it("stays transparent at the top of the page", () => {
    renderBar("navbar site-header home");
    initHomeHeader();

    expect(bar().classList.contains("is-scrolled")).toBe(false);
  });

  it("turns solid once the page scrolls past the hero top", () => {
    renderBar("navbar site-header home");
    initHomeHeader();

    scrollTo(150);

    expect(bar().classList.contains("is-scrolled")).toBe(true);
  });

  it("turns transparent again back at the top", () => {
    renderBar("navbar site-header home");
    initHomeHeader();
    scrollTo(150);

    scrollTo(0);

    expect(bar().classList.contains("is-scrolled")).toBe(false);
  });

  it("starts solid when the page loads already scrolled", () => {
    renderBar("navbar site-header home");
    window.scrollY = 400;

    initHomeHeader();

    expect(bar().classList.contains("is-scrolled")).toBe(true);
  });
});

describe("any other page", () => {
  it("leaves the bar alone", () => {
    renderBar("navbar site-header");
    initHomeHeader();

    scrollTo(150);

    expect(bar().classList.contains("is-scrolled")).toBe(false);
  });
});
