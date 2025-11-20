<?php
wp_enqueue_style('wp-iv_directories-style-13', wp_iv_directories_URLPATH . 'admin/files/css/form-wizard-style-1.css');
global $wpdb;

include('header.php');
?>
	
	

<div class="directory_pro-settings  mt-3"> 
	<div class="row">
		<div class="col-md-9 col-8">
			<h2 class="mb-3 titlesettings"><?php esc_html_e('Settings','directory_pro'); ?> <a title="Video Tutorial" href="<?php echo esc_url('https://www.youtube.com/playlist?list=PLLRcfoNnzUb6_TAN0w7_jtTQCyFw3xRfI');?>" target="_blank"><span class="dashicons dashicons-video-alt3 mt-1"></span>	</a></h2> 

		</div>
		<div class="col-md-3 col-4 text-right " id="admin-menu">
			<button class=" btn-border mb-2 " id="compose_adminmenu" ><span class="dashicons dashicons-menu-alt3"></span></button>
		</div>
	</div>
	

	<div class="directory_pro-settings-wrap row">	
		<div class="nav-tab-wrapper col-md-3" id="directory_pro-left-menu">	
			<a href="#" class=" nav-tab tablinks "  id="defaultOpen" onclick="directory_pro_tabopen(event, 'listing_publish')" >
			<span class="dashicons dashicons-admin-generic"></span> <?php esc_html_e('Listing Settings/Layout','directory_pro'); ?></a>
			
			<a href="#" class=" nav-tab tablinks "   onclick="directory_pro_tabopen(event, 'demo')" ><span class="dashicons dashicons-database-add"></span> <?php esc_html_e('Demo Data','directory_pro'); ?></a>
			<a href="#" class=" nav-tab tablinks "  onclick="directory_pro_tabopen(event, 'listing_search')" ><span class="dashicons dashicons-search"></span> <?php esc_html_e('Search Form Builder','directory_pro'); ?></a>
			
			<a href="#" class=" nav-tab tablinks "   onclick="directory_pro_tabopen(event, 'singlelistinglayout')" ><span class="dashicons dashicons-welcome-write-blog"></span> <?php esc_html_e('Single Listing Fields','directory_pro'); ?></a>	
			<a href="#" class=" nav-tab tablinks "   onclick="directory_pro_tabopen(event, 'map_setting')" ><span class="dashicons dashicons-location-alt"></span> <?php esc_html_e('Map','directory_pro'); ?></a>
		
			<a href="#" class=" nav-tab tablinks "  onclick="directory_pro_tabopen(event, 'my-account')" ><span class="dashicons dashicons-welcome-widgets-menus"></span> <?php esc_html_e('My Account Menu','directory_pro'); ?></a>	
			
			<a href="#" class=" nav-tab tablinks "  onclick="directory_pro_tabopen(event, 'listing-sections')" ><span class="dashicons dashicons-plus-alt2"></span>  <?php esc_html_e('Listing Data Sections','directory_pro'); ?></a>	
		
			<a href="#" class=" nav-tab tablinks "  onclick="directory_pro_tabopen(event, 'listingfields')" ><span class="dashicons dashicons-list-view"></span> <?php esc_html_e('Listing Custom Fields','directory_pro'); ?></a>
			
			<a href="#" class=" nav-tab tablinks "  onclick="directory_pro_tabopen(event, 'visibility')" ><span class="dashicons dashicons-excerpt-view"></span></span> <?php esc_html_e('Visibility Control','directory_pro'); ?></a>
			
			
			<a href="#" class=" nav-tab tablinks "   onclick="directory_pro_tabopen(event, 'csv')" ><span class="dashicons dashicons-database-import"></span> <?php esc_html_e('CSV Importer','directory_pro'); ?></a>		
			<a href="#" class="nav-tab tablinks"  onclick="directory_pro_tabopen(event, 'payment_gateways')" ><span class="dashicons dashicons-cart"></span> <?php esc_html_e('Payment Gateways','directory_pro'); ?></a>
			<a href="#" class="nav-tab tablinks"  onclick="directory_pro_tabopen(event, 'packages')" ><span class="dashicons dashicons-money-alt"></span> <?php esc_html_e('Packages','directory_pro'); ?></a>
			<a href="#" class="nav-tab tablinks"  onclick="directory_pro_tabopen(event, 'coupons')" ><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e('Coupons','directory_pro'); ?></a>
			<a href="#" class="nav-tab tablinks"  onclick="directory_pro_tabopen(event, 'terms-checkBox')" ><span class="dashicons dashicons-yes"></span> <?php esc_html_e('Terms CheckBox/Coupon','directory_pro'); ?></a>
			
			<a href="#" class=" nav-tab tablinks "  onclick="directory_pro_tabopen(event, 'email_template')" ><span class="dashicons dashicons-email"></span> <?php esc_html_e('Email Template','directory_pro'); ?></a>
			<a href="#" class=" nav-tab tablinks "   onclick="directory_pro_tabopen(event, 'pagesall')" ><span class="dashicons dashicons-admin-page"></span> <?php esc_html_e('Plugin Pages','directory_pro'); ?></a>				
			<a href="#" class="nav-tab tablinks" onclick="directory_pro_tabopen(event, 'mailchimp')" ><span class="dashicons dashicons-cart"></span> <?php esc_html_e('Mailchimp','directory_pro'); ?></a>
		
			<a href="#" class="nav-tab tablinks"  onclick="directory_pro_tabopen(event, 'user_settings')" ><span class="dashicons dashicons-admin-users"></span> <?php esc_html_e('Users','directory_pro'); ?></a>
			<a href="#" class="nav-tab tablinks"  onclick="directory_pro_tabopen(event, 'payment_history')"><span class="dashicons dashicons-money-alt"></span> <?php esc_html_e('Payment History','directory_pro'); ?></a>
			
			<a href="#" class="nav-tab tablinks"  onclick="directory_pro_tabopen(event, 'shortcodes')"><span class="dashicons dashicons-editor-help"></span> <?php esc_html_e('Useful Shortcode','directory_pro'); ?></a>
		</div> 
		<div class="metabox-holder col-md-9">
			
			<div id="demo" class="tabcontent group">				
					
					<table class="form-table"><thead><tr class="directory_pro-settings-field-type-sub_section"><th colspan="3" class="directory_pro-settings-sub-section-title"><label><?php esc_html_e('Demo Import ','directory_pro');?>  </label></th></tr></thead></table> 						
					<div class="top-20 "><p></p>
						<?php include (wp_iv_directories_DIR .'/admin/pages/dir-demo.php');?>		
					</div>
					
				
			</div>
			
			
			<div id="listing-sections" class="tabcontent group">		
				<div class="bootstrap-wrapper">
					<div class="container-fluid">
						<table class="form-table"><thead><tr class="directory_pro-settings-field-type-sub_section"><th colspan="3" class="directory_pro-settings-sub-section-title"><label><?php esc_html_e('Listing Data Sections ','directory_pro');?>  </label></th></tr></thead></table> 						
						<div class="top-20 "><p></p>
							<?php
								include('listing-sections.php');
							?>					
						</div>
					</div>
				</div>
			</div>
			
			<div id="csv" class="tabcontent group">		
				<div class="bootstrap-wrapper">
					<div class="container-fluid">
						<table class="form-table"><thead><tr class="directory_pro-settings-field-type-sub_section"><th colspan="3" class="directory_pro-settings-sub-section-title"><label><?php esc_html_e('Importing CSV Data ','directory_pro');?>  </label></th></tr></thead></table> 						
						<div class="top-20 "><p></p>
							<?php
								include('csv-import.php');
							?>					
						</div>
					</div>
				</div>
			</div>
			
			
				<div id="visibility" class="tabcontent group">	
				<div class="bootstrap-wrapper">
					<div class="container-fluid">
						<table class="form-table"><thead><tr class="directory_pro-settings-field-type-sub_section"><th colspan="3" class="directory_pro-settings-sub-section-title"><label><?php esc_html_e('Visibility Settings','directory_pro');?>  </label></th></tr></thead></table> 						
						<div class="top-20 "><p></p>				  
							<?php include (wp_iv_directories_DIR .'/admin/pages/visibility.php');?>
							
						</div>
					</div>
				</div>
			</div>
			
			<div id="user_settings" class="tabcontent group">	
				<div class="bootstrap-wrapper">
					<div class="container-fluid">
						<table class="form-table"><thead><tr class="directory_pro-settings-field-type-sub_section"><th colspan="3" class="directory_pro-settings-sub-section-title"><label><?php esc_html_e('Users Settings','directory_pro');?>  </label></th></tr></thead></table> 						
						<div class="top-20 "><p></p>				  
							<?php include (wp_iv_directories_DIR .'/admin/pages/user_directory_admin.php');?>
							
						</div>
					</div>
				</div>
			</div>
			<div id="terms-checkBox" class="tabcontent group">	
				<div class="bootstrap-wrapper">
					<div class="container-fluid">
						<table class="form-table"><thead><tr class="directory_pro-settings-field-type-sub_section"><th colspan="3" class="directory_pro-settings-sub-section-title"><label><?php esc_html_e('Terms CheckBox/Coupon','directory_pro');?>  </label></th></tr></thead></table> 						
						<div class="top-20 "><p></p>				  
							<?php include (wp_iv_directories_DIR .'/admin/pages/terms-checkBox.php');?>
							
						</div>
					</div>
				</div>
			</div>
			<div id="payment_history" class="tabcontent group">	
				<div class="bootstrap-wrapper">
					<div class="container-fluid">
						<table class="form-table"><thead><tr class="directory_pro-settings-field-type-sub_section"><th colspan="3" class="directory_pro-settings-sub-section-title"><label><?php esc_html_e('Payment History','directory_pro');?>  </label></th></tr></thead></table> 						
						<div class="top-20 "><p></p>				  
							<?php include (wp_iv_directories_DIR .'/admin/pages/payment-history.php');?>
							
						</div>
					</div>
				</div>
			</div>
			<div id="my-account" class="tabcontent group">	
				<div class="bootstrap-wrapper">
					<div class="container-fluid">
						<table class="form-table"><thead><tr class="directory_pro-settings-field-type-sub_section"><th colspan="3" class="directory_pro-settings-sub-section-title"><label><?php esc_html_e('My Account Menu ','directory_pro');?> <?php 
						$form_wizard=get_option('_iv_directories_profile_page');
					?>
					<a class="button button-primary btn-xs " href="<?php echo get_permalink( $form_wizard ); ?>" target="blank"><?php esc_html_e('View Page','ivdirectories');?> </a> </label></th></tr></thead></table> 						
						<div class="top-20 "><p></p>				  
							<?php include (wp_iv_directories_DIR .'/admin/pages/profile-fields.php');?>
							
						</div>
					</div>
				</div>
			</div>
			<div id="coupons" class="tabcontent group">	
				<div class="bootstrap-wrapper">
					<div class="container-fluid">
						<table class="form-table"><thead><tr class="directory_pro-settings-field-type-sub_section"><th colspan="3" class="directory_pro-settings-sub-section-title"><label><?php esc_html_e('Coupons ','directory_pro');?>  </label></th></tr></thead></table> 						
						<div class="top-20 "><p></p>				  
							<?php include (wp_iv_directories_DIR .'/admin/pages/all_coupons.php');?>
						</div>
					</div>
				</div>
			</div>
			<div id="mailchimp" class="tabcontent group">	
				<div class="bootstrap-wrapper">
					<div class="container-fluid">
						<table class="form-table"><thead><tr class="directory_pro-settings-field-type-sub_section"><th colspan="3" class="directory_pro-settings-sub-section-title"><label><?php esc_html_e('Mailchimp ','directory_pro');?>  </label></th></tr></thead></table> 						
						<div class="top-20 "><p></p>				  
							<?php include (wp_iv_directories_DIR .'/admin/pages/mailchimp.php');?>
						</div>
					</div>
				</div>
			</div>
			<div id="shortcodes" class="tabcontent group">	
				<div class="bootstrap-wrapper">
					<div class="container-fluid">
						<table class="form-table"><thead><tr class="directory_pro-settings-field-type-sub_section"><th colspan="3" class="directory_pro-settings-sub-section-title"><label><?php esc_html_e('Useful shortcode/ Widgets ','directory_pro');?> 
						
						 <a href="<?php echo esc_url('https://www.youtube.com/playlist?list=PLLRcfoNnzUb4fQXXTRbcqt5hUDwN_iRTZ');?>" target="_blank">
                            <span class="directory_pro-icon">
                               <span class="dashicons dashicons-video-alt3 mt-1"></span>
							</span>
							<?php  esc_html_e('Videos','directory_pro'); ?>
						</a>
							
							</label></th></tr></thead></table> 						
						<div class="top-20 "><p></p>				  
							<?php include (wp_iv_directories_DIR .'/admin/pages/shortcodes-sample.php');?>
						</div>
					</div>
				</div>
			</div>
			
			<div id="payment_gateways" class="tabcontent group">	
				<div class="bootstrap-wrapper">
					<div class="container-fluid">
						<table class="form-table"><thead><tr class="directory_pro-settings-field-type-sub_section"><th colspan="3" class="directory_pro-settings-sub-section-title"><label><?php esc_html_e('Payment Gateways ','directory_pro');?>  </label></th></tr></thead></table> 						
						<div class="top-20 "><p></p>				  
							<?php include (wp_iv_directories_DIR .'/admin/pages/payment-settings.php');?>
						</div>
					</div>
				</div>
			</div>
			<div id="packages" class="tabcontent group">	
				<div class="bootstrap-wrapper">
					<div class="container-fluid">
						<table class="form-table"><thead><tr class="directory_pro-settings-field-type-sub_section"><th colspan="3" class="directory_pro-settings-sub-section-title"><label><?php esc_html_e('Packages ','directory_pro');?>  </label></th></tr></thead></table> 						
						<div class="top-20 "><p></p>				  
							<?php include (wp_iv_directories_DIR .'/admin/pages/package_all.php');?>
						</div>
					</div>
				</div>
			</div>
		
			<div id="singlelistinglayout" class="tabcontent group">
				<div class="bootstrap-wrapper">
					<div class="container-fluid">
						<table class="form-table"><thead><tr class="directory_pro-settings-field-type-sub_section"><th colspan="3" class="directory_pro-settings-sub-section-title"><label><?php esc_html_e('Listing Detail Page','directory_pro');?>  </label></th></tr></thead></table> 						
						<div class="top-20 "><p></p>				  
							<?php 
							include (wp_iv_directories_DIR .'/admin/pages/single_page_setting.php');?>
						</div>
					</div>
				</div>	
			</div>
			
			<div id="email_template" class="tabcontent group">
				<div class="bootstrap-wrapper">
					<div class="container-fluid">
						<table class="form-table"><thead><tr class="directory_pro-settings-field-type-sub_section"><th colspan="3" class="directory_pro-settings-sub-section-title"><label><?php esc_html_e('Email Template ','directory_pro');?>  </label></th></tr></thead></table> 						
						<div class="top-20 "><p></p>				  
							<?php include (wp_iv_directories_DIR .'/admin/pages/email_template_all.php');?>
						</div>
					</div>
				</div>
			</div>
			<div id="map_setting" class="tabcontent group">
				<div class="bootstrap-wrapper">
					<div class="container-fluid">
						<table class="form-table"><thead><tr class="directory_pro-settings-field-type-sub_section"><th colspan="3" class="directory_pro-settings-sub-section-title"><label><?php esc_html_e('Map Settings ','directory_pro');?>  </label></th></tr></thead></table>
						<div class="top-20 "><p></p>				  
							<?php include (wp_iv_directories_DIR .'/admin/pages/map_setting.php');?>
						</div>
					</div>
				</div>				
			</div>	
			<div id="listing_search" class="tabcontent group">
				<div class="bootstrap-wrapper">
					<div class="container-fluid">
						<table class="form-table"><thead><tr class="directory_pro-settings-field-type-sub_section"><th colspan="3" class="directory_pro-settings-sub-section-title"><label><?php esc_html_e('Customize the search form (drag, drop & sort)','directory_pro');?>  </label></th></tr></thead></table>
						<div class="top-20 "><p></p>				  
							<?php include (wp_iv_directories_DIR .'/admin/pages/listing_search.php');?>
						</div>
					</div>
				</div>
			</div>
			<div id="listing_publish" class="tabcontent group">
				<div class="bootstrap-wrapper">
					<div class="container-fluid">
						<table class="form-table"><thead><tr class="directory_pro-settings-field-type-sub_section"><th colspan="3" class="directory_pro-settings-sub-section-title"><label><?php esc_html_e('Listing Settings','directory_pro');?>  <a class="button button-primary " href="<?php echo esc_html( get_post_type_archive_link( $directory_url)) ; ?>" target="blank"><?php esc_html_e('View Page','directory_pro');  ?></a></label></th></tr></thead></table>
						<div class="top-20 "><p></p>				  
							<?php include (wp_iv_directories_DIR .'/admin/pages/dir_setting.php');?>
						</div>
					</div>
				</div>
			</div>
			<div id="pagesall" class="tabcontent group">
				<div class="bootstrap-wrapper">
					<div class="container-fluid">
						<table class="form-table"><thead><tr class="directory_pro-settings-field-type-sub_section"><th colspan="3" class="directory_pro-settings-sub-section-title"><label><?php esc_html_e('Plugin Pages','directory_pro');?>  </label></th></tr></thead></table>
						<div class="top-20 "><p></p>				  
							<?php include (wp_iv_directories_DIR .'/admin/pages/setting-pages-all.php');?>
						</div>
					</div>
				</div>
			</div>
			
			<div id="listingfields" class="tabcontent group">
				<div class="bootstrap-wrapper">
					<div class="container-fluid">
						<table class="form-table"><thead><tr class="directory_pro-settings-field-type-sub_section"><th colspan="3" class="directory_pro-settings-sub-section-title"><label><?php esc_html_e('Listing Fields','directory_pro');?>  </label></th></tr></thead></table>
						<div class="top-20 "><p></p>				  
							<?php include (wp_iv_directories_DIR .'/admin/pages/directory_fields.php');?>
						</div>
					</div>
					</div>
			</div>
			
		
		</div>
		</div>
