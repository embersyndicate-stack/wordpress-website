<form class="form-horizontal" role="form"  name='protected_settings' id='protected_settings'>	
		<?php
	
		$store_array=get_option('_iv_visibility_serialize_role');											
		$active_module=get_option('_iv_directories_active_visibility'); 
		$active_check_y=''; $active_check_n='';
		if($active_module=='yes' )
		{	$active_check_n='';
			$active_check_y=' checked';												
		}else{ 
			$active_check_y='';
			$active_check_n=' checked';											
		}

		
		?>
		 <div class="row">
			<label  class="col-md-3  pull-left"> <?php esc_html_e( 'Content Visibility Module :', 'ivdirectories' );?></label>
			<div class="col-md-3">
				<label>												
				<input type="radio" name="active_visibility" id="active_visibility" value='yes' <?php echo esc_html($active_check_y); ?> > <?php esc_html_e( 'Hide Content By Role Access', 'ivdirectories' );?>
				</label>	
			</div>
			<div class="col-md-3">	
				<label>											
				<input type="radio"  name="active_visibility" id="active_visibility" value='no' <?php echo esc_html($active_check_n); ?> > <?php esc_html_e( 'Show All', 'ivdirectories' );?>
				</label>
			</div>												
		 </div>			

		 <div class="row">
			<h4  class="col-md-12  "><?php esc_html_e( 'Content Show By Roles', 'ivdirectories' );?></h4>												
		</div>
		
		<div class=" col-md-12  bs-callout bs-callout-info">							
			<?php esc_html_e( 'Select which contents are available for each user role', 'ivdirectories' );?>							
		</div>
			
		<div class="row ">
			<div class="col-md-12 ">
			<table class="table table-bordered table-responsive table-hover ">												  
			  <thead>
				<tr>
				  <th></th>
				  <?php
				  global $wp_roles;
				 
				 foreach ( $wp_roles->roles as $key=>$value ){
					 
					  if($value['name']!='Administrator'){
							echo '<th style="text-align: center;">'.$value['name'].'</th>'; 
						}
					}
					  echo '<th style="text-align: center;">Visitor</th>'; 
				  ?>
				</tr>
			  </thead>
			   <tfoot>
				<tr>
				  <th><?php esc_html_e( 'Check/Uncheck', 'ivdirectories' );?></th>
				  <?php
				  global $wp_roles;
				  
				 foreach ( $wp_roles->roles as $key=>$value ){
					
					  if($value['name']!='Administrator'){
							echo '<td style="text-align: center;"><input onclick="return protect_select_all(\''.$key.'\');" type="checkbox" name="'.$key.'_all" id="'.$key.'_all" value="'.$key.'" class="'.$key.'"></td>'; 
						}
				}
					  echo '<td style="text-align: center;"><input type="checkbox"  onclick="return protect_select_all(\'visitor\');" name="visitor_all" id="visitor_all"  value="visitor_all"  class="visitor"></td>'; 
				  ?>
				</tr>
			  </tfoot>
			  <tbody>
				 <?php 
					$dir_heads[0]='image';
					$dir_heads[1]='description';
					$dir_heads[2]='event';
					$dir_heads[3]='coupon';
					$dir_heads[4]='booking';
					$dir_heads[5]='video';
					$dir_heads[6]='contact info';
					  foreach($dir_heads as $head) { 
							echo'<tr>';
							echo ' <th scope="row">'.$head.'</th> ';
							foreach ( $wp_roles->roles as $key=>$value ){
						
							   if($key!='administrator'){
									  if(isset($store_array[$key]))
										{	if(in_array($head , $store_array[$key])){
												echo '<td style="text-align: center;"><input type="checkbox" name="'.$key.'[]" id="'.$key.'[]"  class="'.$key.'"  value="'.$head.'" checked></td>'; 
											}else{
												echo '<td style="text-align: center;"><input type="checkbox" name="'.$key.'[]" id="'.$key.'[]"  class="'.$key.'"  value="'.$head.'"></td>'; 
											}
											
										}else{ 
											echo '<td style="text-align: center;"><input type="checkbox" name="'.$key.'[]" id="'.$key.'[]"  class="'.$key.'"  value="'.$head.'"></td>'; 
										
										}
							  
								}
							  
							}
						if(isset($store_array['visitor'])){	
							if(in_array($head  , $store_array['visitor'])){
									echo '<td style="text-align: center;"><input type="checkbox" class="visitor" name="visitor[]" id="visitor[]" value="'.$head.'"  checked ></td>';
							}else{
								echo '<td style="text-align: center;"><input type="checkbox" name="visitor[]" id="visitor[]" value="'.$head.'" class="visitor" ></td>';
							}
						}else{
								echo '<td style="text-align: center;"><input type="checkbox" name="visitor[]" id="visitor[]" value="'.$head.'" class="visitor" ></td>';
						
						}		
					echo'</tr>';
					
					}
				 ?> 													
			  </tbody>
			</table>
			</div>			
		</div>	
		<div class="form-group">
			<label  class="col-md-3 control-label"> <?php esc_html_e( 'Already logged In User Message', 'ivdirectories' );?></label>
			<div class="col-md-6">
			<?php
			$login_message=get_option('_iv_visibility_login_message');
			if($login_message=='' ){
				$login_message='Please Upgrade Your Account to View the Content.';
			}												
			$visitor_message=get_option('_iv_visibility_visitor_message');
			if($visitor_message=='' ){
				$visitor_message='Please Login to view the content.';
			}
			?>												
				<input type="text" class="form-control" name="login_message" id="login_message" value="<?php echo esc_html($login_message); ?>" placeholder="Enter Message">
			</div>
		 </div>
		 <div class="form-group">
			<label  class="col-md-3 control-label"> <?php esc_html_e( 'Visitor Message', 'ivdirectories' );?></label>
			<div class="col-md-6">												
				<input type="text" class="form-control" name="visitor_message" id="visitor_message" value="<?php echo esc_html($visitor_message); ?>" placeholder="Enter Message">
			</div>
		 </div>
		
		<div class="form-group">
		<label  class="col-md-3 control-label"> </label>
		<div class="col-md-8">
			
			<button type="button" onclick="return  iv_update_protected_settings();" class="button button-primary"><?php esc_html_e( 'Update', 'ivdirectories' );?></button>
		</div>
	</div>
			
</form>
		
			
		