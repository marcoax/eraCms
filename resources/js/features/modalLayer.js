/**
 * Keyboard and screen reader handling shared by the menus that cover the page
 * (slide drawer, fullscreen overlay): while open, the rest of the page is inert
 * and Tab cycles through what the layer actually renders.
 */

const FOCUSABLE =
  'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

/**
 * Whether a Tab press may land on the element, asking the browser what the
 * stylesheet actually renders: a sub-menu collapsed with `.hidden` is out, a
 * list carrying `.hidden lg:flex` is in from `lg` up, an `md:hidden` link is
 * out from `md` up. Browsers without `checkVisibility()` fall back to the state
 * the markup declares, which is enough to tell a collapsed sub-menu from an
 * open one.
 */
function isReachable(element) {
  return typeof element.checkVisibility === "function"
    ? element.checkVisibility()
    : element.closest("[hidden], .hidden") === null;
}

/**
 * @param {HTMLElement} layer the element that covers the page while open
 */
export function createModalLayer(layer) {
  // Elements this layer marked inert, so a release only clears its own marks.
  let madeInert = [];

  return {
    /**
     * Walks from the layer up to the body, marking what sits beside it at
     * every level: content outside `#app` (the Ken Burns slider) is just as
     * unreachable behind the layer as the page content is.
     */
    hideTheRestOfThePage() {
      madeInert = [];

      for (
        let node = layer;
        node && node !== document.body && node.parentElement;
        node = node.parentElement
      ) {
        Array.from(node.parentElement.children)
          .filter(
            (sibling) => sibling !== node && !sibling.hasAttribute("inert"),
          )
          .forEach((sibling) => {
            sibling.setAttribute("inert", "");
            madeInert.push(sibling);
          });
      }
    },

    revealTheRestOfThePage() {
      madeInert.forEach((sibling) => sibling.removeAttribute("inert"));
      madeInert = [];
    },

    /**
     * Wraps a Tab press at either end of the layer's rendered focusable
     * elements, read on every press so expanding sub-menus count.
     *
     * @param {KeyboardEvent} event
     */
    keepTabInside(event) {
      const focusable = Array.from(layer.querySelectorAll(FOCUSABLE)).filter(
        isReachable,
      );
      const edge = event.shiftKey
        ? focusable[0]
        : focusable[focusable.length - 1];

      if (document.activeElement !== edge) {
        return;
      }

      event.preventDefault();
      (event.shiftKey ? focusable[focusable.length - 1] : focusable[0]).focus();
    },
  };
}
