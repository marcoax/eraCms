window.App = function() {
  function handleScrollTo() {
    $(document).on("click", ".scroll-to", function(e) {
      e.preventDefault();
      App.scrollTo($(this).attr("href"));
    });
    if (window.location.hash) {
      App.scrollTo(window.location.hash);
    }
  }
  return {
    init: function() {
      handleScrollTo();
    },
    scrollTo: function(hash) {
      let margin_top = $("nav").outerHeight();
      let elem_top = $(hash).offset().top;
      $("html, body").stop().animate({
        "scrollTop": elem_top - margin_top
      }, 500);
    },
    initIsotope: function(gridItem, searchBarItem = null) {
      imagesLoaded("#widgets-masonry-item", function() {
        const elem = document.querySelector(".grid");
        const iso = new Isotope(elem, {
          itemSelector: gridItem,
          layoutMode: "masonry"
        });
        if (searchBarItem == null)
          return;
        const filtersElem = document.querySelector(searchBarItem);
        filtersElem.addEventListener("click", function(event) {
          event.preventDefault();
          if (event.target.tagName != "A") {
            return;
          }
          let filterValue = event.target.getAttribute("data-filter");
          iso.arrange({ filter: filterValue });
        });
        const menuBarGroups = document.querySelectorAll(".widgets-masonry-bar");
        for (let i = 0, len = menuBarGroups.length; i < len; i++) {
          const itemGroup = menuBarGroups[i];
          menuGroup(itemGroup);
        }
        function menuGroup(itemsGroup) {
          itemsGroup.addEventListener("click", function(event) {
            if (event.target.tagName != "A") {
              return;
            }
            itemsGroup.querySelector(".active").classList.remove("active");
            event.target.classList.add("active");
          });
        }
      });
    },
    initMasonry: function(gridItem) {
      imagesLoaded("#widgets-masonry-item", function() {
        const elem = document.querySelector(".grid");
        new Masonry(elem, {
          itemSelector: gridItem,
          percentPosition: true,
          columnWidth: ".grid-sizer"
        });
      });
    }
  };
}();
