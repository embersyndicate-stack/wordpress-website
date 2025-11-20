<?php
	wp_enqueue_style('multiselect-css', wp_iv_directories_URLPATH . 'admin/files/css/jquery.multiselect.css');
	wp_enqueue_script('multiselect-js', wp_iv_directories_URLPATH . 'admin/files/js/jquery.multiselect.js');
	global $wpdb;
	global $current_user;
	global $wp_roles;
	$ii=1;
?>		
<form id="dir_fields" name="dir_fields" class="form-horizontal" role="form" onsubmit="return false;">	
	<div class="panel panel-info">	
		<div class="panel-body">
			<table id="all_fieldsdatatable" name="all_fieldsdatatable"  class="display table" width="100%">					
				<thead>
					<tr>
						<th > <?php  esc_html_e('Input Name','ivdirectories')	;?> </th>
						<th > <?php  esc_html_e('Label','ivdirectories')	;?> </th>
						<th> <?php  esc_html_e('Type','ivdirectories')	;?> </th>
						<th> <?php  esc_html_e('Value [Dropdown,checkbox & Radio Button]','ivdirectories')	;?> </th>
						<th> <?php  esc_html_e('Fileld for User Role','ivdirectories')	;?> </th>	
						<th><?php  esc_html_e('Action','ivdirectories')	;?></th>
					</tr>
				</thead>
				<tbody>							
					<?php
						//update_option('iv_directories_fields', '');
						$default_fields = array();
						$field_set=get_option('iv_directories_fields' );
						if($field_set!=""){
							$default_fields=get_option('iv_directories_fields' );
							}else{
							$default_fields['business_type']='Business Type';
							$default_fields['main_products']='Main Products';
							$default_fields['number_of_employees']='Number Of Employees';
							$default_fields['main_markets']='Main Markets';
							$default_fields['total_annual_sales_volume']='Total Annual Sales Volume';	
						}
						$i=0;								
						$field_type=  	get_option( 'iv_membership_field_type' );
						$field_type_value=  	get_option( 'iv_membership_field_type_value' );
						$field_type_roles=  	get_option( 'iv_membership_field_type_roles' );
						$sign_up_array=  get_option( 'iv_membership_signup_fields' );
						$myaccount_fields_array=  get_option( 'iv_membership_myaccount_fields' );
						$require_array=  get_option( 'iv_membership_signup_require' );								
						foreach ( $default_fields as $field_key => $field_value ) {
							$sign_up='';									
							if(isset($sign_up_array[$field_key]) && $sign_up_array[$field_key] == 'yes') {
								$sign_up=$sign_up_array[$field_key] ;
							}
							$require='';
							if(isset($require_array[$field_key]) && $require_array[$field_key] == 'yes') {
								$require=$require_array[$field_key];
							}
							$myaccount_one='';									
							if(isset($myaccount_fields_array[$field_key]) && $myaccount_fields_array[$field_key] == 'yes') {
								$myaccount_one=$myaccount_fields_array[$field_key];
							}
						?>
						<tr  id="wpdatatablefield_<?php echo esc_attr($i);?>">
							<td style="width:15%">
								<input type="text" class="form-control" name="meta_name[]" id="meta_name[]" value="<?php echo esc_attr($field_key); ?>"> 
							</td>
							<td style="width:15%">
								<input type="text" class="form-control" name="meta_label[]" id="meta_label[]" value="<?php echo esc_attr($field_value);?>" >
							</td>
							<td id="inputtypell_<?php echo esc_attr($i);?>" style="width:10%">
								<?php $field_type_saved= (isset($field_type[$field_key])?$field_type[$field_key]:'' );?>
								<select class="form-select" name="field_type[]" id="field_type[]">
									<option value="text" <?php echo ($field_type_saved=='text'? "selected":'');?> ><?php esc_html_e('Text','ivdirectories');?></option>
									<option value="textarea" <?php echo ($field_type_saved=='textarea'? "selected":'');?> ><?php esc_html_e('Text Area','ivdirectories');?></option>
									<option value="dropdown" <?php echo ($field_type_saved=='dropdown'? "selected":'');?> ><?php esc_html_e('Dropdown','ivdirectories');?></option>
									<option value="radio" <?php echo ($field_type_saved=='radio'? "selected":'');?> ><?php esc_html_e('Radio button','ivdirectories');?></option>
									<option value="datepicker" <?php echo ($field_type_saved=='datepicker'? "selected":'');?> ><?php esc_html_e('Date Picker','ivdirectories');?></option>
									<option value="checkbox" <?php echo ($field_type_saved=='checkbox'? "selected":'');?> ><?php esc_html_e('Checkbox','ivdirectories');?></option>
									<option value="url" <?php echo ($field_type_saved=='url'? "selected":'');?> ><?php esc_html_e('URL','ivdirectories');?></option>
								</select>
							</td>
							<td style="width:25%">
								<textarea class="form-control" rows="3" name="field_type_value[]" id="field_type_value[]" placeholder="<?php  esc_html_e('Separated by comma','ivdirectories');?> "><?php echo esc_attr((isset($field_type_value[$field_key])?$field_type_value[$field_key]:''));?></textarea>
							</td>
							<td id="roleall_<?php echo esc_attr($i);?>">									
								<?php $field_user_role_saved= $field_type_roles[$field_key];
									if($field_user_role_saved==''){$field_user_role_saved=array('all');}
								?>									
								<select name="field_user_role<?php echo esc_attr($i);?>[]" multiple="multiple" class="form-select" size="6">
									<option value="all" <?php echo (in_array('all',$field_user_role_saved)? "selected":'');?>> <?php esc_html_e('All Users','ivdirectories');?> </option>
									<?php										
										foreach ( $wp_roles->roles as $key_role=>$value_role ){?>
										<option value="<?php echo esc_attr($key_role); ?>" <?php echo (in_array($key_role,$field_user_role_saved)? "selected":'');?>> <?php echo esc_html($key_role);?> </option>
										<?php												
										}
									?>
								</select>
							</td>
							<td style="width:5%">
								<button class="btn btn-danger btn-xs" onclick="return iv_remove_field('<?php echo esc_attr($i); ?>');"><?php esc_html_e('Delete','ivdirectories');?> </button>
							</td>
						</tr>	
						<?php
							$i++;
						}
					?>
				</tbody>
				<tfoot>
					<tr>
						<th> <?php  esc_html_e('Input Name','ivdirectories')	;?> </th>
						<th> <?php  esc_html_e('Label','ivdirectories')	;?> </th>
						<th> <?php  esc_html_e('Type','ivdirectories')	;?> </th>
						<th> <?php  esc_html_e('Value[Dropdown,checkbox & Radio Button]','ivdirectories')	;?> </th>
						<th> <?php  esc_html_e('Fileld for User Role','ivdirectories');?> </th>	
						<th><?php  esc_html_e('Action','ivdirectories')	;?></th>
					</tr>
				</tfoot>
			</table>
			<div id="custom_field_div">
			</div>
			<div class="col-xs-12">
				<button class="btn btn-warning " onclick="return iv_add_field();"><?php esc_html_e('Add More Field','ivdirectories');?></button>
			</div>
		</div>
	</div>
