<form class="form-horizontal" role="form"  name='page_settings' id='page_settings'>
	<?php
		$price_table=get_option('_iv_directories_price_table'); 
		$registration=get_option('_iv_directories_registration'); 
		$profile_page=get_option('_iv_directories_profile_page'); 	
		$profile_public=get_option('_iv_directories_profile_public_page');
		$login_page=get_option('_iv_directories_login_page');  										
		$thank_you=get_option('_iv_directories_thank_you_page'); 	
		$args = array(
		'child_of'     => 0,
		'sort_order'   => 'ASC',
		'sort_column'  => 'post_title',
		'hierarchical' => 1,															
		'post_type' => 'page'
		);
	?>
	<div class="form-group">
		<label  class="col-md-2   control-label"><?php esc_html_e( 'Price Listing:', 'ivdirectories' );?> </label>
		<div class="col-md-10 col-xs-10 col-sm-10">
			<div class="checkbox col-md-4 ">
				<?php
					if ( $pages = get_pages( $args ) ){
						echo "<select id='pricing_page' name='pricing_page' class='form-control'>";
						foreach ( $pages as $page ) {
							echo "<option value='{$page->ID}' ".($price_table==$page->ID ? 'selected':'').">{$page->post_title}</option>";
						}
						echo "</select>";
					}
				?>
			</div>
			<div class="checkbox col-md-1 ">
				<?php
					$reg_page= get_permalink( $price_table); 
				?>
				<a class="button button-primary" href="<?php  echo esc_url($reg_page); ?>"> <?php esc_html_e( 'View', 'ivdirectories' );?></a>
			</div>
		</div>	
	</div>
	<div class="form-group">
		<label  class="col-md-2   control-label"><?php esc_html_e( 'User Sign Up:', 'ivdirectories' );?> </label>
		<div class="col-md-10 col-xs-10 col-sm-10">
			<div class="checkbox col-md-4 ">
				<?php
					if ( $pages = get_pages( $args ) ){
						echo "<select id='signup_page' name='signup_page' class='form-control'>";
						foreach ( $pages as $page ) {
							echo "<option value='{$page->ID}' ".($registration==$page->ID ? 'selected':'').">{$page->post_title}</option>";
						}
						echo "</select>";
					}
				?>
			</div>
			<div class="checkbox col-md-1 ">
				<?php
					$reg_page= get_permalink( $registration); 
				?>
				<a class="button button-primary" href="<?php  echo esc_url($reg_page); ?>"> <?php esc_html_e( 'View', 'ivdirectories' );?></a>
			</div>
		</div>	
	</div>
	<div class="form-group">
		<label  class="col-md-2   control-label"><?php esc_html_e( 'Signup Thanks :', 'ivdirectories' );?> </label>
		<div class="col-md-10 col-xs-10 col-sm-10">
			<div class="checkbox col-md-4 ">
				<?php
					if ( $pages = get_pages( $args ) ){
						echo "<select id='thank_you_page'  name='thank_you_page'  class='form-control'>";
						foreach ( $pages as $page ) {
							echo "<option value='{$page->ID}' ".($thank_you==$page->ID ? 'selected':'').">{$page->post_title}</option>";
						}
						echo "</select>";
					}
				?>
			</div>
			<div class="checkbox col-md-1 ">
				<?php
					$reg_page= get_permalink( $thank_you); 
				?>
				<a class="button button-primary" href="<?php  echo esc_url($reg_page); ?>"> <?php esc_html_e( 'View', 'ivdirectories' );?></a>
			</div>
		</div>	
	</div>
	<div class="form-group">
		<label  class="col-md-2   control-label"><?php esc_html_e( 'Login Page: ', 'ivdirectories' );?></label>
		<div class="col-md-10 col-xs-10 col-sm-10">
			<div class="checkbox col-md-4 ">
				<?php
					if ( $pages = get_pages( $args ) ){
						echo "<select id='login_page'  name='login_page'  class='form-control'>";
						foreach ( $pages as $page ) {
							echo "<option value='{$page->ID}' ".($login_page==$page->ID ? 'selected':'').">{$page->post_title}</option>";
						}
						echo "</select>";
					}
				?>
			</div>
			<div class="checkbox col-md-1 ">
				<?php
					$reg_page= get_permalink( $login_page); 
				?>
				<a class="button button-primary" href="<?php  echo esc_url($reg_page); ?>"> <?php esc_html_e( 'View', 'ivdirectories' );?></a>
			</div>
		</div>	
	</div>
	<div class="form-group">
		<label  class="col-md-2   control-label"><?php esc_html_e( 'User My Account : ', 'ivdirectories' );?></label>
		<div class="col-md-10 col-xs-10 col-sm-10">
			<div class="checkbox col-md-4 ">
				<?php
					if ( $pages = get_pages( $args ) ){
						echo "<select id='profile_page'  name='profile_page'  class='form-control'>";
						foreach ( $pages as $page ) {
							echo "<option value='{$page->ID}' ".($profile_page==$page->ID ? 'selected':'').">{$page->post_title}</option>";
						}
						echo "</select>";
					}
				?>
			</div>
			<div class="checkbox col-md-1 ">
				<?php
					$reg_page= get_permalink( $profile_page); 
				?>
				<a class="button button-primary" href="<?php  echo esc_url($reg_page); ?>"> View</a>
			</div>
		</div>	
	</div>
	<div class="form-group">
		<label  class="col-md-2   control-label"><?php esc_html_e( 'User Public ', 'ivdirectories' );?>Profile: </label>
		<div class="col-md-10 col-xs-10 col-sm-10">
			<div class="checkbox col-md-4 ">
				<?php																				
					if ( $pages = get_pages( $args ) ){
						echo "<select id='profile_public'  name='profile_public'  class='form-control'>";
						foreach ( $pages as $page ) {
							echo "<option value='{$page->ID}' ".($profile_public==$page->ID ? 'selected':'').">{$page->post_title}</option>";
						}
						echo "</select>";
					}
				?>
			</div>
			<div class="checkbox col-md-1 ">
				<?php																				
					$reg_page= get_permalink( $profile_public); 
				?>
				<a class="button button-primary" href="<?php  echo esc_url($reg_page); ?>"> <?php esc_html_e( 'View', 'ivdirectories' );?></a>
			</div>
		</div>	
	</div>
	<div class="form-group">
		<label  class="col-md-2   control-label"><?php esc_html_e('Cron Job URL','ivdirectories');  ?> </label>
		<div class="col-md-3 col-xs-10 col-sm-10">
			<b> <a href="<?php echo admin_url('admin-ajax.php'); ?>?action=iv_directories_cron_job"><?php echo admin_url('admin-ajax.php'); ?>?action=iv_directories_cron_job </a></b>
		</div>
		<div class="checkbox col-md-4 ">
			<?php esc_html_e( 'Cron JOB Detail : Auto Bidding Renew update, Hide Listing( Package setting),Subscription Remainder email.', 'ivdirectories' );?>
		</div>
	</div>
	<div class="row mb-4">	
		<hr/>
		<div class="col-md-12 ">
			<div id="update_message_allpages"></div>
		<button type="button" onclick="return  iv_update_page_settings();" class="button button-primary"><?php esc_html_e( 'Update', 'ivdirectories' );?></button>
			
			
		</div>	
	</div>	
</form>