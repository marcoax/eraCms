window.App = (function () {

  function handleScrollTo() {
    document.addEventListener("click", function (e) {
      const target = e.target.closest(".scroll-to");
      if (target) {
        e.preventDefault();
        App.scrollTo(target.getAttribute("href"));
      }
    });

    if (window.location.hash) {
      App.scrollTo(window.location.hash);
    }
  }

  return {
    init: function () {
      handleScrollTo();
    },

    scrollTo: function(hash) {
      const nav = document.querySelector("nav");
      const marginTop = nav ? nav.offsetHeight : 0;
      const targetElem = document.querySelector(hash);

      if (targetElem) {
        var elemTop =
          targetElem.getBoundingClientRect().top + window.pageYOffset;

        window.scrollTo({
          top: elemTop - marginTop,
          behavior: "smooth",
        });
      }
    },
  };
})();
