

/**
 *  MASONRY
 */
import Isotope from 'isotope-layout';
window.Isotope = Isotope ;
import Masonry from 'masonry-layout';
window.Masonry = Masonry;
import imagesLoaded from 'imagesloaded';
window.imagesLoaded = imagesLoaded;
/* init isotope SearchBar */
function initIsotope(gridItem,searchBarItem=null){
	// init Masonry
	imagesLoaded( '#widgets-masonry-item', function() {
		const elem = document.querySelector('.grid');
		const iso = new Isotope(elem, {
			// options
			itemSelector: gridItem,
			layoutMode: 'masonry'
		});

		if(searchBarItem==null) return;

		// bind filter button click
		const filtersElem = document.querySelector(searchBarItem);
		filtersElem.addEventListener( 'click', function( event ) {
			event.preventDefault();
			// only work with A
			if ( event.target.tagName!='A') {
				return;
			}
			let filterValue = event.target.getAttribute('data-filter');
			// use matching filter function
			iso.arrange({ filter: filterValue });
		});

		const menuBarGroups = document.querySelectorAll('.widgets-masonry-bar');
		for ( let i=0, len = menuBarGroups.length; i < len; i++ ) {
			const itemGroup = menuBarGroups[i];
			menuGroup( itemGroup );
		}

		function menuGroup( itemsGroup ) {
			itemsGroup.addEventListener( 'click', function( event ) {
				// only work with A
				if ( event.target.tagName!='A' ) {
					return;
				}
				itemsGroup.querySelector('.active').classList.remove('active');
				event.target.classList.add('active');
			});
		}

	});
}
/* init Masonry */
function initMasonry(gridItem){
	imagesLoaded( '#widgets-masonry-item', function() {
		// images have loaded
		const elem = document.querySelector('.grid');
		new Masonry(elem, {
			// options
			itemSelector: gridItem,
			percentPosition: true,
			columnWidth: '.grid-sizer'
		});
	});
}

export {initMasonry,initIsotope};