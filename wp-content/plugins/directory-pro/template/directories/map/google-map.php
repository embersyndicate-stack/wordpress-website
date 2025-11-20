<script type='text/javascript' src='https://maps.googleapis.com/maps/api/js?libraries=places&key=<?php echo esc_html($dir_map_api);?>'></script>
<?php 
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

wp_enqueue_style('dirpro-single-google-map', wp_iv_directories_URLPATH . 'admin/files/css/single-google-map.css');	
wp_enqueue_script('markerclusterer',wp_iv_directories_URLPATH . 'admin/files/js/markerclusterer.js');	
wp_enqueue_script('dirpro-google-map', wp_iv_directories_URLPATH . 'admin/files/js/google-map.js');
	wp_localize_script('dirpro-google-map', 'dirpro_map_data', array(
	'ajaxurl' 			=> admin_url( 'admin-ajax.php' ),
	'loading_image'		=> '<img src="'.wp_iv_directories_URLPATH.'admin/files/images/loader.gif">',
	'current_user_id'	=>get_current_user_id(),
	'Please_login'=>esc_html__('Please login', 'dirpro' ),
	'Add_to_Favorites'=>esc_html__('Add to Favorites', 'dirpro' ),
	'direction_text'=>esc_html__('Direction', 'dirpro' ),
	'marker_icon'=> '',
	'ins_lat'=> $ins_lat,
	'top_image'=> $top_image,
	'infotitle'=>$dirpro_infobox_title,
	'infolocation'=>$dirpro_infobox_location,
	'indirection'=>$dirpro_infobox_direction,
	'infolinkdetail'=> $dirpro_infobox_linkdetail,
	'ins_lng'=> $ins_lng,
	'dir_map_zoom'=>$dir_map_zoom,
	'dirs_json'=>$dirs_json_map,
	
	'ep_dirpro_URLPATH'=>wp_iv_directories_URLPATH,
	) );
	
?>

 