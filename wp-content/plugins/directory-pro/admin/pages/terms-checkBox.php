<form class="form-horizontal" role="form"  name='payment_settings' id='payment_settings'>		
	<div class="form-group">
		<label  class="col-md-2   control-label"><?php esc_html_e( 'Terms CheckBox', 'ivdirectories' );?> : </label>
		<div class="col-md-10 col-xs-10 col-sm-10">
			<div class="checkbox col-md-1 ">
				<label><?php
					$t_terms='';
					if( get_option( 'iv_directories_payment_terms' ) ) {
						$t_terms= get_option('iv_directories_payment_terms'); 
					}	 
				?>
				<input type="checkbox" name="iv_terms" id="iv_terms" value="yes" <?php echo ($t_terms=='yes'? 'checked':'' ); ?> ><?php esc_html_e( 'Dispaly', 'ivdirectories' );?> 
				</label>
			</div>
			<div class=" col-md-6 col-xs-6 col-sm-6">	
				<?php
					$t_text='I have read & accept the Terms & Conditions';
					if( get_option( 'iv_directories_payment_terms_text' ) ) {
						$t_text= get_option('iv_directories_payment_terms_text'); 
					}	 
				?>																			
				<textarea class="form-control" rows="3" name='terms_detail' id='terms_detail' >  <?php echo esc_html($t_text); ?></textarea>
			</div>
		</div>
	</div>
	<div class="form-group">
		<label  class="col-md-2   control-label"><?php esc_html_e( 'Hide Coupon Buton :', 'ivdirectories' );?> </label>
		<div class="col-md-10 col-xs-10 col-sm-10">
			<div class="checkbox col-md-1 ">
				<label><?php
					$t_coupon='';
					if( get_option( '_iv_directories_payment_coupon' ) ) {
						$t_coupon= get_option('_iv_directories_payment_coupon'); 
					}	 
				?>
				<input type="checkbox" name="iv_coupon" id="iv_coupon" value="yes" <?php echo ($t_coupon=='yes'? 'checked':'' ); ?> > <?php esc_html_e( 'Hide', 'ivdirectories' );?>
				</label>
			</div>
		</div>
	</div>
	<div class="  row mb-4">
		<hr/>
		<div class="col-md-12">
			<div id='update_message_terms'></div>
			
			<button type="button" onclick="return  iv_update_payment_settings();" class="button button-primary"><?php esc_html_e( 'Update', 'ivdirectories' );?></button>				
		</div>							
	</div>
</form>