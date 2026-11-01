<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wp4t_block_theme_menu($owner = 0) {
	global $wpdb, $current_user;
	if(!$owner)
		$owner = $current_user->ID;
	if ( function_exists( 'rsvptoast_get_primary_navigation_id' ) ) {
		$menu_id = (int) rsvptoast_get_primary_navigation_id();
	} else {
		$menu_id = 0;
	}
	if(!$menu_id)
	{
	$link_format = '<!-- wp:navigation-link {"label":"%s","type":"page","id":%d,"url":"%s","kind":"post-type","isTopLevelLink":true} /-->'."\n\n";
	$sql = "SELECT ID FROM $wpdb->posts WHERE post_status='publish' and post_name='calendar' ";
	$calendar_id = $wpdb->get_var($sql);
	$sql = "SELECT ID FROM $wpdb->posts WHERE post_status='publish' and post_name='members' ";
	$members_id = $wpdb->get_var($sql);
	$blog_id = get_option('page_for_posts');
	$home_id = get_option('page_on_front');
	if($home_id) {
		$menu['post_content'] = sprintf($link_format, esc_html__('Home','rsvpmaker-for-toastmasters'),$home_id,site_url());
		if($blog_id)
			$menu['post_content'] .= sprintf($link_format, esc_html__('Blog','rsvpmaker-for-toastmasters'),$blog_id,get_permalink($blog_id));
	}
	else
		$menu['post_content'] = sprintf('<!-- wp:navigation-link {"label":"'.__('Home','rsvpmaker-for-toastmasters').'","type":"custom",url":"%s","kind":"post-type","isTopLevelLink":true} /-->'."\n\n",site_url());
	if($calendar_id)
		$menu['post_content'] .= sprintf($link_format, esc_html__('Calendar','rsvpmaker-for-toastmasters'),$calendar_id,get_permalink($calendar_id));
	else {
		$post = array(
			'post_content' => '<!-- wp:rsvpmaker/upcoming {"calendar":"1","hideauthor":"true"} /-->',
			'post_name'    => 'calendar',
			'post_title'   => 'Calendar',
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_author'  => $owner,
			'ping_status'  => 'closed',
		);
		$calendar_id = wp_insert_post( $post );
		$menu['post_content'] .= sprintf($link_format, esc_html__('Calendar','rsvpmaker-for-toastmasters'),$calendar_id,get_permalink($calendar_id));
	}
	if($members_id)
		$menu['post_content'] .= sprintf($link_format, esc_html__('Members','rsvpmaker-for-toastmasters'),$members_id,get_permalink($members_id));
	else {
		$post = array(
			'post_content' => '<!-- wp:shortcode -->
			[awesome_members comment="This placeholder code displays the member listing"]
			<!-- /wp:shortcode -->',
			'post_name'    => 'members',
			'post_title'   => 'Members',
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_author'  => $owner,
			'ping_status'  => 'closed',
		);
		$members_id = wp_insert_post( $post );
		$menu['post_content'] .= sprintf($link_format, esc_html__('Members','rsvpmaker-for-toastmasters'),$members_id,get_permalink($members_id));
	}
	$menu['post_content'] .= '<!-- wp:navigation-link {"label":"Dashboard","url":"'.admin_url().'","kind":"custom","isTopLevelLink":true} /-->';
	$menu['post_title'] = 'Primary Menu';
	$menu['post_name'] = 'primary-menu';
	$menu['post_status'] = 'publish';
	$menu['post_type'] = 'wp_navigation';
	$menu['post_author'] = $owner;
	$menu_id = wp_insert_post($menu);
	if ( $menu_id && ! is_wp_error( $menu_id ) && function_exists( 'rsvptoast_set_primary_navigation_id' ) ) {
		rsvptoast_set_primary_navigation_id( (int) $menu_id );
	}
	}
return $menu_id;
}
function check_toastmasters_logo_header( $owner = 0 ) {
	$logo_id = (int) get_option( 'site_logo' );

	// Only download the default logo when no valid image attachment is configured.
	if ( ! $logo_id || ! wp_attachment_is_image( $logo_id ) ) {
		$logo_id = media_sideload_image(
			'https://toastmost.org/tmbranding/toastmasters-75.png',
			0,
			'Toastmasters logo',
			'id'
		);

		// Do not save a WP_Error object when the download fails.
		if ( ! is_wp_error( $logo_id ) ) {
			update_option( 'site_logo', (int) $logo_id );
		}
	}

	if ( function_exists( 'rsvptoast_get_primary_navigation_id' ) ) {
		$nav_menu_id = (int) rsvptoast_get_primary_navigation_id();
	} else {
		$nav_menu_id = 0;
	}

	if ( ! $nav_menu_id ) {
		wp4t_block_theme_menu( $owner );
	}
}
add_action('admin_init','check_toastmasters_logo_header');