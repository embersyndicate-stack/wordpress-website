<div id="map" class="map50"></div>
<?php	
$dir_map_api=get_option('epjbdir_map_api');	
if($dir_map_api==""){$dir_map_api='';}	
$dir_map_zoom=get_option('epjbdir_map_zoom');	
if($dir_map_zoom==""){$dir_map_zoom='7';}	
$dir_map_type=get_option('epjbdir_map_type');	
if($dir_map_type==""){$dir_map_type='OpenSteet';}

if($dir_map_type=='google-map'){
	include( wp_iv_directories_template. 'directories/map/google-map.php');

}else{  
	include( wp_iv_directories_template. 'directories/map/openstreet-map.php');
}