</form>		
<div class="row">					
	<div class="col-xs-12">					
		<div align="center">
			<div id="loading"></div>	
			<div id="success_message_profile">	</div>	
			<button class="button button-primary " onclick="return update_dir_fields();"><?php esc_html_e( 'Save & Update', 'ivdirectories' );?> </button>
		</div>
		<p>&nbsp;</p>
	</div>
</div>
<?php
	wp_enqueue_script('wp-iv_directories-dashboard5', wp_iv_directories_URLPATH.'admin/files/js/profile-fields.js', array('jquery'), $ver = true, true );
	wp_localize_script('wp-iv_directories-dashboard5', 'profile_data', array( 			'ajaxurl' 			=> admin_url( 'admin-ajax.php' ),
	'loading_image'		=> '<img src="'.wp_iv_directories_URLPATH.'admin/files/images/loader.gif">',
	'redirecturl'	=>  wp_iv_directories_ADMINPATH.'admin.php?&page=wp-iv_directories-settings',
	'adminnonce'=> wp_create_nonce("admin"),
	'pii'	=>$ii,
	'pi'	=> $i,
	"sProcessing"=>  esc_html__('Processing','ivdirectories'),
	"sSearch"=>   esc_html__('Search','ivdirectories'),
	"lengthMenu"=>   esc_html__('Display _MENU_ records per page','ivdirectories'),
	"zeroRecords"=>  esc_html__('Nothing found - sorry','ivdirectories'),
	"info"=>  esc_html__('Showing page _PAGE_ of _PAGES_','ivdirectories'),
	"infoEmpty"=>   esc_html__('No records available','ivdirectories'),
	"infoFiltered"=>  esc_html__('(filtered from _MAX_ total records)','ivdirectories'),
	"sFirst"=> esc_html__('First','ivdirectories'),
	"sLast"=>  esc_html__('Last','ivdirectories'),
	"sNext"=>     esc_html__('Next','ivdirectories'),
	"sPrevious"=>  esc_html__('Previous','ivdirectories'),
	) );
?>	