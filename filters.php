<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'jetpack_seo_meta_tags', 'wp4t_members_only_jetpack' );
add_filter( 'excerpt_more', 'toast_excerpt_more' );
add_filter( 'user_contactmethods', 'wp4t_awesome_contactmethod', 1000, 1 );

function wptmagenda_menu( $post_id, $frontend = true ) {
	global $post, $rsvp_options;
	$post       = get_post( $post_id );
	$permalink  = get_permalink( $post_id );
	$permalink .= strpos( $permalink, '?' ) ? '&' : '?';
	$link       = '';
	$link .= wp4t_tm_grant_privacy_permission_ui(true);
	if ( $frontend ) {
		$link .= wp4t_rsvpmaker_agenda_notifications( $permalink );
	}
	$agenda_lock = wp4t_is_agenda_locked();
	$blank = ( $frontend ) ? '' : ' target="_blank" ';
	// defaults 'edit_signups' => 'read','email_list' => 'read','edit_member_stats' => 'edit_others_posts','view_reports' => 'read','view_attendance' => 'read','agenda_setup' => 'edit_others_posts'
	$security = wp4t_get_tm_security();
	$link .= '<div id="cssmenu"><ul>';
	if ( $frontend ) {
		$events = future_toastmaster_meetings();
		if ( sizeof($events) > 1) {
			$event = $events[0];
			if($event->ID == $post->ID)
				array_shift($events);
			foreach ( $events as $index => $event ) {
				if($index == 0)
					$link .= '<li class="has-sub"><a href="' . rsvpmaker_permalink_query( $event->ID ).'">' . esc_html__( 'Next Meeting', 'rsvpmaker-for-toastmasters' ) . '</a><ul>';
				if($event->ID == $post->ID)
					continue;
				$link .= '<li><a href="' . rsvpmaker_permalink_query( $event->ID ) . '"' . $blank . '>' . rsvpmaker_date( $rsvp_options['short_date'], (int) $event->ts_start ) . '</a></li>';
			}
		$link .= '</ul></li>';
		}
		elseif (current_user_can( 'edit_rsvpmakers' ) ) {
			$template_id = get_post_meta( $post->ID, '_meet_recur', true );
			if($template_id) {
				$add = admin_url('edit.php?post_type=rsvpmaker&page=rsvpmaker_template_list&t='.$template_id);
				$link .= '<li><a href="' . $add . '">' . esc_html__( 'Add Meetings from Template', 'rsvpmaker-for-toastmasters' ) . '</a></li>';
			}
		}
	}
	$link .= '<li class="has-sub"><a target="_blank" href="' . $permalink . 'print_agenda=1">' . esc_html__( 'Agenda', 'rsvpmaker-for-toastmasters' ) . '</a><ul> ';
	$link .= '<li><a  target="_blank" href="' . $permalink . 'print_agenda=1">' . esc_html__( 'Print Agenda', 'rsvpmaker-for-toastmasters' ) . '</a></li>';
	$link     .= '<li><a target="_blank" href="' . $permalink . 'show_agenda=1">' . esc_html__( 'Show Agenda', 'rsvpmaker-for-toastmasters' ) . '</a></li>';
	if ( ! get_option( 'wp4toastmasters_intros_on_agenda' ) ) {
		$link .= '<li><a target="_blank" href="' . $permalink . 'show_agenda=1&showintros=1">' . esc_html__( 'Show with Introductions', 'rsvpmaker-for-toastmasters' ) . '</a></li>';
	}
	$link    .= '<li><a target="_blank" href="' . $permalink . 'show_agenda=1&contacts=1">' . esc_html__( 'Agenda with Contacts', 'rsvpmaker-for-toastmasters' ) . '</a></li>';
	$link    .= '<li><a target="_blank" href="' . $permalink . 'intros=show">' . esc_html__( 'Speech Introductions', 'rsvpmaker-for-toastmasters' ) . '</a></li>';
	
	$link .= '<li><a  target="_blank" href="' . $permalink . 'email_agenda=1">' . esc_html__( 'Email Agenda', 'rsvpmaker-for-toastmasters' ) . '</a></li>';
	$link .= '<li><a  target="_blank" href="' . $permalink . 'email_agenda=1&role_only=1">' . esc_html__( 'Email (roles only)', 'rsvpmaker-for-toastmasters' ) . '</a></li>';
	
	$link     .= '<li><a target="_blank" href="' . $permalink . 'print_agenda=1&word_agenda=1">' . esc_html__( 'Export to Word', 'rsvpmaker-for-toastmasters' ) . '</a></li>';
	$link     .= '<li><a target="_blank" href="' . $permalink . 'show_agenda=1&simple=1">' . esc_html__( 'Simple Copy and Paste', 'rsvpmaker-for-toastmasters' ) . '</a></li>';
	$link    .= '<li><a target="_blank" href="' . $permalink . 'scoring=dashboard">' . esc_html__( 'Contest Scoring Dashboard', 'rsvpmaker-for-toastmasters' ) . '</a></li>';
	$link    .= '<li><a target="_blank" href="' . $permalink . 'mvote=1">' . esc_html__( "Vote Counter's Tool", 'rsvpmaker-for-toastmasters' ) . '</a></li>';
	$link .= '<li class="last"><a target="_blank" href="' . $permalink . 'timer=1">' . esc_html__( 'Online Timer', 'rsvpmaker-for-toastmasters' ) . '</a></li></ul></li>';
	$template_id = get_post_meta( $post->ID, '_meet_recur', true );
	if ( current_user_can( $security['agenda_setup'] ) ) {
		$agenda_menu[ esc_html__( 'Setup', 'rsvpmaker-for-toastmasters' ) ] = admin_url( 'post.php?action=edit&post=' . $post->ID );
		if ( $template_id ) {
			$agenda_menu[ esc_html__( 'Setup: Template', 'rsvpmaker-for-toastmasters' ) ] = admin_url( 'post.php?action=edit&post=' . $template_id );
		}
	}
	if ( current_user_can( 'edit_others_posts' ) ) {
		if ( $agenda_lock ) {
			$agenda_menu[ esc_html__( 'Unlock Agenda', 'rsvpmaker-for-toastmasters' ) ]              = $permalink . 'lock=unlockall';
			$agenda_menu[ esc_html__( 'Unlock Agenda (Admin Only)', 'rsvpmaker-for-toastmasters' ) ] = $permalink . 'lock=unlockadmin';
		} else {
			$post_lock = get_post_meta( $post->ID, 'agenda_lock', true );
			if ( strpos( $post_lock, 'admin' ) ) {
				$agenda_menu[ esc_html__( 'Unlock Agenda for All', 'rsvpmaker-for-toastmasters' ) ] = $permalink . 'lock=unlockall';
			}
			$agenda_menu[ esc_html__( 'Lock Agenda', 'rsvpmaker-for-toastmasters' ) ]                    = $permalink . 'lock=on';
			$agenda_menu[ esc_html__( 'Lock Agenda (Except for Admin)', 'rsvpmaker-for-toastmasters' ) ] = $permalink . 'lock=lockexceptadmin';
		}
	}
	if ( current_user_can( $security['edit_signups'] ) ) {
		// if(!function_exists('do_blocks'))
		// $agenda_menu[__('Agenda Timing','rsvpmaker-for-toastmasters')] = admin_url('edit.php?post_type=rsvpmaker&page=agenda_timing&post_id='.$post->ID);
		if ( $template_id && current_user_can( $security['agenda_setup'] ) ) {
			// if(!function_exists('do_blocks'))
			// $agenda_menu[__('Agenda Timing: Template','rsvpmaker-for-toastmasters')] = admin_url('edit.php?post_type=rsvpmaker&page=agenda_timing&post_id='.$template_id);
			$agenda_menu[ esc_html__( 'Switch Template', 'rsvpmaker-for-toastmasters' ) ] = admin_url( 'edit.php?post_type=rsvpmaker&page=rsvpmaker_template_list&apply_target=' . $post->ID . '&apply_current=' . $template_id . '#applytemplate' );
		}
		if ( current_user_can( 'edit_others_rsvpmakers' ) ) {
			$agenda_menu[ esc_html__( 'Agenda Layout', 'rsvpmaker-for-toastmasters' ) ] = $permalink . 'agenda_layout=1';
		}
		if ( current_user_can( 'manage_options' ) ) {
			$agenda_menu[ esc_html__( 'Update Officers List', 'rsvpmaker-for-toastmasters' ) ] = admin_url('options-general.php?page=wp4toastmasters_settings#officers');
		}
	}
	if ( ! empty( $agenda_menu ) ) {
		$size        = sizeof( $agenda_menu );
		$linkcounter = 1;
		foreach ( $agenda_menu as $label => $agenda_link ) {
			if ( $linkcounter == 1 ) {
				if ( $size == 1 ) {
					$link .= sprintf( '<li><a href="%s">%s</a></li>', $agenda_link, $label );
				} else {
					$link .= sprintf( '<li class="has-sub"><a href="%s">%s</a><ul>', $agenda_link, $label );
				}
			} else {
				if ( $linkcounter == $size ) {
					$link .= sprintf( '<li class="last"><a href="%s">%s</a></li></ul></li>', $agenda_link, $label );
				} else {
					$link .= sprintf( '<li><a href="%s">%s</a></li>', $agenda_link, $label );
				}
			}
				$linkcounter++;
		}
	}
	if ( current_user_can( 'edit_signups' ) ) {
		$link .= '<li class="has-sub"><a target="_blank" href="' . site_url( '?signup2=1' ) . '">' . esc_html__( 'Signup Sheet', 'rsvpmaker-for-toastmasters' ) . '</a><ul><li><a target="_blank" href="' . site_url( '?wp4t_signup_sheet_editor=1' ) . '">' . esc_html__( 'Edit Signups (multiple weeks)', 'rsvpmaker-for-toastmasters' ) . '</a></li>'.wpt_clipboard_links().'</ul></li>';
	} else {
		$link .= '<li class="last"><a target="_blank" href="' . site_url( '?signup2=1' ) . '">' . esc_html__( 'Signup Sheet', 'rsvpmaker-for-toastmasters' ) . '</a></li>';
	}
	if ( $frontend ) {
		$link .= '<li class="last"><a  target="_blank" href="' . admin_url( 'admin.php?page=toastmasters_planner' ) . '">' . esc_html__( 'Planner', 'rsvpmaker-for-toastmasters' ) . '</a></li>';
	}
	$link .= '</ul></div>';
	if ( $agenda_lock ) {
		$link .= '<p style="margin: 10px; padding: 5px; border: thin dotted red;">Agenda is locked against changes and can only be unlocked by an administratoradministrator/manager/editor.</p>';
	} elseif ( ! empty( $post_lock ) && strpos( $post_lock, 'admin' ) ) {
		$link .= '<p style="margin: 10px; padding: 5px; border: thin dotted red;">Agenda is locked (except for administrator/manager/editor).</p>';
	}
$site = wp_parse_url( home_url( '/' ), PHP_URL_HOST );

$timer_url = add_query_arg(
    array( 'v' => '1', 'site' => $site ),
    'https://speaking.app/tools/speech-timer/import/toastmost'
);

$counter_url = add_query_arg(
    array( 'v' => '1', 'site' => $site ),
    'https://speaking.app/tools/filler-counter/import/toastmost'
);
$link .= sprintf('<details><summary>Integration: speaking.app</summary><div style="border: thin solid gray; padding: 10px;"><p>Toastmost supports an <a href="https://speaking.app/integrations/toastmost" target="_blank" rel="noopener">integration</a> with speaking.app for additional tools that work with the agenda.</p><ul><li><a href="%s" target="_blank" rel="noopener">speaking.app Speech Timer</a></li><li><a href="%s" target="_blank" rel="noopener">speaking.app Ah-Counter</a></li></ul></details>',$timer_url,$counter_url);

	return $link;
}
function wp4t_vuser_cookie_name() {
	return 'wp4t_vuser';
}