</div>			
	

	</div>
</div>	

<script>


function iv_update_payment_settings() {
		// New Block For Ajax*****
		var search_params={
			"action"  : 	"iv_directories_update_payment_setting",	
			"form_data":	jQuery("#payment_settings").serialize(), 
			"_wpnonce": '<?php echo wp_create_nonce("settings"); ?>',	
		};
		jQuery.ajax({					
			url : ajaxurl,					 
			dataType : "json",
			type : "post",
			data : search_params,
			success : function(response){
				jQuery('#update_message_terms').html('<div class="alert alert-info alert-dismissable"><a class="panel-close close" data-dismiss="alert">x</a>'+response.msg +'.</div>');
				
			}
		});
				
	}
function iv_update_page_settings(){
				var search_params={
					"action"  : 	"iv_directories_update_page_setting",	
					"form_data":	jQuery("#page_settings").serialize(),
					"_wpnonce": '<?php echo wp_create_nonce("settings"); ?>',		
				};
				jQuery.ajax({					
					url : ajaxurl,					 
					dataType : "json",
					type : "post",
					data : search_params,
					success : function(response){
					
					jQuery('#update_message_allpages').html('<div class="alert alert-info alert-dismissable"><a class="panel-close close" data-dismiss="alert">x</a>'+response.msg +'.</div>');
						
						
					}
				});

}
function iv_update_email_settings(){
			
		var search_params={
			"action"  : 	"iv_directories_update_email_setting",	
			"form_data":	jQuery("#email_settings").serialize(), 
			"_wpnonce": '<?php echo wp_create_nonce("settings"); ?>',	
		};
		jQuery.ajax({					
			url : ajaxurl,					 
			dataType : "json",
			type : "post",
			data : search_params,
			success : function(response){
					jQuery('#update_message').html('<div class="alert alert-info alert-dismissable"><a class="panel-close close" data-dismiss="alert">x</a>'+response.msg +'.</div>');
					jQuery('#email-success').html('<div class="alert alert-info alert-dismissable"><a class="panel-close close" data-dismiss="alert">x</a>'+response.msg +'.</div>');
					
				
			}
		});
}			
function iv_update_mailchamp_settings(){
		var search_params={
			"action"  : 	"iv_directories_update_mailchamp_setting",	
			"form_data":	jQuery("#mailchimp_settings").serialize(), 
			"_wpnonce": '<?php echo wp_create_nonce("settings"); ?>',	
		};
		jQuery.ajax({					
			url : ajaxurl,					 
			dataType : "json",
			type : "post",
			data : search_params,
			success : function(response){
				jQuery('#update_message').html('<div class="alert alert-info alert-dismissable"><a class="panel-close close" data-dismiss="alert">x</a>'+response.msg +'.</div>');
				location.reload();
				
			}
		});
}


function iv_update_protected_settings(){
var search_params={
		"action"  : 	"iv_directories_update_protected_setting",	
		"form_data":	jQuery("#protected_settings").serialize(), 
		"_wpnonce": '<?php echo wp_create_nonce("settings"); ?>',	
	};
	jQuery.ajax({					
		url : ajaxurl,					 
		dataType : "json",
		type : "post",
		data : search_params,
		success : function(response){
			jQuery('#update_message').html('<div class="alert alert-info alert-dismissable"><a class="panel-close close" data-dismiss="alert">x</a>'+response.msg +'.</div>');
			
		}
	})

}
function protect_select_all(sel_name) {
	   
	   if(jQuery("#"+sel_name+"_all").prop("checked") == true){			
			jQuery("."+sel_name).prop("checked",jQuery("#"+sel_name+"_all").prop("checked"));
            
		}else{
			
			jQuery("."+sel_name).prop("checked", false);
		}
			
	  
   
    
}
	

</script>

