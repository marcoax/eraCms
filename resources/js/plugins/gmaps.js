let marker;
let map;
let map_markers = [];

const gMap = {

	loadMap() {
		// var centerMap = new google.maps.LatLng(lat, long);
		let myOptions = {
			zoom: gmap_config.zoomLevel,
			// center: centerMap,
			mapTypeId: google.maps.MapTypeId.ROADMAP,
			styles: gmap_config.mapStyles
		};
		map = new google.maps.Map(document.getElementById(gmap_config.mapElement), myOptions);
		this.setMarkers(map, gmap_config.marker_config);
		let bikeLayer = new google.maps.BicyclingLayer();
		bikeLayer.setMap(map);
	},
	// end loadmap

	setMarkers(map, marker_config) {
		// Add markers to the map

		let curMarker = '';
		let bounds = new google.maps.LatLngBounds();
		for (let i = 0; i < marker_config.length; i++) {
			let sites = marker_config[i];
			let siteLatLng = new google.maps.LatLng(sites[1], sites[2]);
			marker = new google.maps.Marker({
				position: siteLatLng,
				map: map,
				animation: google.maps.Animation.DROP,
				icon: sites[3],
				title: sites[0],
				html: sites[4].replace(/\\/g, '')
			});
			map_markers.push(marker);

			let infowindow = new google.maps.InfoWindow({
				content: 'loading...'
			});
			google.maps.event.addListener(marker, 'click', function () {
				infowindow.setContent(this.html);
				infowindow.open(map, this);
			});
			bounds.extend(siteLatLng);

			if (marker_config.length == 1) {
				let zoomChangeBoundsListener = google.maps.event.addListenerOnce(map, 'bounds_changed', function () {
					if (map.getZoom()) {
						map.setZoom(gmap_config.zoomLevel);
					}
				});
				setTimeout(function () {
					google.maps.event.removeListener(zoomChangeBoundsListener);
				}, 2000);
			} else {
				map.fitBounds(bounds);
			}
		}

		if (curMarker != '') {
			let infowindow = new google.maps.InfoWindow({
				content: curMarker.html
			});

			infowindow.open(map, curMarker);
			map.panTo(curMarker.getPosition());
		}
		map.setCenter(marker.getPosition());
	},
	// end setMarkers

	myclick(i) {
		google.maps.event.trigger(map_markers[i], 'click');
		map.setCenter(map_markers[i].getPosition());
		map.setZoom(10);
	},
	init() {
		this.loadMap();
	},
	open(i) {
		this.myclick(i);
	}

};

export default gMap;
