
							<div class="form-group  row">
								<label  class="col-md-3  control-label"> </label>
								<div class="col-md-4">
									 <button type="button" onclick="return  iv_update_mailchamp_settings();" class="button button-primary"><?php esc_html_e( 'Update MailChimp Setting', 'ivdirectories' );?></button>					
								 </div>							
							</div>	
					<form class="form-horizontal" role="form"  name='mailchimp_settings' id='mailchimp_settings'>
							<div class="form-group row">
								<label  class="col-md-3 col-xs-6 col-sm-6 control-label"> <?php esc_html_e( 'MailChimp API Key :', 'ivdirectories' );?> </label>
								<div class="col-md-4 col-xs-6 col-sm-6">
									<?php
									$iv_mailchimp_api_key='';
									if( get_option( 'iv_directories_mailchimp_api_key' )==FALSE ) {
												$iv_mailchimp_api_key = get_option('iv_directories_mailchimp_api_key');						 
									}else{
										$iv_mailchimp_api_key = get_option('iv_directories_mailchimp_api_key');								
									}	
									 
									 
									?>
									<input type="text" class="form-control" id="iv_directories_mailchimp_api_key" name="iv_directories_mailchimp_api_key" value="<?php echo esc_html($iv_mailchimp_api_key); ?>" placeholder="">
									<a href="http://admin.mailchimp.com/account/api" target="_blank"><?php esc_html_e( 'Get your API key here.', 'ivdirectories' );?></a>
									
								</div>
							</div>
							<div class="form-group row">
								<label  class="col-md-3 col-xs-6 col-sm-6  control-label"> </label>
								
							</div>
					<div class="form-group row">	
							<label  class="col-md-3 col-xs-6 col-sm-6 control-label"><?php esc_html_e( 'Mailchimp List : ', 'ivdirectories' );?></label>
				<div class="col-md-4 col-xs-6 col-sm-6">
					<?php 
							if( ! class_exists('MailChimp' ) ) {
								require(wp_iv_directories_DIR . '/inc/MailChimp.php');
							}
							$iv_mailchimp_api_key='';
							if( get_option( 'iv_directories_mailchimp_api_key' )==FALSE ) {
									$iv_mailchimp_api_key = get_option('iv_directories_mailchimp_api_key');						 
							}else{
									$iv_mailchimp_api_key = get_option('iv_directories_mailchimp_api_key');								
							}	
							echo '<select class="form-select" id="iv_directories_mailchimp_list" name="iv_directories_mailchimp_list">';
							if($iv_mailchimp_api_key!=''){
								$iv_form_membership_mailchimp_list=get_option( 'iv_directories_mailchimp_list'); 
								
							$api = new MailChimp($iv_mailchimp_api_key);												
							$list_data = $api->get('lists');
							
								if($list_data){
									foreach($list_data['lists'] as $key => $list):
										$lists[$list['id']] = $list['name'];
										echo '<option value="'.$list['id'].'" '.($iv_form_membership_mailchimp_list==$list['id']? 'selected': '').'>'.$list['name'].' </option>';
									endforeach;
								}else{
									echo '<option value=" " > Not Available</option>';
								}
								
							}
								
						echo'</select>';
						
						
					?>
					</div>
			</div>
				<div class=" col-md-7  bs-callout bs-callout-info">		

				<?php esc_html_e( 'Signup user email address will go to the mailchimp list.', 'ivdirectories' );?>
			
				</div>
				<div class="clearfix"></div>
				
				<div class="  row mb-4">				
				<div class="col-md-12">
					 <button type="button" onclick="return  iv_update_mailchamp_settings();" class="button button-primary"><?php esc_html_e( 'Update MailChimp Setting', 'ivdirectories' );?></button>					
				 </div>							
			</div>	
			</form>
			
		
	
				
		