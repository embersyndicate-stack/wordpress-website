
jQuery(document).ready(function($) {
  
		var dirs =JSON.parse(dirpro_map_data.dirs_json);
		var top_image = dirpro_map_data.top_image;
		var infotitle = dirpro_map_data.infotitle;
		var infolocation = dirpro_map_data.infolocation;
		var indirection = dirpro_map_data.indirection;
		var direction_text= dirpro_map_data.direction_text;
		var infolinkdetail= dirpro_map_data.infolinkdetail;
		
		var map = L.map('map').setView([dirpro_map_data.ins_lat, dirpro_map_data.ins_lng], dirpro_map_data.dir_map_zoom);
		
		var markers = L.markerClusterGroup();
		if(dirs!=''){
			for (i = 0; i < dirs.length; i++) {
				var listingIcon = L.icon({
					iconUrl: dirs[i].marker_icon,
					iconSize:     [50], // size of the icon					
					iconAnchor:   [22, 94], // point of the icon which will correspond to marker's location					
					popupAnchor:  [10, -76] // point from which the popup should open relative to the iconAnchor
				});
				var new_lat= dirs[i].lat ;
				var new_lng= dirs[i].lng  ;
				L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {}).addTo(map);
				
				
				var marker = L.marker(new L.LatLng(new_lat, new_lng), {icon: listingIcon});
				var title = dirs[i].title;
				
				var marker_html='<div class="bootstrap-wrapper card-map  ">'+(top_image=='yes'? '<img src="'+dirs[i].image+'" class="card-img-top-map">':'')+'<div class="card-body">'+(infolinkdetail=='yes'?'<a href="'+dirs[i].dlink +'">':'')+''+( infotitle=='yes'?'<h5 class="card-title">'+dirs[i].title+'</h5>':'')+''+(infolinkdetail=='yes'?'</a>':'')+''+( infolocation=='yes'?'<p class="card-text"><i class="fas fa-map-marker-alt mr-1"></i>'+dirs[i].locations+'</p>':'')+' '+( indirection=='yes'?'<p class="card-text-map"><a class="btn btn-outline-info btn-sm" href="https://www.google.com/maps/dir/?api=1&destination='+dirs[i].lat+','+dirs[i].lng+'"  target="_blank" >'+direction_text+'</a></p>':'')+'</div></div>';
				
				marker.bindPopup(marker_html).openPopup();				
				markers.addLayer(marker);
			}
		}	
		map.addLayer(markers);
		
		
		setTimeout(function(){				
		  
		jQuery(document).on("mouseover", ".listingdata-col", function(e) {
			var id=this.id; 
				
			
			for(var i = 0; i < dirs.length; i++){
				  if(dirs[i].id == id)
				  {
					var hicon =dirs[i].marker_icon;
					var hlat =dirs[i].lat;
					var hlng =dirs[i].lng;
					var himage =dirs[i].image;
					var hdlink =dirs[i].dlink;
					var htitle =dirs[i].title;
					var hlocations =dirs[i].locations;
					
					
				  }
			}
			
			
			var listingIcon = L.icon({
				iconUrl: hicon,
				iconSize:     [50], // size of the icon					
				iconAnchor:   [22, 94], // point of the icon which will correspond to marker's location					
				popupAnchor:  [10, -76] // point from which the popup should open relative to the iconAnchor
			});
			var hovermarker = L.marker(new L.LatLng(hlat, hlng ),  {icon: listingIcon});
			 map.addLayer(hovermarker);
			// for non fly  map.panTo(new L.LatLng(hlat, hlng));
			 map.flyTo([hlat, hlng], 15);
			
			var marker_html2='<div class="bootstrap-wrapper card-map  ">'+(top_image=='yes'? '<img src="'+himage+'" class="card-img-top-map">':'')+'<div class="card-body">'+(infolinkdetail=='yes'?'<a href="'+hdlink +'">':'')+''+( infotitle=='yes'?'<h5 class="card-title">'+htitle+'</h5>':'')+''+(infolinkdetail=='yes'?'</a>':'')+''+( infolocation=='yes'?'<p class="card-text"><i class="fas fa-map-marker-alt mr-1"></i>'+hlocations+'</p>':'')+' '+( indirection=='yes'?'<p class="card-text-map"><a class="btn btn-outline-info btn-sm" href="https://www.google.com/maps/dir/?api=1&destination='+hlat+','+hlng+'"  target="_blank" >'+direction_text+'</a></p>':'')+'</div></div>';
			hovermarker.bindPopup(marker_html2).openPopup();
			
			
			
		});
		
	  }, 1000);
		
	
	
});
