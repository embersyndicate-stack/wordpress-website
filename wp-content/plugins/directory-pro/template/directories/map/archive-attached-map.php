<?php
$i=0;		
$dir_data_map =array();
$dirs_data_map_js =array();
$main_class = new wp_iv_directories;	
$listing_all_map =array();
$listing_all_map =$args;

if(!isset($map_pagging_data_for_grid_4)){
	$listing_all_map['posts_per_page']='9999999';
}

if(isset($search_arg['lng']) and $search_arg['lng']!=''){ 
	$the_query_map = new WP_GeoQuery( $listing_all_map );
	}else{  
	$the_query_map = new WP_Query( $listing_all_map );
}
	
if ( $the_query_map->have_posts() ) :
while ( $the_query_map->have_posts() ) : $the_query_map->the_post();
$id = get_the_ID();
$post_author_id= get_post_field( 'post_author', $id );		
	$feature_img='';
	if(has_post_thumbnail()){ 
		$feature_image = wp_get_attachment_image_src( get_post_thumbnail_id( $id ), 'large' );
		if($feature_image[0]!=""){
			$feature_img =$feature_image[0];
		}
		}else{ 
		$feature_img=$this->get_dirpro_listing_default_image();
	}
	$dir_data_map['title']=esc_html($post->post_title);
	$dir_data_map['dlink']=get_permalink($id);
	$currentlocation = $main_class->eplisting_get_locations_caching($id,$directory_url);
	$locations='';
	if(isset($currentlocation[0]->slug)){										
		foreach($currentlocation as $c){
			$locations = $locations .' '.$c->name;
		}	
	}	
	$dir_data_map['id']= $id;
	$dir_data_map['address']= $locations;										
	$dir_data_map['image']=  $feature_img;	
		
	$dir_data_map['locations']= $locations;								
	$dir_data_map['lat']=get_post_meta($id,'latitude',true);
	$dir_data_map['lng']=get_post_meta($id,'longitude',true);
	$dir_data_map['marker_icon']= $main_class->eplisting_get_categories_mapmarker($id,$directory_url);
	
	$ins_lat=get_post_meta($id,'latitude',true);
	$ins_lng=get_post_meta($id,'longitude',true);
	$cat_link='';$cat_name='';$cat_slug='';
	
	
	$current_date=time();

	array_push( $dirs_data_map_js, $dir_data_map );
	$i++;

endwhile;

$dirs_json_map = json_encode($dirs_data_map_js);

?>
<?php else :
$dirs_json=''; ?>			
<?php endif; ?>

<div id="map" class=" p-3 <?php echo ($map_position=='top'?'map-top-size':'right-map-size'); ?>"></div>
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

wp_reset_query();
?>