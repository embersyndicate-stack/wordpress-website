<?php
	$main_class = new wp_iv_directories;
	wp_enqueue_style('admin-directory_pro', wp_iv_directories_URLPATH . 'admin/files/css/admin.css');
	wp_enqueue_style('vue-admin', wp_iv_directories_URLPATH . 'admin/files/css/vue-admin.css');
?>	
<div class="bootstrap-wrapper">
	<div class=" container-fluid">	
		<div class="directory_pro-admin-header ">
			<div class="directory_pro-admin-header-logo">
				<img src="<?php echo wp_iv_directories_URLPATH."assets/images/DirectoryPro.png";?>" alt="directory_pro Logo">
				<span class="directory_pro-admin-header-version"><?php echo esc_html($main_class->version); ?></span>
			</div>
			<div class="directory_pro-admin-header-menu">
				<div class="menu-item">
					<div class="menu-icon">
						<span class="dashicons dashicons-editor-help"></span>
						<div class="dropdown">
							<h3><?php  esc_html_e('Get Help','ivdirectories'); ?></h3>
							<div class="list-item">  
							
							 <a href="<?php echo esc_url('https://www.youtube.com/playlist?list=PLLRcfoNnzUb6_TAN0w7_jtTQCyFw3xRfI');?>" target="_blank">
									<span class="directory_pro-icon">
										<span class="dashicons dashicons-video-alt3"></span>
									</span>
									<?php  esc_html_e('Video Tutorial','ivdirectories'); ?>
								</a>
								
								<a href="<?php echo esc_url('https://e-plugins.com/support/');?>" target="_blank">
									<span class="directory_pro-icon">
										<span class="dashicons dashicons-admin-comments"></span>
									</span>
									<?php  esc_html_e('Get Support','ivdirectories'); ?>
								</a>
								<a href="<?php echo esc_url('http://help.eplug-ins.com/dirprodoc/');?>" target="_blank">
									<div class="directory_pro-icon">
										<span class="dashicons dashicons-media-document"></span>
									</div>
									<?php  esc_html_e('Documentation','ivdirectories'); ?>
								</a>
								
								<a href="http://help.eplug-ins.com/dirprodoc/pages/faq.html" target="_blank">
									<div class="directory_pro-icon">
										<span class="dashicons dashicons-admin-comments"></span>
									</div>
								<?php  esc_html_e('FAQ','ivdirectories'); ?>
								</a>
								<a href="<?php echo esc_url('http://directorypro.eplug-ins.com/request-a-feature/');?>" target="_blank">
									<div class="directory_pro-icon">
										<span class="dashicons dashicons-lightbulb"></span>
									</div>
								<?php  esc_html_e('Request a Feature  ','ivdirectories'); ?>                      </a>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
		
	