function wp4t_vuser_cookie_sign( $user_id, $expires ) {
	return hash_hmac( 'sha256', $user_id . '|' . $expires, wp_salt( 'auth' ) );
}

function wp4t_vuser_issue_cookie( $user_id, $ttl = 1800 ) {
	$user_id = (int) $user_id;
	if ( $user_id < 1 ) {
		return;
	}
	$expires = time() + (int) $ttl;
	$token   = $user_id . ':' . $expires . ':' . wp4t_vuser_cookie_sign( $user_id, $expires );
	setcookie(
		wp4t_vuser_cookie_name(),
		$token,
		$expires,
		COOKIEPATH,
		COOKIE_DOMAIN,
		is_ssl(),
		true
	);
	$_COOKIE[ wp4t_vuser_cookie_name() ] = $token;
}

function wp4t_vuser_clear_cookie() {
	setcookie( wp4t_vuser_cookie_name(), '', time() - HOUR_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
	unset( $_COOKIE[ wp4t_vuser_cookie_name() ] );
}

function wp4t_vuser_user_from_cookie() {
	if ( empty( $_COOKIE[ wp4t_vuser_cookie_name() ] ) ) {
		return 0;
	}
	$parts = explode( ':', wp_unslash( $_COOKIE[ wp4t_vuser_cookie_name() ] ), 3 );
	if ( 3 !== count( $parts ) ) {
		return 0;
	}
	$user_id = (int) $parts[0];
	$expires = (int) $parts[1];
	$sig     = sanitize_text_field( $parts[2] );
	if ( $user_id < 1 || $expires < time() ) {
		return 0;
	}
	$expected = wp4t_vuser_cookie_sign( $user_id, $expires );
	if ( ! hash_equals( $expected, $sig ) ) {
		return 0;
	}
	return $user_id;
}

function wp4t_vuser_validate_url_code() {
	if ( ! isset( $_GET['vuser'] ) || strpos( $_GET['vuser'], ':' ) === false ) {
		return 0;
	}
	$parts   = explode( ':', wp_unslash( $_GET['vuser'] ), 2 );
	$user_id = (int) $parts[0];
	$code    = sanitize_text_field( $parts[1] );
	$check   = (string) get_user_meta( $user_id, '_vuser_code', true );
	if ( $user_id > 0 && ! empty( $check ) && hash_equals( $check, $code ) ) {
		return $user_id;
	}
	return 0;
}

function wp4t_vuser_context_user_id( $expected_user_id = 0 ) {
	global $post;
	if ( empty( $post ) || 'tmminutes' !== $post->post_type ) {
		return 0;
	}
	$user_id = wp4t_vuser_validate_url_code();
	if ( ! $user_id ) {
		return 0;
	}
	if ( $expected_user_id && (int) $expected_user_id !== (int) $user_id ) {
		return 0;
	}
	return $user_id;
}

add_action( 'admin_init', function() {
	$marker_user_id = wp4t_vuser_user_from_cookie();
	if ( $marker_user_id && is_user_logged_in() && (int) get_current_user_id() === (int) $marker_user_id ) {
		wp_logout();
	}
	if ( $marker_user_id || ! empty( $_COOKIE[ wp4t_vuser_cookie_name() ] ) ) {
		wp4t_vuser_clear_cookie();
	}
}, 1 );

add_action('wp', function() {
	$marker_user_id = wp4t_vuser_user_from_cookie();

	if ( is_user_logged_in() ) {
		if ( ! $marker_user_id ) {
			return;
		}
		if ( (int) get_current_user_id() !== (int) $marker_user_id || ! wp4t_vuser_context_user_id( $marker_user_id ) ) {
			wp_logout();
			wp4t_vuser_clear_cookie();
		}
		return;
	}

	if ( ! $marker_user_id && ! empty( $_COOKIE[ wp4t_vuser_cookie_name() ] ) ) {
		wp4t_vuser_clear_cookie();
	}

	$user_id_from_url = wp4t_vuser_context_user_id();
	if ( ! $user_id_from_url ) {
		return;
	}

	wp_set_current_user( $user_id_from_url );
	wp_set_auth_cookie( $user_id_from_url, false, is_ssl() );
	wp4t_vuser_issue_cookie( $user_id_from_url );
});

add_filter('the_title', function($title) {
	global $post;
	if((isset($_GET['mvote']) || isset($_GET['meetingvote'])) && is_object($post) && isset($post->post_type) && $post->post_type == 'tmminutes') {
		$title = 'Member Vote';
	}
	return $title;
});

//wp4toastmasters_event_content
add_filter( 'the_content', function ( $content ) {
	//return var_export( $_GET, true ) . $content;
	global $post;
	if ( ! is_object( $post ) ) {
		return $content;
	}
	$post_id = isset($_GET['post_id']) ? (int) $_GET['post_id'] : ( isset( $post->ID ) ? (int) $post->ID : 0 );
	$reactdiv ='';
	$promo = '';
	if('rsvpmaker_template' == $post->post_type)
		return '<div  id="react-agenda" '.wp4t_get_to_attributes().' post_id="'.$post_id.'">Loading ...</div>';
	if((isset($_GET['mvote']) || isset($_GET['meetingvote'])) && $post->post_type == 'tmminutes') {
		return '<div id="react-agenda" mode="meeting_vote" style="margin-bottom: 200px;" post_id="'.$post_id.'" >Loading ...</div>';
	}
	if ( ! strpos( $_SERVER['REQUEST_URI'], 'rsvpmaker' ) || is_admin() ) {
		return $content;
	}
	//don't want to clog memory with speech lookups
	wp_suspend_cache_addition(true);
	if(isset($_REQUEST['oneclick']))
		return wpt_oneclick_signup();
	if(isset($_POST['oneclickrole'])) {
		return wpt_oneclick_signup_post();
	}
	if ( isset( $_GET['clipboard'] ) ) {
		return wpt_clipboard();
	}
	
	global $post, $rsvp_options, $current_user;
	$link = $output = '';
	if ( isset( $_REQUEST['recommendation'] ) ) {
		if ( $_REQUEST['recommendation'] == 'success' ) {
			$link = '<div style="border: thin solid #00F; padding: 10px; margin: 10px; background-color: #eee;">' . esc_html__( 'You have accepted a role for this meeting. Thanks!', 'rsvpmaker-for-toastmasters' ) . '</div>';
		} elseif ( $_REQUEST['recommendation'] == 'code_error' ) {
			$link = '<div style="border: thin solid #F00; padding: 10px; margin: 10px; background-color: #eee;">' . esc_html__( 'Oops, something went wrong with the automatic sign up. Please sign in with your password to take a role', 'rsvpmaker-for-toastmasters' ) . '</div>';
		} else {
			$link = '<div style="border: thin solid #F00; padding: 10px; margin: 10px; background-color: #eee;">' . esc_html__( 'Oops, someone else took that role first. Sign in to take any other open role listed below', 'rsvpmaker-for-toastmasters' ) . '</div>';
		}
	}
	if ( ( $post->post_type != 'rsvpmaker' ) || ! is_wp4t() ) {
		return $content;
	}
	$permalink = rsvpmaker_permalink_query( $post->ID );
	if ( isset( $_REQUEST['print_agenda'] ) || isset( $_REQUEST['show_agenda'] ) || rsvpmaker_is_email_context() ) {
	} 
	elseif(isset($_GET['evalme'])) {
		// && (!is_user_logged_in() || !wp4t_is_club_member())
		if(!is_user_logged_in()) {
			$link = sprintf('<p>If you are a member with a password, please <a href="%s">log in</a></p>',wp_login_url(get_permalink().'?evalme='.$_GET['evalme']));
		}
		$link .= '<div  id="react-agenda" '.wp4t_get_to_attributes('evaluation').' post_id="'.$post_id.'" >Loading ...</div>';
		return $link;
	}
	elseif(isset($_GET['mvote']) || isset($_GET['meetingvote'])) {
		if(wp4t_is_club_member())
			$link .= '<div id="react-agenda" mode="voting" style="margin-bottom: 200px;" post_id="'.$post_id.'" >Loading ...</div>';
		else
			$link .= '<div id="react-agenda" mode="meeting_vote" style="margin-bottom: 200px;" post_id="'.$post_id.'" >Loading ...</div>';
		return $link;
	}
	elseif ( ! wp4t_is_club_member() && ! current_user_can('manage_network') ) {
		if(strpos($post->post_content,'<hr')) {
			$parts = explode('<hr',$content);//code rendered on page
			$content = sprintf( '<div id="agendalogin"><a href="%s">' . esc_html__( 'Login to Sign Up for Roles', 'rsvpmaker-for-toastmasters' ) . '</a> or <a href="%s">' . esc_html__( 'View Agenda', 'rsvpmaker-for-toastmasters' ) . '</a></div>', site_url() . '/wp-login.php?redirect_to='. urlencode($permalink ), site_url() . '/wp-login.php?redirect_to='. urlencode($permalink . 'show_agenda=1' ));
			$content .= $parts[0];
			return $content;
		}
		$link .= sprintf( '<div id="agendalogin"><a href="%s">' . esc_html__( 'Login to Sign Up for Roles', 'rsvpmaker-for-toastmasters' ) . '</a> or <a href="%s">' . esc_html__( 'View Agenda', 'rsvpmaker-for-toastmasters' ).'</a></div>', site_url() . '/wp-login.php?redirect_to=' . urlencode( $permalink ), $permalink . 'show_agenda=1' );
	} else {
		$link .= wptmagenda_menu( $post->ID );
		$shown = empty($_GET['app_promo']) ? get_user_meta($current_user->ID, 'app_promo_shown', true) : false;
		if(empty($shown)) {
			update_user_meta($current_user->ID, 'app_promo_shown', 1);
			$link .= '<p><a href="'.admin_url('admin.php?page=wp4t_enable_mobile').'">'. esc_html__( 'NEW: Try the Mobile App!', 'rsvpmaker-for-toastmasters' ). '</a></p>';
			$link .= '<p><iframe width="560" height="315" src="https://www.youtube.com/embed/f19zh25JRco?si=jKbEC1HyRSA3cHK-" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></p>';
			$link .= '<p>Visit the <a href="'.admin_url('admin.php?page=wp4t_enable_mobile').'">app setup page</a> from your phone or search the app store for "toastmost"</p>';
			}
		else {
			$link .= '<p><a href="'.admin_url('admin.php?page=wp4t_enable_mobile').'">'. esc_html__( 'Try the Mobile App!', 'rsvpmaker-for-toastmasters' ). '</a> | <a href="?app_promo=1">'. esc_html__( 'Video Demo', 'rsvpmaker-for-toastmasters' ). '</a></p>';
		}
		if(function_exists('create_block_toastmasters_dynamic_agenda_block_init')) {
			if(isset($_GET['revert_by_default']) && current_user_can('manage_options')) {
				$revert_default = ('on' == $_GET['revert_by_default']);
				update_option('toast_revert_default',$revert_default);
			}
			else
				$revert_default = get_option('toast_revert_default');
			if((current_user_can('manage_network') || wp4t_is_club_member()) && !isset($_GET['revert']) && !$revert_default) {
				$reactdiv = '<div id="react-agenda" '.wp4t_get_to_attributes().' post_id="'.$post_id.'" >Loading ...</div>';
				$parts = explode('<!-- wp:wp4toastmasters',$content);
				$content = '';
				if(!empty($parts[0]))
					$promo = $parts[0];
			}
		}	
		$link .= sprintf( '<input type="hidden" id="editor_id" value="%s" />', $current_user->ID );
		if ( isset( $_REQUEST['assigned_open'] ) && current_user_can( 'edit_signups' ) ) {
			$link .= "\n" . sprintf( '<div style="margin-top: 10px; margin-bottom: 10px;"><a href="%s">%s</a></div>', $permalink . 'assigned_open=1&email_me=1', esc_html__( 'Email to me', 'rspmaker-for-toastmasters' ) ) . "\n";
			$link .= wp4t_assigned_open();
			$link .= rsvp_report_this_post();
			return $link;
		}
		if ( isset( $_POST['editor_suggest'] ) && wp_verify_nonce( isset( $_REQUEST[ RSVPMAKER_NONCE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ RSVPMAKER_NONCE_FIELD ] ) ) : '',RSVPMAKER_NONCE_ACTION) ) {
			foreach ( $_POST['editor_suggest'] as $name => $value ) {
				$name = sanitize_text_field($name);
				$value = sanitize_text_field($value);
				$count = (int) $_POST['editor_suggest_count'][ $name ];
				if ( $value < 1 ) {
					continue;
				}
				wp4t_tm_recommend_send( $name, $value, $permalink, $count, $post->ID, $current_user->ID );
			}
		}
		$logged = (int) get_option( '_tm_updates_logged' );
		if ( $logged > time() ) {
			// displayed up to 2 minutes after updates logged
			$output .= sprintf( '<p style="border: thin dotted #000; padding: 5px;"><a href="%s">%s</a></p>', admin_url( 'admin.php?page=toastmasters_activity_log' ), esc_html__( 'View log of assignments and recommendations.', 'rsvpmaker-for-toastmasters' ) );
		}
	}
	if(isset($_GET['edit_roles_new'])) 
		$link .= '<input type="hidden" id="edit_roles_new" value="1" >';
	if(wp4t_hour_past($post->ID)) {
	if(current_user_can( 'edit_member_stats' )) {
		$link .= sprintf('<h3>%s - <a href="%s">%s</a></h3>', esc_html__('Role data archived','rsvpmaker-for-toastmasters'),admin_url('admin.php?page=toastmasters_reconcile&post_id='.$post->ID), esc_html__('Edit','rsvpmaker-for-toastmasters'));
	}
	else {
		$link .= sprintf('<h3>%s</h3>', esc_html__('Role data archived','rsvpmaker-for-toastmasters'));
	}
	return $link;
	} 
			
	return $output . $link . $promo . $reactdiv . $content.'<div><a style="color:#5A808D; background-color:#fff;" href="?revert=1">Old signup form</a><p style="font-size: 10px; font-style: italic; line-height: 10.3px;color:#5A808D; background-color:#fff;">Click here if the form fails to load or something goes wrong.</p></div>';
}
, 2 );
//edit_toast_roles
add_filter( 'the_content', function ( $content ) {
	global $post;
	global $current_user;
	if ( isset( $_POST['_tm_sidebar'] ) && wp_verify_nonce( isset( $_REQUEST[ RSVPMAKER_NONCE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ RSVPMAKER_NONCE_FIELD ] ) ) : '',RSVPMAKER_NONCE_ACTION) ) {
		wp4t_tm_sidebar_post( $post->ID );
	}
	if ( isset( $_REQUEST['edit_sidebar'] ) ) {
		$sidebar_editor = wp4t_agenda_sidebar_editor( $post->ID );
		return sprintf(
			'<form id="edit_roles_form" method="post" action="%s"">
%s<button class="save_changes">' . esc_html__( 'Save Changes', 'rsvpmaker-for-toastmasters' ) . '</button><input type="hidden" name="post_id" class="post_id" value="%d">'.rsvpmaker_nonce('return').'</form>%s',
			rsvpmaker_permalink_query( $post->ID ),
			$sidebar_editor,
			$post->ID,
			$content
		);
	}
	if ( isset( $_REQUEST['reorder'] ) ) {
		return '<p><em>' . esc_html__( 'Drag and drop to change the order in which speakers, evaluators and other roles with multiple participants will appear on the agenda' ) . '</em></p>' . $content;
	} elseif ( isset( $_GET['tweak_times'] ) ) {
		return wp4t_tweak_agenda_times( $post );
	} elseif ( ! wp4t_is_edit_roles() || ( ! current_user_can( 'edit_signups' ) && ! wp4t_edit_signups_role() ) ) {
		return $content;
	}
	$r        = 'x' . rand();
	$content .= '<p><span id="time' . $r . '" class="toasttime" "></span><select class="tweakminutes" timetarget="' . $r . '" style="display:none;"><option value="0" selected="selected">0</option></select> End of meeting</p>';
	if ( current_user_can( 'agenda_setup' ) ) {
		$content .= sprintf( '<p><a href="%sedit_sidebar=1">%s</a></p>', rsvpmaker_permalink_query( $post->ID ), esc_html__( 'Edit Sidebar', 'rsvpmaker-for-toastmasters' ) );// wp4t_agenda_sidebar_editor($post->ID);
	}
	return sprintf(
		'<form id="edit_roles_form" method="post" action="%s"">
%s
<button class="save_changes">' . esc_html__( 'Save Changes', 'rsvpmaker-for-toastmasters' ) . '</button><input type="hidden" name="post_id" class="post_id" value="%d">%s</form>',
		rsvpmaker_permalink_query( $post->ID ),
		$content,
		$post->ID,
		rsvpmaker_nonce('return')
	);
}
, 1 );
//assign_toast_roles
add_filter( 'the_content', function ( $content ) {
	if ( ! isset( $_REQUEST['recommend_roles'] ) || ! current_user_can( 'edit_posts' ) ) {
		return $content;
	}
	global $post;
	global $current_user;
	global $wpdb;
	global $rsvp_options;
	$output = '';
	$permalink = rsvpmaker_permalink_query( $post->ID );
	$date = get_rsvp_date( $post->ID );
	$output .= sprintf(
		'<form id="edit_roles_form" method="post" action="%s">
%s<button class="save_changes">' . esc_html__( 'Save Changes', 'rsvpmaker-for-toastmasters' ) . '</button><input type="hidden" name="post_id" class="post_id" value="%d">%s</form>',
		$permalink,
		$content,
		$post->ID,
		rsvpmaker_nonce('return')
	);
	return $output;
}
, 1 );
//member_only_content
add_filter( 'the_content', function ( $content ) {
	global $post;
	if ( ! in_category( 'members-only' ) && ! has_term( 'members-only', 'rsvpmaker-type' ) && (empty($post->post_type) || $post->post_type != 'tmminutes') ) {
		return $content;
	}
	if ( 'tmminutes' === $post->post_type ) {
		if ( ! wpt_tmminutes_user_can_view( $post ) ) {
			return wpt_tmminutes_denial_message( $post );
		}
	}
	if('tmminutes' == $post->post_type) {
		//termids
		$terms = wp_get_post_terms( $post->ID, array( 'minutes-type' ) );
		if($terms) {
			$term_links = array();
			$content .= '<p>Minutes type: ';
			foreach ( $terms as $term ) :
				$term_links[] = sprintf('<a href="%s">%s</a>',get_term_link($term->term_id),$term->name);
			endforeach;
			$content .= implode(', ',$term_links).'</p>';
		}
	}
	if ( 'tmminutes' === $post->post_type ) {
		if ( isset($_GET['print']) ) {
			return $content;
		}

		if ( 'editors' === wpt_tmminutes_get_visibility( $post->ID ) ) {
			return $content . '<div style="width: 100%; background-color: #ddd;">' . esc_html__( 'Note: This document is only visible to editors.', 'rsvpmaker-for-toastmasters' ) . '</div>';
		}

		if ( 'default' === wpt_tmminutes_get_visibility( $post->ID ) ) {
			return $content . '<div style="width: 100%; background-color: #ddd;">' . esc_html__( 'Note: This is member-only content (login required)', 'rsvpmaker-for-toastmasters' ) . '</div>';
		}

		return $content;
	}
	if ( ! wp4t_is_club_member() ) {
		return '<div style="width: 100%; background-color: #ddd;">' . esc_html__( 'To view this content, you must be logged with a member account.', 'rsvpmaker-for-toastmasters' ) . '</div>' . sprintf( '<div id="member_only_login"><a href="%s">' . esc_html__( 'Login to View', 'rsvpmaker-for-toastmasters' ) . '</a></div>', site_url( '/wp-login.php?redirect_to=' . urlencode( get_permalink() ) ) );		
	}  
	elseif(isset($_GET['print']))
		return $content;
	else {
		return $content . '<div style="width: 100%; background-color: #ddd;">' . esc_html__( 'Note: This is member-only content (login required)', 'rsvpmaker-for-toastmasters' ) . '</div>';
	}
}
);
add_filter( 'login_message', function ( $message ) {
	if ( ! empty( $message ) ) {
		$message .= "\n\n";
	}
	$message .= get_option( 'wp4toastmasters_login_message' );
	if ( ! empty( $message ) && strpos( $message, '<p' ) === false ) {
		$message = wpautop( $message );
	}
	return $message;
}
);
add_filter( 'the_excerpt', 'wp4t_member_only_excerpt' );
add_filter( 'get_the_excerpt', 'wp4t_member_only_excerpt' );
function wp4t_member_only_excerpt( $excerpt ) {
	global $post;
	if ( ! empty( $post->post_type ) && ( 'tmminutes' === $post->post_type ) ) {
		return wpt_tmminutes_user_can_view( $post ) ? $excerpt : wp_strip_all_tags( wpt_tmminutes_denial_message( $post ) );
	}
	if ( ! in_category( 'members-only' ) && ! has_term( 'members-only', 'rsvpmaker-type' ) ) {
		return $excerpt;
	}
	if ( ! wp4t_is_club_member() ) {
		return esc_html__( 'To view this content, you must be logged in with a member account.', 'rsvpmaker-for-toastmasters' );
	} else {
		return $excerpt;
	}
}