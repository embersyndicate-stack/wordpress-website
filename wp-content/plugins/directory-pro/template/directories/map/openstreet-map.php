<script src="https://unpkg.com/leaflet@1.8.0/dist/leaflet.js"
   integrity="sha512-BB3hKbKWOc9Ez/TAwyWxNXeoV9c1v6FIeYiBieIWkpLjauysF18NzgR1MBNBXf8/KABdlkX68nAhlwcDFLGPCQ=="
   crossorigin=""></script>

<?php
wp_enqueue_script('leaflet-markercluster', wp_iv_directories_URLPATH . 'admin/files/js/leaflet.markercluster.js');
wp_enqueue_style('leaflet', wp_iv_directories_URLPATH . 'admin/files/css/leaflet.css');

	$top_image =( isset($active_archive_fields['image'])?'yes':'no' );
	
	$dirpro_infobox_image=get_option('dirpro_infobox_image');	
	if($dirpro_infobox_image==""){$dirpro_infobox_image=$top_image;}	
	if($dirpro_infobox_image=='yes'){
		$top_image='yes';	
	}
	$dirpro_infobox_title=get_option('dirpro_infobox_title');	
	if($dirpro_infobox_title==""){$dirpro_infobox_title='yes';}	
	$dirpro_infobox_location=get_option('dirpro_infobox_location');	
	if($dirpro_infobox_location==""){$dirpro_infobox_location='yes';}	
	$dirpro_infobox_direction=get_option('dirpro_infobox_direction');	
	if($dirpro_infobox_direction==""){$dirpro_infobox_direction='yes';}	
	$dirpro_infobox_linkdetail=get_option('dirpro_infobox_linkdetail');	
	if($dirpro_infobox_linkdetail==""){$dirpro_infobox_linkdetail='yes';}	
	
	 $dirpro_forcelocation=get_option('dirpro_forcelocation');	
	if($dirpro_forcelocation=='forcelocation'){
		$ins_lat=get_option('dirpro_defaultlatitude');
		$ins_lng=get_option('dirpro_defaultlongitude');
	}	

	wp_enqueue_style('dirpro-openstreet', wp_iv_directories_URLPATH . 'admin/files/css/openstreet-map.css');	
	wp_enqueue_script('dirpro-openstreet-map', wp_iv_directories_URLPATH . 'admin/files/js/openstreet-map.js');
	wp_localize_script('dirpro-openstreet-map', 'dirpro_map_data', array(
	'ajaxurl' 			=> admin_url( 'admin-ajax.php' ),
	'loading_image'		=> '<img src="'.wp_iv_directories_URLPATH.'admin/files/images/loader.gif">',
	'current_user_id'	=>get_current_user_id(),
	'Please_login'=>esc_html__('Please login', 'dirpro' ),
	'Add_to_Favorites'=>esc_html__('Add to Favorites', 'dirpro' ),
	'direction_text'=>esc_html__('Direction', 'dirpro' ),
	'marker_icon'=> '',
	'top_image'=> $top_image,
	'infotitle'=>$dirpro_infobox_title,
	'infolocation'=>$dirpro_infobox_location,
	'indirection'=>$dirpro_infobox_direction,
	'infolinkdetail'=> $dirpro_infobox_linkdetail,
	'ins_lat'=> $ins_lat,
	'ins_lng'=> $ins_lng,
	'dir_map_zoom'=>$dir_map_zoom,
	'dirs_json'=>$dirs_json_map,
	
	'ep_dirpro_URLPATH'=>wp_iv_directories_URLPATH,
	) );

?>

  