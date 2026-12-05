/**
 * On the home page the Slide and Fullscreen bars (`.navbar.home`) lie
 * transparent over the hero card; past the hero's top they turn solid
 * (`is-scrolled`), so the links stay readable over the page content.
 */

const SCROLL_THRESHOLD = 100;

export function initHomeHeader() {
  const bar = document.querySelector(".navbar.site-header.home");

  if (!bar) {
    return;
  }

  const update = () =>
    bar.classList.toggle("is-scrolled", window.scrollY > SCROLL_THRESHOLD);

  update();
  window.addEventListener("scroll", update, { passive: true });
}
