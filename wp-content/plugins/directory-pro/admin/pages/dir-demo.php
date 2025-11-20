<?php			
global $current_user;
$ii=1;
$directory_url=get_option('_iv_directory_url');					
if($directory_url==""){$directory_url='directories';}
			
?>	
	<div class="row">
		<div class="col-md-12 ">
            <div class="panel panel-info">                
                <div class="panel-body">
						
							<div class="progress">
							  <div id="dynamic" class=" progress-bar progress-bar-success progress-bar-striped active " role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" style="width: 0%">
								<span id="current-progress"></span>
							  </div>
							</div>
						
						<div class="row">
						<div class="col-md-4"></div>
							<div class="col-md-4 " id="cptlink12" style="display: none;"> <a  class="btn btn-info " href="<?php echo get_post_type_archive_link( $directory_url) ; ?>" target="_blank"><?php esc_html_e('View All Listing','ivdirectories');?>  </a>
							</div>
						<div class="col-md-4"></div>	
						</div>	
						<div class="row" id="importbutton">						
							<div class="col-md-12 "> 
							<center>
							<button type="button" onclick="return  iv_import_medo();" class="btn btn-success"><?php esc_html_e('Import Demo Listing','ivdirectories');?> </button>
							</center>
							</div>
						</div>
						
						
						
						<script>							
						 var current_progress = 0;	
						function iv_import_medo(){
									 var interval = setInterval(function() {
										  current_progress += 10;
										  jQuery("#dynamic")
										  .css("width", current_progress + "%")
										  .attr("aria-valuenow", current_progress)
										  .text(current_progress + "% Complete");
										  if (current_progress >= 90)
											  clearInterval(interval);
									  }, 1000);
							
							var search_params={
									"action"  : "iv_directories_import_data",
									"_wpnonce": '<?php echo wp_create_nonce("demo-import"); ?>',
									 
								};
								jQuery.ajax({					
									url : ajaxurl,					 
									dataType : "json",
									type : "post",
									data : search_params,
									success : function(response){
										
										  current_progress = 90;
										  jQuery("#dynamic")
										  .css("width", current_progress + "%")
										  .attr("aria-valuenow", current_progress)
										  .text(current_progress + "% Complete");
										  jQuery('#cptlink12').show(1000);
										  jQuery('#importbutton').hide(500); 
									}
								})

							}
						</script>	
							
							
                </div>
           
		   </div>
        </div>
		
		

	<div class="col-md-12 ">
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h3><?php esc_html_e('Home Page Content','ivdirectories');?></h3>  
						<small><?php esc_html_e('Create a full width page and paste the code','ivdirectories');?> </small>
						<p><a class="btn btn-info btn-xs" href="<?php echo  wp_iv_directories_URLPATH; ?>assets/directory-pro-slider.zip" download ><?php esc_html_e('Download & import the top Revolution Slider','ivdirectories');?>  </a> </p>
						
                </div>
                <div class="panel-body">
                    <div class="tab-content">
                       <code>
					    [rev_slider alias="directory-pro-slider"][/rev_slider]  

						&nbsp;
						<h2 style="text-align: center;">Recent Listing</h2>
						&nbsp;
						<p style="text-align: center;">[listing_carousel post_limit="10"]</p>

						<h2 style="text-align: center;">Listing in New York</h2>
						&nbsp;
						<p style="text-align: center;">[listing_filter  post_limit="3"]</p>

						<h2 style="text-align: center;">Find a Listing That Fits Your Comfort</h2>
						<p style="text-align: center;">[directorypro_categories slugs="hotel,food" post_limit="3"]</p>

						<h2 style="text-align: center;">Browse Listings in these Cities</h2>						
						<p style="text-align: center;">[listing_locations]</p>
						
						<h2 style="text-align: center;">Pricing Table</h2>						
						<p style="text-align: center;">[iv_directories_price_table]</p>
												
                       </code>
                    </div>
                </div>
            </div>
        </div>
		
		
	</div>



			
		

