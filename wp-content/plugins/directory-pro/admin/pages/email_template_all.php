<form class="form-horizontal" role="form"  name='email_settings' id='email_settings'>	
	<?php
	
	$form_id='';
	
	?>
	<div class="form-group">
			<label  class="col-md-2  control-label"> <?php esc_html_e( 'Email Sender :', 'ivdirectories' );?> </label>
			<div class="col-md-4 ">
				

				<?php
				$admin_email_setting='';
				if( get_option( 'admin_email_iv_directories' )==FALSE ) {
							$admin_email_setting = get_option('admin_email');						 
				}else{
					$admin_email_setting = get_option('admin_email_iv_directories');								
				}	
				 
				?>
				<input type="text" class="form-control" id="iv_directories_admin_email" name="iv_directories_admin_email" value="<?php echo esc_html($admin_email_setting); ?>" placeholder="">
			
		</div>
		
	</div>	
	<div class="form-group">
			<h3  class="col-md-12   page-header"><?php esc_html_e( 'Signup / Forget password Email', 'ivdirectories' );?> </h3>
			
	</div>
	
	<div class="form-group">
			<label  class="col-md-2   control-label"> <?php esc_html_e( 'Email Subject :', 'ivdirectories' );?> </label>
			<div class="col-md-4 ">
				
					<?php
					$iv_directories_signup_email_subject = get_option( 'iv_directories_signup_email_subject');
					?>
					<input type="hidden" name="signup_form_id" value="<?php echo esc_html($form_id); ?>">
					<input type="text" class="form-control" id="iv_directories_signup_email_subject" name="iv_directories_signup_email_subject" value="<?php echo esc_html($iv_directories_signup_email_subject); ?>" placeholder="Enter signup email subject">
			
		</div>
	</div>
	<div class="form-group">
			<label  class="col-md-2   control-label"> <?php esc_html_e( 'Email Tempalte :', 'ivdirectories' );?> </label>
			<div class="col-md-10 ">
														<?php
						$settings_a = array(															
							'textarea_rows' =>20,															 
							);
						$content_client = get_option( 'iv_directories_signup_email');
						$editor_id = 'signup_email_template';
											
						?>
				<textarea id="<?php echo esc_html($editor_id) ;?>" name="<?php echo esc_html($editor_id) ;?>" rows="20" class="col-md-12 ">
				<?php echo esc_html($content_client); ?>
				</textarea>		

		</div>
	</div>
			<div class="form-group">
			<label  class="col-md-2   control-label"> <?php esc_html_e( 'Forget Subject :', 'ivdirectories' );?> </label>
			<div class="col-md-4 ">
				
					<?php
					$iv_directories_forget_email_subject = get_option( 'iv_directories_forget_email_subject');
					?>
					
					<input type="text" class="form-control" id="forget_email_subject" name="forget_email_subject" value="<?php echo esc_html($iv_directories_forget_email_subject); ?>" placeholder="Enter forget email subject">
			
		</div>
	</div>
	<div class="form-group">
			<label  class="col-md-2   control-label"><?php esc_html_e( 'Forget Tempalte :', 'ivdirectories' );?>  </label>
			<div class="col-md-10 ">
														<?php
						$settings_forget = array(															
							'textarea_rows' =>'20',	
							'editor_class'  => 'form-control',														 
							);
						$content_client = get_option( 'iv_directories_forget_email');
						$editor_id = 'forget_email_template';
														
						?>
						<textarea id="<?php echo esc_html($editor_id );?>" name="<?php echo esc_html($editor_id);?>" rows="20" class="col-md-12 ">
				<?php echo esc_html($content_client); ?>
				</textarea>		

		</div>
	</div>
	<div class="form-group">
			<h3  class="col-md-12 col-xs-12 col-sm-12  page-header">Order Email </h3>
			
	</div>
	
	<div class="form-group">
			<label  class="col-md-2   control-label"> <?php esc_html_e( 'User Email Subject :', 'ivdirectories' );?> </label>
			<div class="col-md-4 ">
				
					<?php
					$iv_directories_order_email_subject = get_option( 'iv_directories_order_client_email_sub');
					?>
					<input type="text" class="form-control" id="iv_directories_order_email_subject" name="iv_directories_order_email_subject" value="<?php echo esc_html($iv_directories_order_email_subject); ?>" placeholder="Enter order email subject">
			
		</div>
	</div>
	<div class="form-group">
			<label  class="col-md-2   control-label"> <?php esc_html_e( 'User Email Tempalte :', 'ivdirectories' );?> </label>
			<div class="col-md-10 ">
														<?php
						$settings_a = array(															
							'textarea_rows' =>20,															 
							);
						$content_client = get_option( 'iv_directories_order_client_email');
						$editor_id = 'order_client_email_template';
														
						?>
					<textarea id="<?php echo esc_html($editor_id) ;?>" name="<?php echo esc_html($editor_id) ;?>" rows="20" class="col-md-12 ">
				<?php echo esc_html($content_client); ?>
				</textarea>			
						

		</div>
	</div>
	
											<div class="form-group">
			<label  class="col-md-2   control-label"> <?php esc_html_e( 'Admin Email Subject :', 'ivdirectories' );?> </label>
			<div class="col-md-4 ">
				
					<?php
					$iv_directories_order_admin_email_subject = get_option( 'iv_directories_order_admin_email_sub');
					?>
					<input type="text" class="form-control" id="iv_directories_order_admin_email_subject" name="iv_directories_order_admin_email_subject" value="<?php echo esc_html($iv_directories_order_admin_email_subject); ?>" placeholder="Enter order email subject">
			
		</div>
	</div>
											<div class="form-group">
			<label  class="col-md-2   control-label"> <?php esc_html_e( 'Admin Email Tempalte :', 'ivdirectories' );?> </label>
			<div class="col-md-10 ">
														<?php
						$settings_a = array(															
							'textarea_rows' =>20,															 
							);
						$content_client = get_option( 'iv_directories_order_admin_email');
						$editor_id = 'order_admin_email_template';
															
						?>
						<textarea id="<?php echo esc_html($editor_id);?>" name="<?php echo esc_html($editor_id) ;?>" rows="20" class="col-md-12 ">
				<?php echo esc_html($content_client); ?>
				</textarea>		

		</div>
	</div>
											<div class="form-group">
			<h3  class="col-md-12 col-xs-12 col-sm-12  page-header"><?php esc_html_e( 'Reminder Email', 'ivdirectories' );?> </h3>
	</div>
	<?php
		include (wp_iv_directories_DIR .'/admin/pages/reminder_email.php');
	?>
	<div class="form-group">
			<h3  class="col-md-12 col-xs-12 col-sm-12  page-header"><?php esc_html_e( 'New Message Email', 'ivdirectories' );?> </h3>
			
	</div>
	<?php
		include (wp_iv_directories_DIR .'/admin/pages/new-message.php');
	?>
	
	
	<div class="form-group">
			<h3  class="col-md-12 col-xs-12 col-sm-12  page-header"><?php esc_html_e( 'Deal/Coupon Email: Listing Owner + Client', 'ivdirectories' );?> </h3>
			
	</div>
	<?php
		include (wp_iv_directories_DIR .'/admin/pages/deal-message.php');
	?>
</form>
	<hr/>
	<div class="row pull-left mb-4">	
		<div class="col-md-12 ">
		<div id="email-success"></div>
		 <button type="button" onclick="return  iv_update_email_settings();" class="button button-primary"><?php esc_html_e( 'Update Email Setting', 'ivdirectories' );?></button>					
		 </div>							
	</div>	
	


