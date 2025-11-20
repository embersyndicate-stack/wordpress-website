<?php
	global $wpdb;
	global $current_user;
	global $wp_roles;
	$ii=1;	
?>
<form id="dir_sections" name="dir_sections" class="form-horizontal" role="form" onsubmit="return false;">				 	
	<div class="panel panel-info">		
		<div class="panel-body">	
			<?php
				$dir_addedit_contactinfotitle=get_option('dir_addedit_contactinfotitle');	
				if($dir_addedit_contactinfotitle==""){$dir_addedit_contactinfotitle='Contact Info';}	
				$dir_addedit_contactinfo=get_option('dir_addedit_contactinfo');	
				if($dir_addedit_contactinfo==""){$dir_addedit_contactinfo='yes';}							
			?>
			<div class="form-group row">
				<input type="text" class="col-md-3 control-label"  name="dir_addedit_contactinfotitle" value="<?php echo esc_html( $dir_addedit_contactinfotitle);?>">		
				<div class="col-md-2">
					<label>												
						<input type="radio" name="dir_addedit_contactinfo" id="dir_addedit_contactinfo" value='yes' <?php echo ($dir_addedit_contactinfo=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Show Contact Info','ivdirectories');  ?>
					</label>	
				</div>
				<div class="col-md-3">	
					<label>											
						<input type="radio"  name="dir_addedit_contactinfo" id="dir_addedit_contactinfo" value='no' <?php echo ($dir_addedit_contactinfo=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Hide Contact Info','ivdirectories');  ?>
					</label>
				</div>	
			</div>
			<?php
				$dir_addedit_contactustitle=get_option('dir_addedit_contactustitle');	
				if($dir_addedit_contactustitle==""){$dir_addedit_contactustitle='Contact US';}	
				$dir_contact_form=get_option('dir_contact_form');	
				if($dir_contact_form==""){$dir_contact_form='yes';}
			?>
			<div class="form-group row">
				<input type="text" class="col-md-3 control-label"  name="dir_addedit_contactustitle" value="<?php echo esc_html( $dir_addedit_contactustitle);?>">							
				<div class="col-md-2">
					<label>												
						<input type="radio" name="dir_contact_form" id="dir_contact_form" value='yes' <?php echo ($dir_contact_form=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Default Form','ivdirectories');  ?>
					</label>	
				</div>						
				<div class="col-md-7">
					<label>											
						<input type="radio"  name="dir_contact_form" id="dir_contact_form" value='no' <?php echo ($dir_contact_form=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Other "Form Plugin" e.g. Contact Form7','ivdirectories');  ?>
					</label>
					<?php
						$dir_form_shortcode=get_option('dir_form_shortcode');									
					?>
					<input type="text" name="dir_form_shortcode" id="dir_form_shortcode" placeholder="shortcode" value='<?php echo esc_html( $dir_form_shortcode);?>' >
				</div>									
			</div>
			<?php
				$dir_addedit_claimtitle=get_option('dir_addedit_claimtitle');	
				if($dir_addedit_claimtitle==""){$dir_addedit_claimtitle='Claim The Listing';}	
				$dir_claim_form=get_option('dir_claim_form');	
				if($dir_claim_form==""){$dir_claim_form='yes';}
			?>
			<div class="form-group row">
				<input type="text" class="col-md-3 control-label"  name="dir_addedit_claimtitle" value="<?php echo esc_html( $dir_addedit_claimtitle);?>">							
				<div class="col-md-2">
					<label>												
						<input type="radio" name="dir_claim_form" id="dir_claim_form" value='yes' <?php echo ($dir_claim_form=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Default Form','ivdirectories');  ?>
					</label>	
				</div>						
				<div class="col-md-7">
					<label>											
						<input type="radio"  name="dir_claim_form" id="dir_claim_form" value='no' <?php echo ($dir_claim_form=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Other "Form Plugin" e.g. Contact Form7','ivdirectories');  ?>
					</label>
					<?php
						$dir_claimform_shortcode=get_option('dir_claimform_shortcode');									
					?>
					<input type="text" name="dir_claimform_shortcode" id="dir_claimform_shortcode" placeholder="shortcode" value='<?php echo esc_html( $dir_claimform_shortcode);?>' >
				</div>									
			</div>
			<?php
				$dir_addedit_videostitle=get_option('dir_addedit_videostitle');	
				if($dir_addedit_videostitle==""){$dir_addedit_videostitle='Videos';}	
				$dir_addedit_videos=get_option('dir_addedit_videos');	
				if($dir_addedit_videos==""){$dir_addedit_videos='yes';}							
			?>
			<div class="form-group row">
				<input type="text" class="col-md-3 control-label"  name="dir_addedit_videostitle" value="<?php echo esc_html( $dir_addedit_videostitle);?>">							
				<div class="col-md-2">
					<label>												
						<input type="radio" name="dir_addedit_videos" id="dir_addedit_videos" value='yes' <?php echo ($dir_addedit_videos=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Show Videos','ivdirectories');  ?>
					</label>	
				</div>
				<div class="col-md-3">	
					<label>											
						<input type="radio"  name="dir_addedit_videos" id="dir_addedit_videos" value='no' <?php echo ($dir_addedit_videos=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Hide Videos','ivdirectories');  ?>
					</label>
				</div>	
			</div>
			<?php
				$dir_addedit_socialprofilestitle=get_option('dir_addedit_socialprofilestitle');	
				if($dir_addedit_socialprofilestitle==""){$dir_addedit_socialprofilestitle='Social Profiles';}
				$dir_addedit_socialprofiles=get_option('dir_addedit_socialprofiles');	
				if($dir_addedit_socialprofiles==""){$dir_addedit_socialprofiles='yes';}							
			?>
			<div class="form-group row">
				<input type="text" class="col-md-3 control-label"  name="dir_addedit_socialprofilestitle" value="<?php echo esc_html($dir_addedit_socialprofilestitle);?>">							
				<div class="col-md-2">
					<label>												
						<input type="radio" name="dir_addedit_socialprofiles" id="dir_addedit_socialprofiles" value='yes' <?php echo ($dir_addedit_socialprofiles=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Show Social Profiles','ivdirectories');  ?>
					</label>	
				</div>
				<div class="col-md-3">	
					<label>											
						<input type="radio"  name="dir_addedit_socialprofiles" id="dir_addedit_socialprofiles" value='no' <?php echo ($dir_addedit_socialprofiles=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Hide Social Profiles','ivdirectories');  ?>
					</label>
				</div>	
			</div>
			<?php
				$dir_addedit_additionalinfotitle=get_option('dir_addedit_additionalinfotitle');	
				if($dir_addedit_additionalinfotitle==""){$dir_addedit_additionalinfotitle='Additional Info';}
				$dir_addedit_additionalinfo=get_option('dir_addedit_additionalinfo');	
				if($dir_addedit_additionalinfo==""){$dir_addedit_additionalinfo='yes';}							
			?>
			<div class="form-group row">
				<input type="text" class="col-md-3 control-label"  name="dir_addedit_additionalinfotitle" value="<?php echo esc_html($dir_addedit_additionalinfotitle);?>">								
				<div class="col-md-2">
					<label>												
						<input type="radio" name="dir_addedit_additionalinfo" id="dir_addedit_additionalinfo" value='yes' <?php echo ($dir_addedit_additionalinfo=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Show Additional Info','ivdirectories');  ?>
					</label>	
				</div>
				<div class="col-md-3">	
					<label>											
						<input type="radio"  name="dir_addedit_additionalinfo" id="dir_addedit_additionalinfo" value='no' <?php echo ($dir_addedit_additionalinfo=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Hide Additional Info','ivdirectories');  ?>
					</label>
				</div>	
			</div>
			<?php
				$dir_addedit_openingtimetitle=get_option('dir_addedit_openingtimetitle');	
				if($dir_addedit_openingtimetitle==""){$dir_addedit_openingtimetitle='Opening Time';}
				$dir_addedit_openingtime=get_option('dir_addedit_openingtime');	
				if($dir_addedit_openingtime==""){$dir_addedit_openingtime='yes';}							
			?>
			<div class="form-group row">
				<input type="text" class="col-md-3 control-label"  name="dir_addedit_openingtimetitle" value="<?php echo esc_html( $dir_addedit_openingtimetitle);?>">								
				<div class="col-md-2">
					<label>												
						<input type="radio" name="dir_addedit_openingtime" id="dir_addedit_openingtime" value='yes' <?php echo ($dir_addedit_openingtime=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Show Opening Time','ivdirectories');  ?>
					</label>	
				</div>
				<div class="col-md-3">	
					<label>											
						<input type="radio"  name="dir_addedit_openingtime" id="dir_addedit_openingtime" value='no' <?php echo ($dir_addedit_openingtime=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Hide Opening Time','ivdirectories');  ?>
					</label>
				</div>	
			</div>
			<?php
				$dir_addedit_bookingtitle=get_option('dir_addedit_bookingtitle');	
				if($dir_addedit_bookingtitle==""){$dir_addedit_bookingtitle='Booking';}
				$dir_addedit_booking=get_option('dir_addedit_booking');	
				if($dir_addedit_booking==""){$dir_addedit_booking='no';}							
			?>
			<div class="form-group row">
				<input type="text" class="col-md-3 control-label"  name="dir_addedit_bookingtitle" value="<?php echo esc_html($dir_addedit_bookingtitle);?>">							
				<div class="col-md-2">
					<label>												
						<input type="radio" name="dir_addedit_booking" id="dir_addedit_booking" value='yes' <?php echo ($dir_addedit_booking=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Show Booking','ivdirectories');  ?>
					</label>	
				</div>
				<div class="col-md-3">	
					<label>											
						<input type="radio"  name="dir_addedit_booking" id="dir_addedit_booking" value='no' <?php echo ($dir_addedit_booking=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Hide Booking','ivdirectories');  ?>
					</label>
				</div>	
			</div>
			<?php
				$dir_addedit_awardtitle=get_option('dir_addedit_awardtitle');	
				if($dir_addedit_awardtitle==""){$dir_addedit_awardtitle='Awards';}	
				$dir_addedit_award=get_option('dir_addedit_award');	
				if($dir_addedit_award==""){$dir_addedit_award='no';}	
			?>
			<div class="form-group row">
				<input type="text" class="col-md-3 control-label"  name="dir_addedit_awardtitle" value="<?php echo esc_html($dir_addedit_awardtitle);?>">	
				<div class="col-md-2">
					<label>												
						<input type="radio" name="dir_addedit_award" id="dir_addedit_award" value='yes' <?php echo ($dir_addedit_award=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Show Awards','ivdirectories');  ?>
					</label>	
				</div>
				<div class="col-md-3">	
					<label>											
						<input type="radio"  name="dir_addedit_award" id="dir_addedit_award" value='no' <?php echo ($dir_addedit_award=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Hide Awards','ivdirectories');  ?>
					</label>
				</div>	
			</div>
			<?php
				$dir_addedit_eventtitle=get_option('dir_addedit_eventtitle');	
				if($dir_addedit_eventtitle==""){$dir_addedit_eventtitle='Event';}
				$dir_addedit_event=get_option('dir_addedit_event');	
				if($dir_addedit_event==""){$dir_addedit_event='no';}							
			?>
			<div class="form-group row">
				<input type="text" class="col-md-3 control-label"  name="dir_addedit_eventtitle" value="<?php echo esc_html($dir_addedit_eventtitle);?>">						
				<div class="col-md-2">
					<label>												
						<input type="radio" name="dir_addedit_event" id="dir_addedit_event" value='yes' <?php echo ($dir_addedit_event=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Show Event','ivdirectories');  ?>
					</label>	
				</div>
				<div class="col-md-3">	
					<label>											
						<input type="radio"  name="dir_addedit_event" id="dir_addedit_event" value='no' <?php echo ($dir_addedit_event=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Hide Event','ivdirectories');  ?>
					</label>
				</div>	
			</div>
		</div>		 
	</div>
</form>	


<div class="row">					
	<div class="col-xs-12">					
		<div align="center">
			<div id="loading"></div>	
			<div id="success_message_sections">	</div>	
			<button class="button button-primary " onclick="return update_dir_sections();"><?php esc_html_e( 'Save & Update', 'ivdirectories' );?> </button>
		</div>
		<p>&nbsp;</p>
	</div>
</div>