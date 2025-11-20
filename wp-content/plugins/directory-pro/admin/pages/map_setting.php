<?php
	$dir_map_api=get_option('_dir_map_api');	
	if($dir_map_api==""){$dir_map_api='';}	
?>
<form class="form-horizontal" role="form"  name='map_settings' id='map_settings'>	
	<div class="form-group row">
		<label  class="col-md-4 control-label"> <?php esc_html_e('Google Map & Places API Key','ivdirectories');  ?>
			<br/><small><?php esc_html_e('Please set your own google map API key for your site( default key is for only demo)
			','ivdirectories');  ?> </small>
		</label>
		<div class="col-md-8">																		
			<input class="col-md-12 form-control" type="text" name="dir_map_api" id="dir_map_api" value='<?php echo esc_attr($dir_map_api); ?>' >
			<a  class="col-md-12" href="<?php echo esc_url('https://developers.google.com/maps/documentation/javascript/get-api-key');?>">https://developers.google.com/maps/documentation/javascript/get-api-key  <?php esc_html_e( 'Get your Google Maps API Key here.', 'ivdirectories' );?>     </a>
		</div>
	</div>
	<div class="form-group row">
		<label  class="col-md-4 control-label"> <?php esc_html_e('Map Zoom','ivdirectories');  ?></label>
		<?php
			$dir_map_zoom=get_option('_dir_map_zoom');	
			if($dir_map_zoom==""){$dir_map_zoom='7';}	
		?>
		<div class="col-md-3">													
			<input  class="form-control" type="text" name="dir_map_zoom" id="dir_map_zoom" value='<?php echo esc_attr($dir_map_zoom); ?>' >
				<?php esc_html_e('20 is more Zoom, 1 is less zoom','ivdirectories');  ?> 
				
		</div>
		
	</div>
	<div class="form-group row">
		<label  class="col-md-4 control-label"> <?php esc_html_e('Map Type','ivdirectories');  ?></label>
		<div class="col-md-6">
			<?php
				 $dir_map_type=get_option('epjbdir_map_type');	
				if(trim($dir_map_type)==""){$dir_map_type='opensteet-map';}	
			?>
			<select id='map_type' name='map_type' class='form-control'>
				<option value="google-map" <?php echo ($dir_map_type=='google-map'?' selected':''); ?>><?php esc_html_e('Google Map','ivdirectories');  ?></option>
				<option value="opensteet-map" <?php echo ($dir_map_type=='opensteet-map'?' selected':''); ?> ><?php esc_html_e('OpenSteet Map','ivdirectories');  ?></option>
			</select>
		</div>
		<div class="col-md-2">
			<label>	
			</label>	
		</div>
	</div>
	<div class="form-group row">
		<label  class="col-md-4 control-label"> <?php esc_html_e('Map Radius','ivdirectories');  ?></label>
		<div class="col-md-6">
			<?php
				$epjbdir_map_radius=get_option('_dir_search_redius');	
				if($epjbdir_map_radius==""){$epjbdir_map_radius='Km';}	
			?>
			<select id='epjbdir_map_radius' name='epjbdir_map_radius' class='form-select'>
				<option value="Km" <?php echo ($epjbdir_map_radius=='Km'?' selected':''); ?>><?php esc_html_e('Km','ivdirectories');  ?></option>
				<option value="Mile" <?php echo ($epjbdir_map_radius=='Mile'?' selected':''); ?> ><?php esc_html_e('Mile','ivdirectories');  ?></option>
			</select>
		</div>
		<div class="col-md-2">
			<label>	
			</label>	
		</div>
	</div>
	
	
	<div class="form-group row">
		<label  class="col-md-4 control-label"> <?php esc_html_e('Search Box Near to Me','ivdirectories');  ?></label>
		<div class="col-md-3">
			<?php
				$dirpro_near_to_me=get_option('dirpro_near_to_me');	
				if($dirpro_near_to_me==""){$dirpro_near_to_me='50';}	
			?>
			<input  class="form-control" type="text" name="dirpro_near_to_me" id="dirpro_near_to_me" value='<?php echo esc_attr($dirpro_near_to_me); ?>' >
		</div>
		<div class="col-md-2">
			<label>	
			</label>	
		</div>
	</div>
	
	
	
	
	<div class="form-group row">
		<label  class="col-md-4 control-label"> <?php esc_html_e('Force Default Location','ivdirectories');  ?>			
			</label>
		<div class="col-md-3">			<?php
				$dirpro_forcelocation=get_option('dirpro_forcelocation');					
			?>
			<label class="switch">
			  <input name="dirpro_forcelocation" type="checkbox" value="forcelocation"  <?php echo ($dirpro_forcelocation=='forcelocation' ? ' checked':'');  ?> >
			  <span class="slider round"></span>
			</label>
		</div>		
	</div>
	
	<div class="form-group row">
		<label  class="col-md-4 control-label"> <?php esc_html_e('Default Latitude','ivdirectories');  ?>			
			</label>
		<div class="col-md-3">			<?php
				$dirpro_defaultlatitude=get_option('dirpro_defaultlatitude');					
			?>
			<input  class="form-control" type="text" name="dirpro_defaultlatitude" id="dirpro_defaultlatitude" value='<?php echo esc_attr($dirpro_defaultlatitude); ?>' >
		</div>
		<div class="col-md-4">
			<label>	<a href="<?php echo esc_url('https://www.maps.ie/coordinates.html');?>" target="_blank" >
				<?php esc_html_e('You can find latitude here','ivdirectories');  ?></a> 
			</label>	
		</div>
	</div>
	<div class="form-group row">
		<label  class="col-md-4 control-label"> <?php esc_html_e('Default Longitude','ivdirectories');  ?></label>
		<div class="col-md-3">			<?php
				$dirpro_defaultlongitude=get_option('dirpro_defaultlongitude');					
			?>
			<input  class="form-control" type="text" name="dirpro_defaultlongitude" id="dirpro_defaultlongitude" value='<?php echo esc_attr($dirpro_defaultlongitude); ?>' >
		</div>
		<div class="col-md-4">
			<label>	<a href="<?php echo esc_url('https://www.maps.ie/coordinates.html');?>" target="_blank" >
				<?php esc_html_e('You can find longitude here','ivdirectories');  ?></a> 
			</label>	
		</div>
	</div>
	<hr/>
	 <label class="directory_pro-settings-sub-section-title "> <?php esc_html_e('Map Popup/ Infobox settings','ivdirectories');  ?></label>
	
	
	<div class="form-group row">
		<label  class="col-md-4 control-label"> <?php esc_html_e('Map Popup/Infobox Image ','ivdirectories');  ?>			
			</label>
		<div class="col-md-3">			<?php
				$dirpro_infobox_image=get_option('dirpro_infobox_image');	
				if($dirpro_infobox_image==""){$dirpro_infobox_image='yes';}	
			?>
			<label class="switch">
			  <input name="dirpro_infobox_image" type="checkbox" value="yes"  <?php echo ($dirpro_infobox_image=='yes' ? ' checked':'');  ?> >
			  <span class="slider round"></span>
			</label>
		</div>		
	</div>
	<div class="form-group row">
		<label  class="col-md-4 control-label"> <?php esc_html_e('Map Popup/Infobox Title ','ivdirectories');  ?>			
			</label>
		<div class="col-md-3">			<?php
				$dirpro_infobox_title=get_option('dirpro_infobox_title');	
				if($dirpro_infobox_title==""){$dirpro_infobox_title='yes';}	
			?>
			<label class="switch">
			  <input name="dirpro_infobox_title" type="checkbox" value="yes"  <?php echo ($dirpro_infobox_title=='yes' ? ' checked':'');  ?> >
			  <span class="slider round"></span>
			</label>
		</div>		
	</div>
	<div class="form-group row">
		<label  class="col-md-4 control-label"> <?php esc_html_e('Map Popup/Infobox Location ','ivdirectories');  ?>			
			</label>
		<div class="col-md-3">			<?php
				$dirpro_infobox_location=get_option('dirpro_infobox_location');		
				if($dirpro_infobox_location==""){$dirpro_infobox_location='yes';}	
			?>
			<label class="switch">
			  <input name="dirpro_infobox_location" type="checkbox" value="yes"  <?php echo ($dirpro_infobox_location=='yes' ? ' checked':'');  ?> >
			  <span class="slider round"></span>
			</label>
		</div>		
	</div>
	<div class="form-group row">
		<label  class="col-md-4 control-label"> <?php esc_html_e('Map Popup/Infobox Direction ','ivdirectories');  ?>			
			</label>
		<div class="col-md-3">			<?php
				$dirpro_infobox_direction=get_option('dirpro_infobox_direction');
				if($dirpro_infobox_direction==""){$dirpro_infobox_direction='yes';}
			?>
			<label class="switch">
			  <input name="dirpro_infobox_direction" type="checkbox" value="yes"  <?php echo ($dirpro_infobox_direction=='yes' ? ' checked':'');  ?> >
			  <span class="slider round"></span>
			</label>
		</div>		
	</div>
	<div class="form-group row">
		<label  class="col-md-4 control-label"> <?php esc_html_e('Link to Detail page ','ivdirectories');  ?>			
			</label>
		<div class="col-md-3">			<?php
				$dirpro_infobox_linkdetail=get_option('dirpro_infobox_linkdetail');
				if($dirpro_infobox_linkdetail==""){$dirpro_infobox_linkdetail='yes';}
			?>
			<label class="switch">
			  <input name="dirpro_infobox_linkdetail" type="checkbox" value="yes"  <?php echo ($dirpro_infobox_linkdetail=='yes' ? ' checked':'');  ?> >
			  <span class="slider round"></span>
			</label>
		</div>		
	</div>
	
	<div class="row">
		
		<div class="col-md-12 col-12 mb-4">
			<hr/>
			<div id="success_message_map_setting"></div>	
			<button type="button" onclick="return  directory_pro_update_map_settings();" class="button button-primary"><?php esc_html_e( 'Update', 'ivdirectories' );?></button>
		</div>	
	</div>	
</form>