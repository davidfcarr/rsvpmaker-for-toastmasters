<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


function wp4t_fieldbase($role, $count = false) {

	// Normalize role name to ensure consistent database keys
	// First convert international characters to ASCII equivalents
	$normalized = remove_accents( $role );
	
	// Then replace non-alphanumeric characters with underscores
	// This handles apostrophes, spaces, hyphens, etc.
	$normalized = preg_replace('/[^A-Za-z0-9]/','_', $normalized);
	
	// Remove consecutive underscores to clean up the key
	$normalized = preg_replace('/_+/', '_', $normalized);
	
	// Trim leading/trailing underscores
	$normalized = trim($normalized, '_');
	
	$fieldbase = '_role_' . $normalized;

	if($count)
		$fieldbase .= '_' . $count;

	return $fieldbase;

}



function wp4t_haverole($post_id) {



	global $wpdb;



	$haverole[999999] = 'placeholder';

	$sql = $wpdb->prepare("SELECT * FROM $wpdb->postmeta WHERE post_id=%d AND meta_key LIKE %s AND meta_value > 0", $post_id, $wpdb->esc_like('_role_%'));

	$results = $wpdb->get_results($sql);



	if($results)



	foreach($results as $row) {



		if(is_numeric($row->meta_value))



		$haverole[$row->meta_value] = wp4t_clean_role($row->meta_key); 



	}



	return $haverole;



}



$lastdid = [];



function wp4t_last_held_role($user_id, $role, $include_ts = false) {



	global $wpdb, $rsvp_options, $lastdid;



	if ( empty( $lastdid ) ) {



		$lastdid = wp4t_tm_history_lastdid();



	}



	$key = $role.'_'.$user_id;



	if ( isset( $lastdid[ $key ] ) ) {



		return rsvpmaker_date($rsvp_options['long_date'],rsvpmaker_strtotime($lastdid[ $key ]));



	}



	return '';



}



function wp4t_awe_user_dropdown( $role, $assigned = 0, $settings = false, $openlabel = 'Open' ) {

	if ( rsvpmaker_is_template() ) {
		return 'Member dropdown will appear here';
	}

	global $wpdb, $sortmember, $fnamesort, $histories, $post, $haverole, $wp4t_user_dropdown_cache;

	// Cache user data to avoid redundant queries when called multiple times
	if ( empty( $wp4t_user_dropdown_cache ) ) {
		if(empty($haverole) && !empty($post->ID))
			$haverole = wp4t_haverole($post->ID);
		
		// Get users with only needed fields to reduce memory
		$blogusers = get_users( array(
			'blog_id' => get_current_blog_id(),
			'fields'  => array( 'ID', 'user_login', 'first_name', 'last_name', 'display_name' ),
		) );

		$blogusers = apply_filters('wpt_filter_members_for_dropdown',$blogusers);

		$fnamesort = array();
		foreach ( $blogusers as $user ) {
			$findex = preg_replace( '/[^a-zA-Z]/', '', $user->first_name . $user->last_name . $user->user_login );
			$fnamesort[ $findex ] = $user;
		}
		
		// Build static members
		$member = new stdClass();
		$member->ID = -1;
		$member->last_name = esc_html__( 'Available', 'rsvpmaker-for-toastmasters' );
		$member->first_name = esc_html__( 'Not', 'rsvpmaker-for-toastmasters' );
		$member->display_name = esc_html__( 'Not Available', 'rsvpmaker-for-toastmasters' );
		$member->user_login = 'not_available';
		$fnamesort['AAA'] = $member;

		$member = new stdClass();
		$member->ID = -2;
		$member->last_name = esc_html__( 'Announced', 'rsvpmaker-for-toastmasters' );
		$member->first_name = esc_html__( 'To Be', 'rsvpmaker-for-toastmasters' );
		$member->display_name = esc_html__( 'To Be Announced', 'rsvpmaker-for-toastmasters' );
		$member->user_login = 'tobe';
		$fnamesort['AAB'] = $member;

		$reserved_role_label = get_option( 'wpt_reserved_role_label' );
		if ( empty( $reserved_role_label ) ) {
			$reserved_role_label = 'Ask VPE';
		}

		$member = new stdClass();
		$member->ID = -3;
		$member->last_name = esc_html__( $reserved_role_label, 'rsvpmaker-for-toastmasters' );
		$member->first_name = esc_html__( 'Reserved', 'rsvpmaker-for-toastmasters' );
		$member->display_name = esc_html__( 'Reserved', 'rsvpmaker-for-toastmasters' ) . ' ' . $reserved_role_label;
		$member->user_login = 'tobe';
		$fnamesort['AAC'] = $member;

		ksort( $fnamesort );
		
		$wp4t_user_dropdown_cache = array(
			'fnamesort' => $fnamesort,
			'haverole'  => $haverole,
		);
	} else {
		$fnamesort = $wp4t_user_dropdown_cache['fnamesort'];
		$haverole = $wp4t_user_dropdown_cache['haverole'];
	}

	$absences = [];
	if(!empty($post->ID)) {
		$absencesObject = wp4t_get_absences($post->ID);
		foreach($absencesObject['absences'] as $absence) {
			$absences[$absence['ID']] = $absence['dates'];
		}
	}

	if ( ! wp_next_scheduled( 'wp4t_refresh_tm_history' ) ) {
		if(!wpt_exclude_agenda_functions())
			wp_schedule_event( rsvpmaker_strtotime( 'tomorrow 02:00' ), 'daily', 'wp4t_refresh_tm_history' );
	}

	$options = '<option value="0">' . $openlabel . '</option>';

	if ( ! empty( $assigned ) && ! is_numeric( $assigned ) ) {
		$options .= sprintf( '<option value="" %s>%s</option>', selected( true, true, false ), esc_html__( 'Guest', 'rsvpmaker-for-toastmasters' ) );
	}

	foreach ( $fnamesort as $fnindex => $member ) {
		if ( $member->ID == $assigned ) {
			$s = selected( true, true, false );
		} else {
			$s = '';
		}

		$status = '';

		if(isset($haverole[$member->ID]))
			$status = $haverole[$member->ID];
		elseif(isset($absences[$member->ID]))
			$status = esc_html__('Planned Absence','rsvpmaker-for-toastmasters') . ' ' . $absences[$member->ID];
		elseif ( $member->ID > 0 ) {
			$held = wp4t_last_held_role($member->ID, wp4t_clean_role($role));
			if ( ! empty( $held ) ) {
				$status = esc_html__( 'Last did', 'rsvpmaker-for-toastmasters' ) . ': ' . $held;
			}
		}

		if ( ! empty( $status ) ) {
			$status = '(' . $status . ')';
		}



		if ( empty( $member->first_name ) ) {



			$member->first_name = $member->display_name;



		}



			$options .= sprintf( '<option %s value="%d">%s</option>', $s, $member->ID, $member->first_name . ' ' . $member->last_name.' '.$status );



		if ( ! empty( $role ) ) {



			if ( empty( $held ) ) {



				$fnindex = '0000-00-00' . $fnindex;



			} else {



				$fnindex = date( 'Y-m-d', strtotime( $held ) ) . $fnindex;



			}



			if ( $member->ID > 0 ) { // filter out Not Available



				$heldsort[ $fnindex ] = sprintf( '<option value="%d">%s %s</option>', $member->ID, $member->first_name . ' ' . $member->last_name, $status );



			}



		}



	}



	if ( ! empty( $role ) ) {



		ksort( $heldsort );



		$options .= '<option value="0">' . $openlabel . '</option>';



		$options .= '<optgroup label="Last Did Role">';



		foreach ( $heldsort as $option ) {



			$options .= $option;



		}



		$options .= '</optgroup>';



	}



	$options = apply_filters( 'awe_dropdown_options', $options );



	if ( $settings ) {



		return '<select name="' . $role . '" id="' . $role . '_select">' . $options . '</select>';



	} elseif ( isset( $_GET['recommend_roles'] ) ) {



		return '<select name="editor_suggest[' . $role . ']" id="editor_suggest' . $role . '" class="editor_suggest" >' . $options . '</select>';



	}



	else {



		return "\n\n" . '<select name="editor_assign[' . $role . ']" id="' . $post->ID . '_editor_assign' . $role . '" class="editor_assign" post_id="' . $post->ID . '" role="' . $role . '">' . $options . '</select>';



	}



}



function wp4t_awe_rest_user_options( $role, $post_id ) {



	global $wpdb, $sortmember, $fnamesort, $histories, $post, $haverole;



	if(empty($haverole) && !empty($post_id))



		$haverole = wp4t_haverole($post_id);



	if(!empty($post_id))



		$absences = get_post_meta( $post_id, 'wp4t_tm_absence' );


	$absencesObject = wp4t_get_absences($post->ID);
	$absences = [];
	foreach($absencesObject['absences'] as $absence) {
		$absences[$absence['ID']] = $absence['dates'];
	}
	
	if ( ! wp_next_scheduled( 'wp4t_refresh_tm_history' ) ) {
		wp_schedule_event( rsvpmaker_strtotime( 'tomorrow 02:00' ), 'daily', 'wp4t_refresh_tm_history' );
	}
	if ( ! wp_next_scheduled( 'wp4t_metadata_cleanup' ) ) {
		wp_schedule_event( rsvpmaker_strtotime( 'tomorrow 03:00' ), 'daily', 'wp4t_metadata_cleanup' );
	}

	$options[] = array('label' => 'Open', 'name' => 'Open', 'value' => 0);
	$options[] = array('label' => 'Guest', 'name' => 'Guest', 'value' => 'Guest');
	$options[] = array('label' => 'Not Available', 'name' => 'Not Available', 'value' => -1);
	$options[] = array('label' => 'To Be Announced', 'name' => 'To Be Announced', 'value' => -2);
	$reserved_role_label = get_option( 'wpt_reserved_role_label' );
	if ( empty( $reserved_role_label ) ) {
		$reserved_role_label = 'Ask VPE';
	}

	$options[] = array('label' => $reserved_role_label, 'name' => $reserved_role_label, 'value' => -3);
	$options[] = array('label' => esc_html__('Round Robin','rsvpmaker-for-toastmasters'), 'name' => esc_html__('Round Robin','rsvpmaker-for-toastmasters'), 'value' => -4);

	$blogusers = get_users( 'blog_id=' . get_current_blog_id() );

	foreach ( $blogusers as $user ) {
		$member = get_userdata( $user->ID );
		$findex = preg_replace( '/[^a-zA-Z]/', '', $member->first_name . $member->last_name . $member->user_login );
		$fnamesort[ $findex ] = $member;
	}

	ksort( $fnamesort );

	foreach ( $fnamesort as $fnindex => $member ) {



		$status = '';



		if(isset($haverole[$member->ID]))
			$status = $haverole[$member->ID];

		if(isset($absences[$member->ID]))
			$status = esc_html__('Planned Absence','rsvpmaker-for-toastmasters') . ' ' . $absences[$member->ID];

		elseif ( $member->ID > 0 ) {



			$held = wp4t_last_held_role($member->ID, wp4t_clean_role($role));



			if ( ! empty( $held ) ) {



				$status = esc_html__( 'Last did', 'rsvpmaker-for-toastmasters' ) . ': ' . $held;



			}



		}



		if ( ! empty( $status ) ) {



			$status = ' (' . $status . ')';



		}



		if ( empty( $member->first_name ) ) {



			$member->first_name = $member->display_name;



		}



		$avatar_subject = ! empty( $member->user_email ) ? $member->user_email : $member->ID;
		$avatar_url = wp4t_safe_get_avatar_url( $avatar_subject, ['size' => 30,'default' => 'blank'] );



		$options[] = array('value' => $member->ID, 'label' => $member->first_name . ' ' . $member->last_name.$status,'name' => $member->first_name . ' ' . $member->last_name, 'avatar' => $avatar_url );


		}

		$sql = $wpdb->prepare("select meta_value from $wpdb->postmeta where post_id=%d AND meta_key LIKE %s AND meta_value RLIKE '[A-z]+'", $post_id, $wpdb->esc_like('_role_%'));

		$guests = $wpdb->get_results($sql);



		if($guests)



			foreach($guests as $guest)



				$options[] = array('value' => $guest->meta_value, 'label' => $member->first_name . ' ' . $member->last_name.$status,'name' => $guest->meta_value.' (guest)','label'=>$guest->meta_value.' (guest)');



return $options;	



}

if ( ! function_exists( 'wp4t_safe_get_avatar_url' ) ) {
	function wp4t_safe_get_avatar_url( $avatar_subject, $args = array() ) {
		global $wpdb;

		if ( ! isset( $args['default'] ) ) {
			$args['default'] = 'blank';
		}

		$prev_suppress = false;
		if ( isset( $wpdb ) && is_object( $wpdb ) && method_exists( $wpdb, 'suppress_errors' ) ) {
			$prev_suppress = $wpdb->suppress_errors( true );
		}

		$url = get_avatar_url( $avatar_subject, $args );

		if ( isset( $wpdb ) && is_object( $wpdb ) && method_exists( $wpdb, 'suppress_errors' ) ) {
			$wpdb->suppress_errors( $prev_suppress );
		}

		return $url;
	}
}



function wp4t_awe_assign_dropdown( $role, $random_assigned ) {



	return wp4t_awe_user_dropdown( $role, $random_assigned, false, 'Open' );



}



function wp4t_clean_role( $role, $preserve_numbers = false ) {

	$role = str_replace('_role_','',$role);

	$role = str_replace('_suggest_','',$role);

	if ( ! $preserve_numbers ) {
		$role = preg_replace( '/[0-9]/', '', $role );
	}

	$role = str_replace( '_', ' ', $role );

	return trim( $role );

}

function future_toastmaster_meetings( $limit = 10, $offset = 0 ) {

	global $wpdb;

	$event_table = $wpdb->prefix.'rsvpmaker_event';

	$t = time() - (HOUR_IN_SECONDS * 2);
	$limit = max( 1, intval( $limit ) );
	$offset = max( 0, intval( $offset ) );
	$batch_size = max( $limit + 10, 25 );
	$scan_offset = 0;
	$scanned = 0;
	$max_scan = 500;
	$filtered = array();

	while ( count( $filtered ) < ( $offset + $limit ) && $scanned < $max_scan ) {
		$sql = $wpdb->prepare(
			"SELECT p.*, e.date as datetime, e.ts_start, e.ts_end, p.ID as postID 
			FROM {$wpdb->posts} p 
			JOIN {$event_table} e ON p.ID = e.event 
			WHERE p.post_status=%s AND (e.ts_start > %d OR e.ts_end > %d)
			ORDER BY e.date 
			LIMIT %d,%d",
			'publish', $t, $t, $scan_offset, $batch_size
		);

		$results = $wpdb->get_results( $sql );
		if ( empty( $results ) ) {
			break;
		}

		error_log( 'future_toastmaster_meetings: Found batch of ' . count( $results ) . ' future meetings' );

		foreach ( $results as $post ) {
			if ( strpos( $post->post_content, 'wp:wp4toastmasters' ) !== false ) {
				$filtered[] = $post;
			}
		}

		$scan_offset += count( $results );
		$scanned += count( $results );

		if ( count( $results ) < $batch_size ) {
			break;
		}
	}

	$sliced = array_slice( $filtered, $offset, $limit );
	error_log( 'future_toastmaster_meetings: After toastmasters filter and slice: ' . count( $sliced ) . ' meetings (offset ' . $offset . ', limit ' . $limit . ')' );

	return $sliced;

}



function past_toastmaster_meetings( $limit = 10000, $buffer = 0 ) {

	global $wpdb;

	$event_table = $wpdb->prefix.'rsvpmaker_event';

	// Get all past meetings and filter in PHP
	$sql = $wpdb->prepare(
		"SELECT p.*, e.date as datetime, e.ts_start, e.ts_end, p.ID as postID 
		FROM {$wpdb->posts} p 
		JOIN {$event_table} e ON p.ID = e.event 
		WHERE p.post_status=%s AND e.date < NOW()
		ORDER BY e.date DESC 
		LIMIT 0,%d",
		'publish', $limit
	);

	$results = $wpdb->get_results( $sql );

	error_log( 'past_toastmaster_meetings: Found ' . count( $results ) . ' past meetings' );

	// Filter results to only include posts with Toastmasters content
	$filtered = array();
	foreach ( $results as $post ) {
		if ( strpos( $post->post_content, 'wp:wp4toastmasters' ) !== false ) {
			$filtered[] = $post;
		}
	}

	error_log( 'past_toastmaster_meetings: After toastmasters filter: ' . count( $filtered ) . ' meetings' );

	return $filtered;

}



function last_toastmaster_meeting() {

	global $wpdb;

	$event_table = $wpdb->prefix.'rsvpmaker_event';

	$sql = $wpdb->prepare(
		"SELECT p.*, e.date as datetime, e.ts_start, e.ts_end, p.ID as postID 
		FROM {$wpdb->posts} p 
		JOIN {$event_table} e ON p.ID = e.event 
		WHERE p.post_status=%s AND e.date < NOW()
		ORDER BY e.date DESC 
		LIMIT 1",
		'publish'
	);

	$result = $wpdb->get_row( $sql );

	if ( ! empty( $result ) && strpos( $result->post_content, 'wp:wp4toastmasters' ) !== false ) {
		return $result;
	}

	return null;

}



function next_toastmaster_meeting() {

	global $wpdb;

	$event_table = $wpdb->prefix.'rsvpmaker_event';

	$sql = $wpdb->prepare(
		"SELECT p.*, e.date as datetime, e.ts_start, e.ts_end, p.ID as postID 
		FROM {$wpdb->posts} p 
		JOIN {$event_table} e ON p.ID = e.event 
		WHERE p.post_status=%s AND e.date > NOW()
		ORDER BY e.date 
		LIMIT 1",
		'publish'
	);

	$result = $wpdb->get_row( $sql );

	if ( ! empty( $result ) && strpos( $result->post_content, 'wp:wp4toastmasters' ) !== false ) {
		return $result;
	}

	return null;

}

add_shortcode('wpt_get_club_officers','wpt_get_club_officers_test');

function wpt_get_club_officers_test() {

	$officers = wpt_get_club_officers();

	ob_start();

	foreach($officers as $slug => $officer) {

		echo '<p>' . esc_html( $officer['title'] ) . ': ' . esc_html( wp4t_get_member_name( $officer['id'] ) ) . '</p>';

	}
	$wp4toastmasters_officer_titles = get_option( 'wp4toastmasters_officer_titles' );

	$officer_ids = get_option( 'wp4toastmasters_officer_ids' );

	$slugs = get_option( 'wp4toastmasters_officer_slugs' );

	printf('<p>' . esc_html__( 'Titles', 'rsvpmaker-for-toastmasters' ) . ' (%d): %s</p><p>' . esc_html__( 'IDs', 'rsvpmaker-for-toastmasters' ) . ' (%d): %s</p><p>' . esc_html__( 'Slugs', 'rsvpmaker-for-toastmasters' ) . ' (%d): %s</p>', count($wp4toastmasters_officer_titles), esc_html( implode(', ', (array) $wp4toastmasters_officer_titles) ), count($officer_ids), esc_html( implode(', ', (array) $officer_ids) ), count($slugs), esc_html( implode(', ', (array) $slugs) ) );

	return ob_get_clean();

}

function wpt_get_club_officers() {

		$wp4toastmasters_officer_titles = get_option( 'wp4toastmasters_officer_titles' );

		$officer_ids = get_option( 'wp4toastmasters_officer_ids' );

		$slugs = get_option( 'wp4toastmasters_officer_slugs' );

		if ( is_array( $wp4toastmasters_officer_titles ) && is_array( $officer_ids )  && is_array( $slugs ) ) {

			foreach($slugs as $index => $slug) {

				if(empty($slug) || empty($officer_ids[$index]) || empty($wp4toastmasters_officer_titles[$index]))

					continue;

				$officers[$slug] = array('title' => $wp4toastmasters_officer_titles[$index], 'id' => $officer_ids[$index]);

			}

		} else {

			$officers = array();

		}

		return $officers;

}



function wp4t_get_club_members( $blog_id = 0 ) {



	if ( empty( $blog_id ) ) {



		$blog_id = get_current_blog_id();



	}



	$blogusers = get_users(



		array(



			'blog_id' => $blog_id,



			'orderby' => 'display_name',



		)



	);



	$blogusers = apply_filters('wpt_get_club_members',$blogusers);



	return $blogusers;



}



function wp4t_get_club_member_emails( $blog_id = 0 ) {



	if ( empty( $blog_id ) ) {



		$blog_id = get_current_blog_id();



	}



	$members = get_users(



		array(



			'blog_id' => $blog_id,



			'orderby' => 'display_name',



		)



	);



	$emails = array();



	foreach ( $members as $member ) {



		$emails[] = strtolower( $member->user_email );



	}



	return $emails;



}



function wpt_remove_unsubscribed($source, $unsubscribed) {



	foreach ($source as $email)



		if(!in_array($email,$unsubscribed))



			$recipients[] = $email;



	return $recipients;



}



function wpt_is_officer($user_id = 0) {



	global $current_user;



	if(!$user_id && !empty($current_user->ID))



		$user_id = $current_user->ID;



	$officer_ids = get_option( 'wp4toastmasters_officer_ids' );



	return ( is_array( $officer_ids ) && in_array( $current_user->ID, $officer_ids ) );



}



function wpt_multiple_blocks_same( $post_id, $post_after, $post_before ) {



	static $newcontent;



	if ( ! empty( $newcontent ) ) { // prevent running more than once



		return;



	}



	$content    = $post_after->post_content;



	$newcontent = '';



	$do_update  = false;



	$uids = array();



	$newcontent = '';



	if ( strpos( $content, 'wp:wp4toastmasters/role' ) ) {



		$lines = explode( "\n", $content );



		foreach ( $lines as $line ) {



			preg_match( '/{"role":[^}]+}/', $line, $match );



			if ( ! empty( $match[0] ) ) {



				$atts = json_decode( $match[0] );



				if(empty($atts))



					return;



				if ( empty( $atts->count ) ) {



					$atts->count = 1;



				}



				$atts->start               = ( empty( $next_start[ $atts->role ] ) || ('custom' == $atts->role) ) ? 1 : $next_start[ $atts->role ];



				$next_start[ $atts->role ] = $atts->start + $atts->count;



				$line                      = preg_replace( '/{"role":[^}]+}/', json_encode( $atts ), $line );



			} elseif ( strpos( $line, '"uid":"' ) ) {



				$pattern = '/{.+}/';



				preg_match( $pattern, $line, $match );



				if ( ! empty( $match[0] ) ) {



					$atts = (array) json_decode( $match[0] );



					if ( in_array( $atts['uid'], $uids ) ) {



							$atts['uid'] = 'note' . rand( 100, 10000 );



							$line        = preg_replace( '/{.+}/', json_encode( $atts ), $line );



					}



					$uids[] = $atts['uid'];



				}



			}



			$newcontent .= $line . "\n";



		}



		$post_array = array(



			'ID'           => $post_id,



			'post_content' => $newcontent,



		);



		wp_update_post( $post_array );



	}



}



add_action( 'post_updated', 'wpt_multiple_blocks_same', 10, 3 );



function wp4t_role_count_time( $post_id, $atts ) {



		$role       = $atts['role'];



		$start      = ( empty( $atts['start'] ) ) ? 1 : $atts['start'];



		$field_base = wp4t_fieldbase($atts['role']);



		$count      = (int) ( isset( $atts['count'] ) ) ? $atts['count'] : 1;



		$total      = $time = 0;



		$output     = '';



	for ( $i = $start; $i < ( $count + $start ); $i++ ) {



		$field = $field_base . '_' . $i;



		$assigned = get_post_meta( $post_id, $field, true );



		if ( $assigned ) {



			$total++;



			if ( $role == 'Speaker' ) {



				$slug     = '_maxtime_role_Speaker_' . $i;



				$metatime = get_post_meta( $post_id, $slug, true );



				$time    += ( empty( $metatime ) ) ? 7 : (int) $metatime;



			}



		}



	}



		$output .= ' <em>' . $total . ' signed up ';



	if ( $time ) {



		$output .= "($time minutes)";



	}



		$output .= '</em>';



		return $output;



}



function wp4t_get_role_assignments( $post_id, $atts ) {



	global $email_context;



	$nonce = get_post_meta($post_id,'oneclicknonce',true);



	$role = $atts['role'];



	$start = ( empty( $atts['start'] ) ) ? 1 : $atts['start'];



	$field_base = 'role_'.preg_replace( '/[^a-zA-Z0-9]/', '_', $atts['role'] );



	$count = (int) ( isset( $atts['count'] ) ) ? $atts['count'] : 1;



	if ( $atts['role'] == 'Speaker' ) {



		wp4t_pack_speakers( $count );



	} elseif ( $count > 1 ) {



		wp4t_pack_roles( $count, $field_base );



	}



	for ( $i = $start; $i < ( $count + $start ); $i++ ) {



		$field = '_' . $field_base . '_' . $i;



		$assigned = get_post_meta( $post_id, $field, true );



		if(empty($assigned) && $email_context) {



			if(empty($nonce)) {



				$nonce = wp_create_nonce('oneclick');



				update_post_meta($post_id,'oneclicknonce',$nonce);



			}



			$name = add_query_arg(array('oneclick' => $nonce,'role' => $role,'e' => '*|EMAIL|*'),get_permalink());//sprintf('&oneclick=code&role=Ah Counter&e=test@example.com');



			$name = sprintf('Open - <a href="%s#oneclick">One-Click Signup</a>',$name);



		}



		else



			$name = wp4t_get_member_name( $assigned );



		$assignments[ $field ] = array(



			'role'      => $atts['role'],



			'assigned'  => $assigned,



			'name'      => $name,



			'iteration' => $i,



		);



	}



	//&& empty($_GET['email_agenda'])



	if ( ! empty( $atts['backup'] )  ) {



			$field = wp4t_fieldbase('Backup ' . $atts['role'],1);



			$assigned = get_post_meta( $post_id, $field, true );



			$name = wp4t_get_member_name( $assigned );



			$assignments[ $field ] = array(



				'role'      => esc_html__( 'Backup', 'rsvpmaker-for-toastmasters' ) . ' ' . $atts['role'],



				'assigned'  => $assigned,



				'name'      => $name,



				'iteration' => 1,



			);



	}



	return $assignments;



}



function wp4t_get_member_name( $user_id, $credentials = true ) {



	$member = null;



	if ( ! empty( $user_id ) && ! is_numeric( $user_id ) ) {



		return $user_id . ' (' . esc_html__( 'guest', 'rsvpmaker-for-toastmasters' ) . ')'; // guest ?



	} elseif ( empty( $user_id ) ) {



		return 'Open';



	} elseif ( $user_id == -1 ) {



		return 'Not Available';



	} elseif ( $user_id == -2 ) {



		return 'To Be Announced';



	} elseif ( $user_id == -3 ) {



		$reserved_role_label = get_option( 'wpt_reserved_role_label' );



		if ( empty( $reserved_role_label ) ) {



			$reserved_role_label = 'Ask VPE';



		}



		return 'Reserved ' . $reserved_role_label;



	}
	if($user_id == -4) {
		return esc_html__('Round Robin','rsvpmaker-for-toastmasters');
	}

	if ( is_numeric( $user_id ) ) {



		$member = get_userdata( $user_id );



		if ( empty( $member ) ) {



			return esc_html__( 'Member not found', 'rsvpmaker-for-toastmasters' );



		}



		if ( empty( $member->first_name ) && empty( $member->last_name ) ) {



			if ( empty( $member->display_name ) ) {



				$name = $member->user_login;



			} else {



				$name = $member->display_name;



			}



		} else {



			$name = $member->first_name . ' ' . $member->last_name;



		}



		if ( $credentials && ( false !== strpos($member->education_awards,'DTM') ) ) {



			$name .= ', DTM';



		}



	} else {



		$name = $user_id . ' (' . esc_html__( 'guest', 'rsvpmaker-for-toastmasters' ) . ')';



	}



	$name = strip_tags( $name );



	return apply_filters('wp4t_get_member_name',$name, $user_id, $member);



}



function is_wp4t( $content = '' ) {



	global $post;



	if('tmminutes' == get_post_type($post))



		return true;



	if ( ! empty( $post ) && empty( $content ) ) {



		$content = $post->post_content;



	}


	if ( ( strpos( $content, '[toastmaster' ) === false ) && ( strpos( $content, 'wp:wp4toastmasters/' ) === false ) && ( strpos( $content, '[tm_member_application' ) === false )  ) {



		return false;



	} else {



		return true;



	}



}



function wp4t_tm_admin_page_top( $headline, $sidebar = '' ) {



	/*



	$hook = wp4t_tm_admin_page_top(__('Headline','rsvpmaker-for-toastmasters'));



	wp4t_tm_admin_page_bottom($hook);



	*/



	$hook = '';



	if ( is_admin() ) { // if not full screen view



		$screen = get_current_screen();



		$hook = $screen->id;



	}



	$printlink = admin_url( str_replace( '/wp-admin/', '', $_SERVER['REQUEST_URI'] ) ) . '&rsvp_print=1&'.rsvpmaker_nonce('query');



	$wordlink = admin_url( str_replace( '/wp-admin/', '', $_SERVER['REQUEST_URI'] ) ) . '&rsvp_print=word&'.rsvpmaker_nonce('query');



	$print = ( isset( $_REQUEST['page'] ) && ! isset( $_REQUEST['rsvp_print'] ) ) ? '<div style="border: thin dotted #000;width: 250px; padding: 10px; float: right;"><a target="_blank" href="' . $printlink .'">'.__('Print','rsvpmaker-for-toastmasters').'</a><br><a target="_blank" href="' . $wordlink .'">'.__('Export to Word','rsvpmaker-for-toastmasters').'</a>'.$sidebar.'</div>' : '';



	if(isset($_GET['rsvp_print'])) {



		$name = get_bloginfo('name');



		printf('<p><img src="https://toastmost.org/tmbranding/agenda-rays.png" width="525" height="60" /></p><h1>%s</h1>', esc_html( $name ) );



	}



	printf( '<div id="wrap" class="%s toastmasters">%s<h1>%s</h1>', esc_attr( $hook ), wp_kses($print , dcarr_kses_form()), esc_html( $headline ) );



	return $hook;



}



function wp4t_tm_admin_page_bottom( $hook = '' ) {



if(isset($_GET['rsvp_print']))



	return;



	if ( is_admin() && empty( $hook ) ) {



		$screen = get_current_screen();



		$hook = $screen->id;



	}



	printf( "\n" . '<hr /><p><small>%s</small></p></div>', esc_html( $hook ) );



}



//$fname = apply_filters('rsvp_print_to_word',$fname);



add_filter('rsvp_print_to_word','wp4t_print_to_word');



function wp4t_print_to_word($fname) {



	if(isset($_GET['report'])) {



		if('minutes' == $_GET['report']) {



			if(isset($_GET['post_id']))



				{



					$post_id = intval($_GET['post_id']);



					$date = get_rsvp_date($post_id);



				}



			else {



				$event = last_toastmaster_meeting();



				$date = $event->date;



			}



			$fname = 'minutes-'.$date;



		}



	}



	return $fname;



}







function wp4t_unassigned_ids( $post_id = 0 ) {



	global $post;



	if ( ! $post_id ) {



		$post_id = $post->ID;



	}



	if ( empty( $post->ID ) ) {



		$post = get_post( $post_id );



	}



	$roster = '';



	$signup = get_post_custom( $post_id );



	$data = wpt_blocks_to_data( $post->post_content );



	foreach ( $data as $item ) {



		if ( ! empty( $item['role'] ) ) {



			$role = $item['role'];



			$count = (int) $item['count'];



			for ( $i = 1; $i <= $count; $i++ ) {



				$field = wp4t_fieldbase($role,$i);



				$roles[ $field ] = $role;



			}



		}



	}



	$has_assignment = $emails = array();



	foreach ( $roles as $field => $role ) {



		   $assigned = ( isset( $signup[ $field ][0] ) ) ? $signup[ $field ][0] : '';



		if ( ! empty( $assigned ) ) {



			$has_assignment[] = (int) $assigned;



		}



	}



	$absences = wp4t_get_absences_array( $post_id );



	$has_assignment = array_merge( $has_assignment, $absences );



	$users = get_users( 'blog_id=' . get_current_blog_id() );



	foreach ( $users as $user ) {



		if ( ! in_array( $user->ID, $has_assignment ) ) {



			$ids[] = $user->ID;



		}



	}



	return $ids;



}



function wp4t_wp4_format_contact( $userdata, $name = true ) {



	$output = '';



	if ( empty( $userdata->last_name ) || ( $userdata->last_name == 'AVAILABLE' ) ) {



		return '';



	}



	if($name)	



		$output .= "\n\n" . $userdata->first_name . ' ' . $userdata->last_name . "\n";



		$status = wp4t_get_member_status( $userdata->ID );



	if ( ! empty( $status ) ) {



		$output .= $status . "\n";



	}



	$contactmethods['home_phone'] = esc_html__( 'Home Phone', 'rsvpmaker-for-toastmasters' );



	$contactmethods['work_phone'] = esc_html__( 'Work Phone', 'rsvpmaker-for-toastmasters' );



	$contactmethods['mobile_phone'] = esc_html__( 'Mobile Phone', 'rsvpmaker-for-toastmasters' );



	$contactmethods['user_email'] = esc_html__( 'Email', 'rsvpmaker-for-toastmasters' );



	foreach ( $contactmethods as $name => $value ) {



		$trimmed = trim( $userdata->$name );



		if ( empty( $trimmed ) ) {



			continue;



		}



		if ( $name == 'user_email' ) {



			$output .= sprintf( '%s: <a href="mailto:%s">%s</a>' . "\n", $value, $trimmed, $trimmed );



		} elseif ( $name == 'status' ) {



			$output .= sprintf( "%s: %s\n", $value, $trimmed );



		} else {



			$phone = preg_replace( '/[^0-9\+]/', '', $trimmed );



			if ( strpos( $phone, '+' ) === false ) {



				$first_digit = substr( $phone, 0, 1 );



				if ( $first_digit != '1' ) {



					$phone = '1' . $phone;



				}



				$phone = '+' . $phone;



			}



			$output .= sprintf( '%s: <a href="tel:%s">%s</a>' . "\n", $value, $phone, $trimmed );



		}



	}



	return $output;



}



function wp4t_emails() {



	$list = '';



	$blogusers = get_users( 'blog_id=' . get_current_blog_id() );



	foreach ( $blogusers as $user ) {



		$email = $user->user_email;



		if ( strpos( $email, 'example.com' ) ) {



			continue;



		}



		if ( ! empty( $list ) ) {



			$list .= ',';



		}



		$list .= $email;



	}



	return $list;



}

function wp4t_is_club_member($user_id = 0) {

	if(current_user_can('manage_network'))
		return true;

	global $current_user;



	if(!$user_id)



		$user_id = $current_user->ID;



	return apply_filters( 'wp4t_is_club_member', is_user_member_of_blog($user_id) );



}



function wpt_blocks_to_data( $content, $include_backup = true, $aggregate = false ) {



	$data = array();



	if ( strpos( $content, 'wp:wp4toast' ) ) {



		$blocks = preg_split( '/<!/', $content );



		foreach ( $blocks as $index => $block ) {



			if ( strpos( $block, 'wp4t_agendanoterich2' ) ) {



				preg_match( '/{[^}]+}/', $block, $matches );



				if ( ! empty( $matches ) ) {



					$thisdata = (array) json_decode( $matches[0] );



					$thisdata['content'] = trim( strip_tags( '<' . $block . '>' ) );



					$thisdata['json'] = $matches[0];



					$key = $thisdata['uid'];



					$data[ $key ] = $thisdata;



				}



			} else {



				preg_match( '/{[^}]+}/', $block, $matches );



				if ( ! empty( $matches ) ) {



					$thisdata = (array) json_decode( $matches[0] );



					$thisdata['json'] = $matches[0];



					if ( ! empty( $thisdata['role'] ) ) {



						$key = $thisdata['role'];



						if ( $key == 'custom' ) {



							$key = $thisdata['role'] = $thisdata['custom_role'];



						}



						if ( ! $aggregate ) {



							$key .= ( empty( $thisdata['start'] ) ) ? 1 : $thisdata['start'];



						}



					} elseif ( ! empty( $thisdata['uid'] ) ) {



						$key = $thisdata['uid'];



					} else {



						$key = 'other' . $index;



					}



					$data[ $key ] = $thisdata;



				}



				if ( ! empty( $thisdata['backup'] ) && $include_backup && !empty($thisdata['role']) ) {



					$key = $backup['role'] = 'Backup ' . $thisdata['role'];



					$backup['count'] = 1;



					$data[ $key ] = $backup;



				}



			}



		}



		return $data;



	}



	preg_match_all( '/\[.+role="([^"]+).+\]/', $content, $matches );



	foreach ( $matches[1] as $index => $role ) {



		if ( strpos( $role, 'ackup' ) ) {



			continue;



		}



		preg_match( '/count="([\d]+)/', $matches[0][ $index ], $counts );



		$count = ( empty( $counts[1] ) ) ? 1 : $counts[1];



		$data[ $role ] = array(



			'role'  => $role,



			'count' => $count,



		);



	}



	return $data;



}



function wpt_blocks_to_data2( $content, $include_backup = true, $aggregate = false ) {



	$data = array();



	if ( strpos( $content, 'wp:wp4toast' ) ) {



		$blocks = preg_split( '/<!/', $content );



		foreach ( $blocks as $index => $block ) {



			if ( strpos( $block, 'wp4t_agendanoterich2' ) ) {



				preg_match( '/{[^}]+}/', $block, $matches );



				if ( ! empty( $matches ) ) {



					$thisdata = (array) json_decode( $matches[0] );



					$thisdata['content'] = trim( strip_tags( '<' . $block . '>' ) );



					$thisdata['json'] = $matches[0];



					$data[] = $thisdata;



				}



			} else {



				preg_match( '/{[^}]+}/', $block, $matches );



				if ( ! empty( $matches ) ) {



					$thisdata = (array) json_decode( $matches[0] );



					$thisdata['json'] = $matches[0];



					if ( ! empty( $thisdata['role'] ) ) {



						$key = $thisdata['role'];



						if ( $key == 'custom' ) {



							$key = $thisdata['role'] = $thisdata['custom_role'];



						}



						if ( ! $aggregate ) {



							$key .= ( empty( $thisdata['start'] ) ) ? 1 : $thisdata['start'];



						}



					} elseif ( ! empty( $thisdata['uid'] ) ) {



						$key = $thisdata['uid'];



					} else {



						$key = 'other' . $index;



					}



					$data[] = $thisdata;



				}



				if ( ! empty( $thisdata['backup'] ) && $include_backup ) {



					$key = $backup['role'] = 'Backup ' . $thisdata['role'];



					$backup['count'] = 1;



					$data[] = $backup;



				}



			}



		}



		// printf('<pre>%s</pre>',var_export($data,true));



		return $data;



	}



	preg_match_all( '/\[.+role="([^"]+).+\]/', $content, $matches );



	foreach ( $matches[1] as $index => $role ) {



		if ( strpos( $role, 'ackup' ) ) {



			continue;



		}



		preg_match( '/count="([\d]+)/', $matches[0][ $index ], $counts );



		$count = ( empty( $counts[1] ) ) ? 1 : $counts[1];



		$data[ $role ] = array(



			'role'  => $role,



			'count' => $count,



		);



	}



	return $data;



}



// project data encoding



function wp4t_make_tm_speechdata_array( $roledata, $manual, $project, $title, $intro ) {



	$roledata['manual'] = $manual;



	$roledata['project'] = $project;



	$roledata['title'] = $title;



	$roledata['intro'] = $intro;



	return $roledata;



}



function wp4t_make_tm_roledata_array( $function = '' ) {



	global $current_user;



	return array(



		'time_recorded' => time(),



		'recorded_by'   => $current_user->user_login,



		'function'      => $function,



	);



}



function wp4t_make_tm_usermeta_key( $role, $event_timestamp, $post_id ) {



	$slug = preg_replace( '/[^0-9]/', '', $role );



	$role = str_replace( 'Contest_Speaker', 'Speaker', $role );



	// Contest Speaker = Speaker



	if ( isset( $_GET['project_year'] ) ) {



		$slug = sanitize_text_field($_GET['project_year'] . $_GET['project_month'] . $_GET['project_day']);



	}



	return 'tm|' . trim( preg_replace( '/[^\sa-zA-Z]/', ' ', $role ) ) . '|' . $event_timestamp . '|' . $slug . '|' . sanitize_text_field($_SERVER['SERVER_NAME']) . '|' . $post_id;



}











// do_action( 'add_user_to_blog', $user_id, $role, $blog_id );



add_action( 'add_user_to_blog', 'wp4t_add_joined_club_date' );



function wp4t_add_joined_club_date( $user_id ) {



	update_user_meta( $user_id, 'joined' . get_current_blog_id(), date( 'n/j/Y' ) );



}



function wp4t_is_agenda_locked() {



	global $post;



	if ( is_admin() ) { // do not apply to the history screen



		return false;



	}



	$locked = false;



	$date = get_rsvp_date( $post->ID );



	$policy_lock = get_option( 'wpt_agenda_lock_policy' );



	if ( $policy_lock ) {



		$now = time();



		$string = $date . ' -' . $policy_lock . ' hours';



		$deadline = rsvpmaker_strtotime( $string );



		if ( $now > $deadline ) {



			$locked = true;



		}



	}



	if ( isset( $_GET['lock'] ) ) {



		$post_lock = sanitize_text_field($_GET['lock']);



		update_post_meta( $post->ID, 'agenda_lock', $post_lock );



	} else {



		$post_lock = get_post_meta( $post->ID, 'agenda_lock', true );



	}



	if ( $post_lock == 'unlockall' ) {



		$locked = false;



	} elseif ( ( $post_lock == 'unlockadmin' ) && current_user_can( 'edit_others_posts' ) ) {



		$locked = false;



	} elseif ( $post_lock == 'lockexceptadmin' ) {



		if ( current_user_can( 'edit_others_posts' ) ) {



			$locked = false;



		} else {



			$locked = true;



		}



	} elseif ( $post_lock == 'on' ) {



		$locked = true;



	}



	return $locked;



}



function wp4t_get_agenda_timing( $post_id ) {



	global $rsvp_options;



	$time_format = str_replace( 'T', '', $rsvp_options['time_format'] );



	$post = get_post( $post_id );



	$date = get_rsvp_date( $post_id );



	$data = wpt_blocks_to_data( $post->post_content, false );



	$elapsed = 0;



	$time_array = array();



	foreach ( $data as $d ) {



		$t = strtotime( $date . ' +' . $elapsed . ' minutes' );



		$start_time_text = rsvpmaker_date( $time_format, $t );



		$start_time = $elapsed;



		$time_allowed = ( empty( $d['time_allowed'] ) ) ? 0 : (int) $d['time_allowed'];



		$padding_time = ( empty( $d['padding_time'] ) ) ? 0 : (int) $d['padding_time'];



		$add = $time_allowed + $padding_time;



		$elapsed += $add;



		if ( ! empty( $d['role'] ) ) {



				$start = ( empty( $d['start'] ) ) ? 1 : $d['start'];



				$index = str_replace( ' ', '_', $d['role'] ) . $start;



				$label = $d['role'];



		} elseif ( ! empty( $d['uid'] ) ) {



			$index = $d['uid'];



			$label = ( empty( $d['content'] ) ) ? $index : 'Note: ' . substr( trim( strip_tags( $d['content'] ) ), 0, 15 ) . '...';



		} else {



			continue;



		}



		$time_array[ $index ] = array(



			'label'        => $label,



			'start_time'   => $start_time,



			'elapsed'      => $elapsed,



			'time_allowed' => $time_allowed,



			'padding_time' => $padding_time,



		);



	}



	return $time_array;



}



function wp4t_is_edit_roles() {



	if ( isset( $_GET['edit_roles'] ) ) {



		return true;



	}



	if ( isset( $_GET['page'] ) && ( $_GET['page'] == 'toastmasters_reconcile' ) ) {



		return true;



	}



	return false;



}



add_filter( 'wp_nav_menu', 'wp_nav_menu_wpt', 10, 2 );



function wp_nav_menu_wpt( $menu_html, $menu_args ) {



global $rsvp_options;



if ( strpos( $menu_html, '#rolesignup' ) || strpos( $menu_html, '#tmlogin' ) ) {



		$evlist = '';



		$future = future_toastmaster_meetings( 5 );



		if ( $future ) {



			$event = $future[0];



			$evlist = sprintf( '<li class="menu-item menu-item-type-post_type menu-item-object-rsvpmaker menu-item-%d menu-item-has-children" ><a href="%s">%s</a><ul class="sub-menu">', $event->ID, wpt_login_permalink( $event->ID ), esc_html__( 'Role Signup', 'rsvpmaker-for-toastmasters' ) );



			if ( ! empty( $future ) ) {



				foreach ( $future as $event ) {



					$evlist .= sprintf( '<li class="menu-item menu-item-type-post_type menu-item-object-rsvpmaker menu-item-%d"><a href="%s">%s</a></li>', $event->ID, wpt_login_permalink( $event->ID ), rsvpmaker_date($rsvp_options['long_date'],intval($event->ts_start)) );



				}



			}



			$evlist .= sprintf( '<li class="menu-item menu-item-type-post_type menu-item-object-rsvpmaker"><a href="%s">%s</a></li>', site_url( 'rsvpmaker/' ), esc_html__( 'Future Dates', 'rsvpmaker-for-toastmasters' ) );



			$evlist .= '</ul></li>';



		}



	}



	if ( strpos( $menu_html, '#rolesignup' ) ) {



		$menu_html = preg_replace( '/<li [^>]+><a[^"]+"#rolesignup[^<]+<\/a><\/li>/', $evlist, $menu_html );



	}



	if ( strpos( $menu_html, '#tmlogin' ) ) {



		add_option( 'wpt_login_menu_item', true );



		$button = apply_filters('tm_submenu_toggle_button','');



		$label = ( is_user_logged_in() ) ? esc_html__( 'Dashboard', 'rsvpmaker-for-toastmasters' ) : esc_html__( 'Login', 'rsvpmaker-for-toastmasters' );



		$toplink = ( is_user_logged_in() ) ? admin_url( '/' ) : wpt_login_permalink();



		$menu = '<li id="menu-item-wpt-login" class="menu-item menu-item-type-custom menu-item-object-custom menu-item-has-children menu-item-wpt-login"><a href="' . $toplink . '">' . $label . '</a>'.$button.'<ul class="sub-menu">



		' . $evlist . '<li id="menu-item-profile" class="menu-item menu-item-type-custom menu-item-object-custom menu-item-2862"><a href="' . admin_url( 'profile.php' ) . '">Profile</a></li>';



		include_once ABSPATH . 'wp-admin/includes/plugin.php';



		if(is_plugin_active('simple-local-avatars/simple-local-avatars.php'))



			$menu .= '<li id="menu-item-profilephoto" class="menu-item menu-item-type-custom menu-item-object-custom menu-item-2865"><a href="' . admin_url( 'profile.php#simple-local-avatar-section' ) . '">Profile Photo</a></li>';



		$menu .= '<li id="menu-item-password" class="menu-item menu-item-type-custom menu-item-object-custom menu-item-2863"><a href="' . admin_url( 'profile.php#password' ) . '">Password</a></li>



		</ul>



		</li>';



		$menu_html = preg_replace( '/<li [^>]+><a[^"]+"#tmlogin[^<]+<\/a><\/li>/', $menu, $menu_html );



	}



	return $menu_html;



}



function wpt_login_permalink( $id = 0, $permalink = '' ) {



	global $post;



	if ( empty( $id ) && !empty(($post->ID)) ) {



		$id = $post->ID;



	}



	if( empty( $id ) ) {



		return '';



	}



	if ( empty( $permalink ) ) {



		$permalink = get_permalink( $id );



	}



	if ( ! is_user_logged_in() ) {



		$permalink = wp_login_url( $permalink );



	}



	return $permalink;



}







function wp4t_is_tm_officer( $user_id = 0 ) {



	global $current_user;



	if ( ! $user_id ) {



		$user_id = $current_user->ID;



	}



	$officers = get_option( 'wp4toastmasters_officer_ids' );



	if ( empty( $officers ) ) {



		return false;



	}



	return ! empty( $officers[ $user_id ] );



}



add_shortcode( 'wp4t_time_planner_2020', 'wp4t_time_planner_2020' );





function wp4t_time_planner_2020( $atts ) {



	global $post, $rsvp_options;



	$t = get_rsvpmaker_timestamp( $post_id );



	$output = sprintf( '<h3>Start at %s</h3>', date( 'H:i', $t ) );



	$addminutes = 0;



	$data = wpt_blocks_to_data2( $post->post_content );



	foreach ( $data as $index => $row ) {



		if ( ! empty( $row['role'] ) ) {



			$label = (($row['role'] == 'custom')) ? var_export($row,true) : $row['role'];



			$output .= var_export($row,true);



			$output .= sprintf( '<h3>%s %s</h3>', date( 'H:i', $t ), $label );



			$padding = ( empty( $row['padding_time'] ) ) ? '' : ' (including ' . $row['padding_time'] . ' minutes padding time)';



			$roleminutes = (int) $row['padding_time'] + (int) $row['time_allowed'];



			$output .= sprintf( '<p>%s minutes %s</p>', $roleminutes, $padding );



			$t += ( $roleminutes * 60 );



		} elseif ( ! empty( $row['time_allowed'] ) ) {



			$output .= sprintf( '<h3>%s %s</h3>', date( 'H:i', $t ), $row['content'] );



			$noteminutes = (int) $row['time_allowed'];



			$t += $noteminutes;



			$t += ( $noteminutes * 60 );



			$output .= sprintf( '<p>%s minutes</p>', $noteminutes );



		}



	}



	$output .= sprintf( '<h3>%s Done</h3>', date( 'H:i', $t ) );



	$output .= '<pre>' . var_export( $data, true ) . '</pre>';



	return $output;



}



function wp4t_is_district() {



	if(isset($_GET['clubreset']))



		return;



	if(isset($_GET['district']))



		return sanitize_text_field($_GET['district']);



    return get_option('toastmasters_district');



}



function wp4t_editor_style_override() {



if(!(isset($_GET['post']) && isset($_GET['action'])))



	return;



global $post;



$special = get_post_meta(intval($_GET['post']),'_rsvpmaker_special',true);



if(($post->post_type != 'rsvpmailer') && ($special != 'Agenda Layout'))



	return;



?>



<style>



:root .editor-styles-wrapper {



    --global--color-background: #fff;



    --global--color-primary: #000;



    --global--color-secondary: #000;



    --button--color-background: #000;



    --button--color-text-hover: #333;



    --table--stripes-border-color: rgba(0, 0, 0, 0.15);



    --table--stripes-background-color: rgba(0, 0, 0, 0.15);



	background-color: #fff;



}



.editor-styles-wrapper {



	background-color: #fff;



	color: #000;



}}



</style>



<?php



}



add_action('admin_head','wp4t_editor_style_override');



function wp4t_name_index($user) {



	if(is_numeric($user))



		$name = wp4t_get_member_name($user).$user;



	elseif(!empty($user->first_name) && !empty($user->last_name))



		$name = $user->first_name.$user->last_name.$user->ID;



	elseif(empty($user->display_name))



		return time();



	else



		$name = $user->display_name.$user->ID;



	return preg_replace('/[^a-z0-9]/','',strtolower($name));



}



//for integration with WP PayPal plugin



add_action('wp_paypal_ipn_processed','wp4t_wp_paypal_ipn_processed');



function wp4t_wp_paypal_ipn_processed($response) {



	mail('david@carrcommunications.com','paypal IPN Toastmasters',var_export($response,true));



}







function wptm_sort_contests_by_count_desc(array &$data): void {



    foreach ($data as $contest => &$candidates) {



        if (!is_array($candidates)) {



            continue;



        }



		uasort($candidates, function($a, $b) {



			$a_count = ( ! empty( $a['voters'] ) && is_array( $a['voters'] ) )



				? count( array_unique( $a['voters'] ) )



				: (int) ( $a['count'] ?? 0 );



			$b_count = ( ! empty( $b['voters'] ) && is_array( $b['voters'] ) )



				? count( array_unique( $b['voters'] ) )



				: (int) ( $b['count'] ?? 0 );



			return $b_count <=> $a_count;



		});



    }



    unset($candidates); // break reference



}

function wptm_votes_table_name() {
	global $wpdb;
	return $wpdb->prefix . 'wptm_votes';
}

function wptm_votes_table_exists( $refresh = false ) {
	static $exists = null;
	if ( $refresh ) {
		$exists = null;
	}
	if ( null !== $exists ) {
		return $exists;
	}
	global $wpdb;
	$table = wptm_votes_table_name();
	$exists = ( $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) );
	return $exists;
}

function wptm_migrate_legacy_postmeta_votes_to_table() {
	if ( ! wptm_votes_table_exists( true ) ) {
		return;
	}

	global $wpdb;
	$table = wptm_votes_table_name();
	$rows = $wpdb->get_results(
		"SELECT post_id, meta_key, meta_value FROM $wpdb->postmeta WHERE meta_key LIKE 'myvote_%'"
	);
	if ( empty( $rows ) || ! is_array( $rows ) ) {
		return;
	}

	$now = current_time( 'mysql' );
	foreach ( $rows as $row ) {
		if ( empty( $row->meta_key ) || 0 !== strpos( $row->meta_key, 'myvote_' ) ) {
			continue;
		}
		$payload = substr( (string) $row->meta_key, 7 );
		$last_separator = strrpos( $payload, '_' );
		if ( false === $last_separator ) {
			continue;
		}
		$contest_key = sanitize_text_field( substr( $payload, 0, $last_separator ) );
		$identifier = sanitize_text_field( substr( $payload, $last_separator + 1 ) );
		if ( '' === $contest_key || '' === $identifier ) {
			continue;
		}
		$vote_value = sanitize_text_field( (string) $row->meta_value );
		$signature = get_post_meta( (int) $row->post_id, '_signedvote_' . $contest_key . '_' . $identifier, true );
		$signature = '' === $signature ? null : sanitize_text_field( (string) $signature );

		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO $table (ballot_post_id, contest_key, identifier, vote_value, signature, created_at, updated_at)
				VALUES (%d, %s, %s, %s, %s, %s, %s)
				ON DUPLICATE KEY UPDATE vote_value = VALUES(vote_value), signature = VALUES(signature), updated_at = VALUES(updated_at)",
				(int) $row->post_id,
				$contest_key,
				$identifier,
				$vote_value,
				$signature,
				$now,
				$now
			)
		);
	}
}

function wptm_votes_table_maybe_upgrade() {
	$schema_version = (int) get_option( 'wptm_votes_table_schema_version', 0 );
	if ( $schema_version >= 1 ) {
		return;
	}

	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$table = wptm_votes_table_name();
	$charset_collate = $wpdb->get_charset_collate();
	$sql = "CREATE TABLE $table (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		ballot_post_id bigint(20) unsigned NOT NULL,
		contest_key varchar(190) NOT NULL,
		identifier varchar(190) NOT NULL,
		vote_value text NOT NULL,
		signature text NULL,
		created_at datetime NOT NULL,
		updated_at datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY ballot_identifier (ballot_post_id,contest_key,identifier),
		KEY ballot_contest (ballot_post_id,contest_key)
	) $charset_collate;";
	dbDelta( $sql );

	if ( ! wptm_votes_table_exists() ) {
		return;
	}

	wptm_migrate_legacy_postmeta_votes_to_table();
	update_option( 'wptm_votes_table_schema_version', 1 );
}
add_action( 'init', 'wptm_votes_table_maybe_upgrade', 5 );

function wptm_store_vote( $ballot_post_id, $contest_key, $identifier, $vote_value, $signature = '' ) {
	if ( ! wptm_votes_table_exists() ) {
		return false;
	}

	global $wpdb;
	$table = wptm_votes_table_name();
	$ballot_post_id = (int) $ballot_post_id;
	$contest_key = sanitize_text_field( (string) $contest_key );
	$identifier = sanitize_text_field( (string) $identifier );
	$vote_value = sanitize_text_field( (string) $vote_value );
	$signature = '' === $signature ? null : sanitize_text_field( (string) $signature );
	if ( ! $ballot_post_id || '' === $contest_key || '' === $identifier || '' === $vote_value ) {
		return false;
	}

	$now = current_time( 'mysql' );
	$result = $wpdb->query(
		$wpdb->prepare(
			"INSERT INTO $table (ballot_post_id, contest_key, identifier, vote_value, signature, created_at, updated_at)
			VALUES (%d, %s, %s, %s, %s, %s, %s)
			ON DUPLICATE KEY UPDATE vote_value = VALUES(vote_value), signature = VALUES(signature), updated_at = VALUES(updated_at)",
			$ballot_post_id,
			$contest_key,
			$identifier,
			$vote_value,
			$signature,
			$now,
			$now
		)
	);
	return ( false !== $result );
}

function wptm_get_vote( $ballot_post_id, $contest_key, $identifier ) {
	if ( ! wptm_votes_table_exists() ) {
		return '';
	}

	global $wpdb;
	$table = wptm_votes_table_name();
	$ballot_post_id = (int) $ballot_post_id;
	$contest_key = sanitize_text_field( (string) $contest_key );
	$identifier = sanitize_text_field( (string) $identifier );
	if ( ! $ballot_post_id || '' === $contest_key || '' === $identifier ) {
		return '';
	}

	$value = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT vote_value FROM $table WHERE ballot_post_id = %d AND contest_key = %s AND identifier = %s LIMIT 1",
			$ballot_post_id,
			$contest_key,
			$identifier
		)
	);
	return empty( $value ) ? '' : sanitize_text_field( (string) $value );
}

function wptm_get_votes_for_ballot( $ballot_post_id, $contest_key ) {
	global $wpdb;
	$rows = array();

	if ( wptm_votes_table_exists() ) {
		$table = wptm_votes_table_name();
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT identifier, vote_value, signature FROM $table WHERE ballot_post_id = %d AND contest_key = %s ORDER BY vote_value",
				(int) $ballot_post_id,
				sanitize_text_field( (string) $contest_key )
			),
			ARRAY_A
		);
	}

	if ( ! empty( $rows ) ) {
		return $rows;
	}

	$contest_key = sanitize_text_field( (string) $contest_key );
	$vote_like = $wpdb->esc_like( 'myvote_' . $contest_key . '_' ) . '%';
	$sql = $wpdb->prepare(
		"SELECT meta_key, meta_value FROM $wpdb->postmeta WHERE post_id = %d AND meta_key LIKE %s ORDER BY meta_key, meta_value",
		(int) $ballot_post_id,
		$vote_like
	);
	$legacy_rows = $wpdb->get_results( $sql );
	$fallback = array();
	if ( ! empty( $legacy_rows ) ) {
		foreach ( $legacy_rows as $row ) {
			$identifier = substr( (string) $row->meta_key, strlen( 'myvote_' . $contest_key . '_' ) );
			$fallback[] = array(
				'identifier' => sanitize_text_field( (string) $identifier ),
				'vote_value' => sanitize_text_field( (string) $row->meta_value ),
				'signature' => sanitize_text_field( (string) get_post_meta( (int) $ballot_post_id, '_signedvote_' . $contest_key . '_' . $identifier, true ) ),
			);
		}
	}

	return $fallback;
}

function wptm_delete_votes_for_post( $ballot_post_id ) {
	if ( ! wptm_votes_table_exists() ) {
		return false;
	}
	global $wpdb;
	$table = wptm_votes_table_name();
	$result = $wpdb->query(
		$wpdb->prepare(
			"DELETE FROM $table WHERE ballot_post_id = %d",
			(int) $ballot_post_id
		)
	);
	return ( false !== $result );
}

function wptm_votes_table_stats() {
	global $wpdb;
	$stats = array(
		'table_exists' => wptm_votes_table_exists(),
		'table_name' => wptm_votes_table_name(),
		'schema_version' => (int) get_option( 'wptm_votes_table_schema_version', 0 ),
		'rows' => 0,
		'ballot_post_count' => 0,
		'legacy_postmeta_rows' => 0,
	);
	if ( ! $stats['table_exists'] ) {
		return $stats;
	}

	$table = $stats['table_name'];
	$stats['rows'] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" );
	$stats['ballot_post_count'] = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT ballot_post_id) FROM $table" );
	$stats['legacy_postmeta_rows'] = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->postmeta WHERE meta_key LIKE 'myvote_%'" );
	return $stats;
}

function wptm_votes_table_explain_lookup( $ballot_post_id, $contest_key ) {
	if ( ! wptm_votes_table_exists() ) {
		return array();
	}
	global $wpdb;
	$table = wptm_votes_table_name();
	$ballot_post_id = (int) $ballot_post_id;
	$contest_key = sanitize_text_field( (string) $contest_key );
	if ( ! $ballot_post_id || '' === $contest_key ) {
		return array();
	}

	$sql = $wpdb->prepare(
		"EXPLAIN SELECT identifier, vote_value, signature FROM $table WHERE ballot_post_id = %d AND contest_key = %s",
		$ballot_post_id,
		$contest_key
	);
	$plan = $wpdb->get_row( $sql, ARRAY_A );
	return is_array( $plan ) ? $plan : array();
}

function wptm_count_votes($post_id, $votingdata) {

	$added_votes = empty($votingdata['added_votes']) ? array() : $votingdata['added_votes'];
	$woutput = '';
	$winner = array();
	$ranking = array();

	global $wpdb;

	$output = '';
	$ballot_targets = array();

	if ( ! empty( $votingdata['results_ballot_targets'] ) && is_array( $votingdata['results_ballot_targets'] ) ) {
		foreach ( $votingdata['results_ballot_targets'] as $target ) {
			if ( is_object( $target ) ) {
				$target = (array) $target;
			}
			if ( ! is_array( $target ) || empty( $target['contest_key'] ) || empty( $target['ballot_post_id'] ) ) {
				continue;
			}
			$contest_key = sanitize_text_field( (string) $target['contest_key'] );
			$ballot_post_id = (int) $target['ballot_post_id'];
			if ( '' === $contest_key || $ballot_post_id < 1 ) {
				continue;
			}
			$target_key = $ballot_post_id . '::' . $contest_key;
			$ballot_targets[ $target_key ] = array(
				'contest_key' => $contest_key,
				'ballot_post_id' => $ballot_post_id,
			);
		}
	}

	if ( empty( $ballot_targets ) ) {
		foreach ( $votingdata['published_ballots'] as $bkey ) {
			$ballot = $votingdata['ballot'][ $bkey ] ?? null;
			$pid = ( isset( $ballot->ballot_post_id ) ) ? $ballot->ballot_post_id : $votingdata['post_id'];
			$target_key = (int) $pid . '::' . sanitize_text_field( (string) $bkey );
			$ballot_targets[ $target_key ] = array(
				'contest_key' => sanitize_text_field( (string) $bkey ),
				'ballot_post_id' => (int) $pid,
			);
		}
	}

	foreach($ballot_targets as $target) {
		$bkey = $target['contest_key'];
		$pid = (int) $target['ballot_post_id'];
		$results = wptm_get_votes_for_ballot( $pid, $bkey );
		foreach($results as $row) {
			$contest = $bkey; //$p[1];

			if(('Template' == $contest) || ('c' == $contest))



				continue;



			$identifier = sanitize_text_field( (string) ( $row['identifier'] ?? '' ) );
			$vote_value = sanitize_text_field( (string) ( $row['vote_value'] ?? '' ) );
			if ( '' === $vote_value ) {
				continue;
			}



			if(!isset($votingdata['votes'][$contest][$vote_value])) {



				$votingdata['votes'][$contest][$vote_value] = array('count' => 0, 'voters' => array());



			}



			$votingdata['votes'][$contest][$vote_value]['count']++;



			$votingdata['votes'][$contest][$vote_value]['voters'][] = (string) $identifier;



		}



	}



	

	$admin_vote_counter = 0;

	foreach($added_votes as $addit) {
		if ( is_array( $addit ) ) {
			$addit = (object) $addit;
		}
		if ( ! is_object( $addit ) || ! isset( $addit->ballot ) || ! isset( $addit->contestant ) || ! isset( $addit->add ) ) {
			continue;
		}



		if(('Template' == $addit->ballot) || ('c' == $addit->ballot))



			continue;

		if(!isset($votingdata['votes'][$addit->ballot][$addit->contestant])) {

			$votingdata['votes'][$addit->ballot][$addit->contestant] = array('count' => 0, 'voters' => array());

		}

		for($addone = 0; $addone < $addit->add; $addone++) {

			$admin_vote_counter++;

			$votingdata['votes'][$addit->ballot][$addit->contestant]['count']++;

			$votingdata['votes'][$addit->ballot][$addit->contestant]['voters'][] = 'admin added #'.$admin_vote_counter;

		}

	}


	if(!empty($votingdata['votes'])) {

		wptm_sort_contests_by_count_desc($votingdata['votes']);
		$results_contests = array();
		if ( ! empty( $ballot_targets ) ) {
			foreach ( $ballot_targets as $target ) {
				$contest_key = $target['contest_key'];
				if ( ! in_array( $contest_key, $results_contests, true ) ) {
					$results_contests[] = $contest_key;
				}
			}
		}
		if ( empty( $results_contests ) ) {
			$results_contests = $votingdata['published_ballots'];
		}

		$output .= '<div id="votingresults"><h2>Voting Results as of '.rsvpmaker_date('H:i:s',time()).'</h2>';

		foreach($results_contests as $contest) {
			$contestvote = $votingdata['votes'][$contest] ?? array();
			$contest_ballot = $votingdata['ballot'][$contest] ?? null;
			$show_voter_names = ! empty( $contest_ballot ) && ! empty( $contest_ballot->signature_required );

			$label = get_post_meta($post_id,'votelabel_'.$contest,true);

			if(empty($label))

				$label = $contest;

			if('Template' == $label || 'c' == $label)



				continue;



			$ranking[$contest] = sprintf('<h3>Votes for %s</h3>',$label);



			if(empty($contestvote))



				$ranking[$contest] .= '<p>none</p>';



			else {



				$i = 0;



				$count = 0;



				$last = 0;



				$total_votes = 0;



				foreach($contestvote as $name => $count_voters)



				{
					$voters = ( isset( $count_voters['voters'] ) && is_array( $count_voters['voters'] ) )

						? array_unique( $count_voters['voters'] )

						: array();



					$count = ! empty( $voters ) ? sizeof( $voters ) : (int) ( $count_voters['count'] ?? 0 );



					if(!$i && !$count) {



						$winner[$contest] = 'None';



						continue;



					}



					elseif(empty($winner[$contest])) {



						$winner[$contest] = sprintf('%s: %s',$label,$name);



						$winner_score = $count;



					}



					if($i && ($count == $winner_score)) {



						$winner[$contest] .= ' (tie with '.$name.')';



					}



					$signatures = [];

					$admin_added = 0;



					foreach($voters as $voter) {

						if(strpos($voter,'admin added') !== false) {

							$admin_added++;

						}

						elseif(is_numeric($voter) && intval($voter) > 0)

							$signatures[] = wp4t_get_member_name(intval($voter));

					}



					$voter_label = ( $show_voter_names && ! empty( $signatures ) ) ? ' votes from: '.implode(', ',$signatures) : '';
					$ranking[$contest] .= sprintf('<p>%s: %s %s</p>',$name,$count,$voter_label);

					if($admin_added) {

						$ranking[$contest] .= sprintf('<p>%s admin added votes</p>',$admin_added);

					}

					$total_votes += $count;



					$i++;



				}



				$ranking[$contest] .= sprintf('<p>Total votes cast: %s</p>',$total_votes);



			}



	}

	foreach($winner as $w) {
		if($w != 'None')
			$woutput .= $w."\n";

		$output .= '<p>'.$w.'</p>';		
	}

	$output .= '<br /><br /><h2>Detailed Tally</h2>';

	foreach($ranking as $r)



		$output .= $r;



	$output .= '</div>';



	}

	if(isset($_GET['debug']))

		$output .= '<pre>'.var_export($votingdata,true).'</pre>';

	return array('output' => $output, 'winners' => $woutput);
}


function wp4t_hour_past($post_id) {



	$archived = get_post_meta($post_id,'role_data_archived',true);



	if($archived)



		return true;



	//otherwise check how much time has passed



	global $wpdb;



	$event_table = get_rsvpmaker_event_table();



	$timerow = $wpdb->get_row($wpdb->prepare("SELECT ts_start, ts_end FROM $event_table WHERE event = %d", intval($post_id)));



	if(empty($timerow))



		return false;



	if($timerow->ts_end > $timerow->ts_start)



		$end = (int) $timerow->ts_end;



	else



		$end = $timerow->ts_start + (2*HOUR_IN_SECONDS); // not set or corrupted



	return (time() > ($end + HOUR_IN_SECONDS));



}



function wp4t_evaluation_link($atts) {



	if(isset($atts['project']))



	{



		$get = $_GET;



		$get['project'] = preg_replace('/Level.+/',$atts['project'],$get['project']);



		$url = add_query_arg($get,admin_url('admin.php'));



		return sprintf('<a href="%s">%s</a>',$url,wp4t_get_project_text($get['project']));



	}



}



if(!function_exists('get_rsvpmaker_timestamp')) {



	function get_rsvpmaker_timestamp( $post_id ) {



		$event = get_rsvpmaker_event($post_id);



		if(!empty($event) && !empty($event->ts_start))



			return intval($event->ts_start);



	}	



}



function wpt_rsvpmaker_admin_heading($headline, $function, $tag = '', $sidebar = '') {



	if(function_exists('rsvpmaker_admin_heading'))



		rsvpmaker_admin_heading($headline,$function,$tag,$sidebar);



	else

		echo '<h1>'. esc_html( $headline ) . '</h1>';

}


//remove? add_filter('rsvpmaker-admin-heading-help','wpt_rsvpmaker_admin_heading_help',12,3);



function wpt_rsvpmaker_admin_heading_help($content,$function='',$tag='') {



	if($function == 'rsvpmaker_template_list') {



		$content .= '<p><a href="https://toastmost.org/knowledge-base/updating-your-meeting-event-template-and-future-meetings/">Templates for Toastmasters Meetings</a></p>';



	}



	return $content; 



}



function clean_toastmasters_id() {



	global $wpdb;



	$sql = "SELECT * FROM $wpdb->usermeta WHERE `meta_key` LIKE 'toastmasters_id' AND meta_value != '0' AND (meta_value LIKE '0%' OR meta_value LIKE 'PN-%') ";



	$results = $wpdb->get_results($sql);



	foreach($results as $row) {



		$row->meta_value = intval(str_replace('PN-','',$row->meta_value));



		$sql = $wpdb->prepare("UPDATE $wpdb->usermeta SET meta_value = %d WHERE umeta_id = %d", intval($row->meta_value), intval($row->umeta_id));

		$wpdb->query($sql);



	}



}



function is_toastmost_site() {



	return (defined('DOMAIN_CURRENT_SITE') &&  'toastmost.org' == DOMAIN_CURRENT_SITE);



}



function include_toastmost_calendar() {



$domain = $_SERVER['SERVER_NAME'];



$thumbnail = '';



$page_on_front = get_option('page_on_front');



if($page_on_front) {



	if(empty($thumbnail)) {



		$front = get_post($page_on_front);



		preg_match('/<img.+?src=[\'"]([^\'"]+)[\'"].*?>/i', $front->post_content, $match);



		if(!empty($match[1]))



			$thumbnail = $match[1];



	}



	if(empty($thumbnail))



		$thumbnail = get_the_post_thumbnail_url($page_on_front);



	$preview = (empty($thumbnail)) ? '' : sprintf('<br>Suggestion <img src="%s" style="max-width: 200px;" />',$thumbnail);



}



$preview = (empty($thumbnail)) ? '' : sprintf('<br>Suggestion <img src="%s" style="max-width: 200px;" />',$thumbnail);



?>



<p>Although your website is not hosted on the Toastmost service, you have the option of having your meetings listed on this consolidated calendar of events published at <a href="https://toastmost.org/calendar/">toastmost.org/calendar/</a>.</p>



<h3>Add <?php echo esc_html( $domain ); ?></h3>



<form id="external" method="post" target="_blank" action="https://toastmost.org/calendar/"><input type="hidden" name="extcal" value="https://toastmost.org/calendar/"><input type="hidden" name="domain" value="<?php echo esc_attr( $domain ); ?>">



<?php wp_nonce_field( RSVPMAKER_NONCE_ACTION, RSVPMAKER_NONCE_FIELD ); ?>



<p>Club Name<br><input type="text" name="name" style="width: 80%" value="<?php echo esc_attr( get_bloginfo('name') ); ?>"></p>



<p>Featured image (optional, include complete url)<br><input  style="width: 80%" type="text" name="image" value="<?php echo esc_url( $thumbnail ); ?>"><?php echo wp_kses($preview , dcarr_kses_form()); ?></p><p><button>Add</button></p></form>	



<h3>Remove <?php echo esc_html( $domain ); ?></h3>



<form id="remove_external" method="get" target="_blank" action="https://toastmost.org/calendar/"><input type="hidden" name="extcal" value="https://toastmost.org/calendar/"><input type="hidden" name="remove_ext" value="<?php echo esc_attr( $domain ); ?>">



<?php wp_nonce_field( RSVPMAKER_NONCE_ACTION, RSVPMAKER_NONCE_FIELD ); ?>



<p><button>Remove</button></p></form>



<iframe src="https://toastmost.org/calendar/?print=1" width="100%" height="1000"></iframe>



<?php



}



add_filter('option_rsvpmaker_email_custom_styles','wp4t_agenda_rsvpmaker_email_custom_styles');



function wp4t_agenda_rsvpmaker_email_custom_styles ($option) {



	if(!is_array($option))



		$option = array();



		



	$css = '



	.stoplight_block {



		display: inline-block; margin-bottom: 3px;



		}



		.role {



		font-weight: bold;



		}



		.role_agenda_note {



		font-style: italic;



		}



		.speechtime {



			text-align: center;



		}



		.officers_label {font-weight: bold;}



		.officer_entity {margin-top: 10px;}



		.timeblock {display: inline-block; width: 6em; margin: 0px; font-weight: bold; text-indent: 0}



		.notime {display: inline-block; width: 6em; margin: 0px; font-weight: bold; text-indent: 0}



		.speaker-details {



			margin-left: 6em;



		}'."\n".get_option( 'wp4toastmasters_agenda_css' );



	$tmarray = rsvpmaker_css_to_array($css);



	foreach($tmarray as $index => $value)



	if(empty($option[$index]))



		$option[$index] = $value;



return $option;



}

function wpt_norole($post_id, $return_ids = false) {



global $wpdb;



$hasrole  = array();



$wp4t_norole   = array();



$date     = get_rsvp_date( $post_id );



$absences = wp4t_get_absences_array( $post_id );



$sql      = $wpdb->prepare("SELECT * FROM $wpdb->postmeta WHERE post_id = %d AND meta_value > 0 AND meta_key LIKE %s", intval($post_id), $wpdb->esc_like('_role_%'));

$results  = $wpdb->get_results( $sql );



foreach ( $results as $row ) {



	$hasrole[] = $row->meta_value;



}



$users = get_users( 'blog_id=' . get_current_blog_id() );



foreach ( $users as $user ) {



	if ( ! in_array( $user->ID, $hasrole ) && ! in_array( $user->ID, $absences ) ) {



		$userdata = get_userdata( $user->ID );



		if($return_ids) {



			$wp4t_norole[$userdata->first_name . ' ' . $userdata->last_name] = $user->ID;



		}



		else



			$wp4t_norole[] = $userdata->first_name . ' ' . $userdata->last_name;



	}



}



if($return_ids)



	ksort($wp4t_norole);



else



	sort( $wp4t_norole );



return $wp4t_norole;



}



add_action('pre_get_users','wp4t_fix_cache_users_bug');



function wp4t_fix_cache_users_bug($query = null) {



	if ( ! function_exists( 'cache_users' ) ) {



		require_once ABSPATH . WPINC . '/pluggable.php';



	}	



}



function wp4t_jsonBlockDataOutput($block, $post_id) {
	if ( empty( $block ) ) {
		return;
	}

	if ( ! function_exists( 'wp4t_normalize_block_text_value' ) ) {
		function wp4t_normalize_block_text_value( $value ) {
			if ( is_string( $value ) ) {
				return function_exists( 'wp4t_decode_editable_note_content' ) ? wp4t_decode_editable_note_content( $value ) : $value;
			}

			if ( is_array( $value ) ) {
				foreach ( $value as $key => $item ) {
					$value[ $key ] = wp4t_normalize_block_text_value( $item );
				}
				return $value;
			}

			if ( is_object( $value ) ) {
				foreach ( $value as $key => $item ) {
					$value->$key = wp4t_normalize_block_text_value( $item );
				}
				return $value;
			}

			return $value;
		}
	}

	$block = wp4t_normalize_block_text_value( $block );

	if ( ! function_exists( 'wp4t_normalize_note_innerhtml' ) ) {
		function wp4t_normalize_note_innerhtml( $inner_html, $class_name ) {
			$inner_html = trim( (string) $inner_html );
			if ( '' === $inner_html ) {
				return '';
			}

			$is_nested_paragraph = preg_match( '/^<p\b[^>]*>.*<p\b/is', $inner_html );
			if ( $is_nested_paragraph ) {
				$parts = array();
				if ( preg_match_all( '/<p\b[^>]*>(.*?)<\/p>/is', $inner_html, $matches ) ) {
					foreach ( $matches[1] as $part ) {
						$part = trim( $part );
						if ( '' !== $part ) {
							$parts[] = $part;
						}
					}
				}

				if ( ! empty( $parts ) ) {
					return sprintf(
						'<p class="%s">%s</p>',
						esc_attr( $class_name ),
						implode( '<br /><br />', $parts )
					);
				}
			}

			$is_single_paragraph = preg_match( '/^<p\b/i', $inner_html )
				&& preg_match( '/<\/p>\s*$/i', $inner_html )
				&& ( 1 === preg_match_all( '/<p\b/i', $inner_html ) );

			if ( $is_single_paragraph ) {
				return preg_replace(
					'/^<p\b[^>]*>/i',
					sprintf( '<p class="%s">', esc_attr( $class_name ) ),
					$inner_html,
					1
				);
			}

			return $inner_html;
		}
	}

	$block_name = empty( $block->blockName ) ? '' : $block->blockName;
	if ( in_array( $block_name, array( 'wp4toastmasters/agendanoterich2', 'wp4toastmasters/signupnote' ), true ) ) {
		$class_name = ( 'wp4toastmasters/agendanoterich2' === $block_name )
			? 'wp-block-wp4toastmasters-agendanoterich2'
			: 'wp-block-wp4toastmasters-signupnote';

		if ( ! empty( $block->innerHTML ) && is_string( $block->innerHTML ) ) {
			$block->innerHTML = wp4t_normalize_note_innerhtml( $block->innerHTML, $class_name );
		} elseif ( ! empty( $block->attrs ) && ! empty( $block->attrs->content ) ) {
			$block->innerHTML = sprintf(
				'<p class="%s">%s</p>',
				esc_attr( $class_name ),
				wp_kses( (string) $block->attrs->content , dcarr_kses_form())
			);
		}
	}

	if ( 'wp4toastmasters/milestone' === $block_name ) {
		$label = '';
		if ( ! empty( $block->attrs ) && isset( $block->attrs->label ) ) {
			$label = (string) $block->attrs->label;
		}

		$block->innerHTML = sprintf(
			'<div class="wp-block-wp4toastmasters-milestone"><p>%s</p></div>',
			esc_html( $label )
		);
	}

	$attrs = ($block->attrs)
		? wp_json_encode( $block->attrs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT )
		: '';

	if(!empty($block->innerHTML) || (!empty($block->innerBlocks) && sizeof($block->innerBlocks)) ) {

		$output = sprintf('<!-- wp:%s %s -->',$block->blockName,$attrs)."\n";

		if(!empty($block->innerHTML))

			$output .= $block->innerHTML."\n";

		if(!empty($block->innerBlocks) && is_array($block->innerBlocks) && sizeof($block->innerBlocks)) {

			foreach($block->innerBlocks as $innerblock) {

				$output .= wp4t_jsonBlockDataOutput($innerblock,$post_id);

			}

		}

		$output .= sprintf('<!-- /wp:%s -->',$block->blockName)."\n\n";

	}

	else

		$output = sprintf('<!-- wp:%s %s /-->',$block->blockName,$attrs)."\n\n";

	return $output;

}



function wp4t_get_to_attributes ($evalme_mode = 'evaluation') {

	global $post, $wpdb;

	if(empty($_GET))

		return ' mode="" ';

	$output = '';

	foreach($_GET as $key => $value) {



		$output .= ' '.sanitize_text_field($key).'="';



		$output .= esc_attr(sanitize_text_field($value)).'" ';



	}



	if(isset($_GET['evalme'])) {

		$output .= ' mode="'.$evalme_mode.'" ';

		$member = intval($_GET['evalme']);

		$key = $wpdb->get_var($wpdb->prepare("SELECT meta_key FROM $wpdb->postmeta WHERE meta_key LIKE %s AND meta_value = %d AND post_id = %d", $wpdb->esc_like('_role_Speaker%'), intval($member), intval($post->ID)));



		if($key) {



			$speakerdata = wp4t_get_speaker_array_by_field($key,$member,$post->ID);



			$speakerdata['name'] = wp4t_get_member_name($member);



			foreach($speakerdata as $key => $value) {



				$output .= ' '.sanitize_text_field($key).'="';



				$output .= esc_attr(sanitize_text_field($value)).'" ';



			}	



		}



	}



	return $output;



}



function wpt_user_is_speaker($user_id, $post_id) {



global $wpdb;



return $wpdb->get_var($wpdb->prepare("SELECT meta_value FROM $wpdb->postmeta WHERE post_id = %d AND meta_value = %d AND meta_key LIKE %s", intval($post_id), intval($user_id), $wpdb->esc_like('_role_Speaker%')));



}



function wp4t_data_model_update () {



$version = 'awesome2023';



$model = get_option('wp4t_data_model');



if($version == $model)



	return;



	update_option("wp4t_data_model_update",time());



	global $wpdb;	



	$meetings = future_toastmaster_meetings(10);



	$past = past_toastmaster_meetings(20);



	$rolekeys = [];



	$roles = [];



	$output = '';



	$allresults = [];



	foreach($meetings as $meeting) {



		$data = wpt_blocks_to_data( $meeting->post_content );



		$output = '';



		foreach($data as $item) {



			if(!empty($item["role"]))



			{



				$p = explode(' ',$item["role"]);



				if(!in_array($p[0],$rolekeys))



					$rolekeys[] = $p[0];



			}



		}	



	}



	foreach($past as $meeting) {



		$data = wpt_blocks_to_data( $meeting->post_content );



		foreach($data as $item) {



			if(!empty($item["role"]))



			{



				$p = explode(' ',$item["role"]);



				if(!in_array($p[0],$rolekeys))



					$rolekeys[] = $p[0];



			}



		}	



	}



	foreach($rolekeys as $key) {



		$sql = $wpdb->prepare("SELECT * FROM $wpdb->postmeta WHERE meta_key LIKE %s", $wpdb->esc_like('_' . $key . '%'));

		$results = $wpdb->get_results($sql);



		foreach($results as $row) {



			$sql = $wpdb->prepare("UPDATE $wpdb->postmeta SET meta_key = %s WHERE meta_id = %d", '_role' . $row->meta_key, intval($row->meta_id));

			$wpdb->query($sql);



		}



	}



	$wpdb->query($wpdb->prepare("UPDATE $wpdb->postmeta SET meta_key = %s WHERE meta_key LIKE %s", '_reminder_email', $wpdb->esc_like('_role_reminder_email')));



	$results = $wpdb->get_results($wpdb->prepare("SELECT * FROM $wpdb->postmeta WHERE meta_key LIKE %s OR meta_key LIKE %s OR meta_key LIKE %s OR meta_key LIKE %s OR meta_key LIKE %s OR meta_key LIKE %s", $wpdb->esc_like('_manual_Speaker%'), $wpdb->esc_like('_title_Speaker%'), $wpdb->esc_like('_intro_Speaker%'), $wpdb->esc_like('_maxtime_Speaker%'), $wpdb->esc_like('_display_time_Speaker%'), $wpdb->esc_like('_project_Speaker%')));



	foreach($results as $row) {



		$row->meta_key = str_replace('_Speaker','_role_Speaker',$row->meta_key);

		$wpdb->query($wpdb->prepare("UPDATE $wpdb->postmeta SET meta_key = %s WHERE meta_id = %d", $row->meta_key, intval($row->meta_id)));



	}



update_option("wp4t_data_model",$version);



}

//before recorded
add_action('update_postmeta','wpt_updated_postmeta',10,4);

function wpt_updated_postmeta($meta_id, $post_id, $meta_key, $meta_value) {
	global $current_user;
	//add_post_meta( $post_id, 'maybe_activity', $meta_key.' = '.$meta_value.' current_user='.$current_user->ID );

	if(strpos($meta_key,'_role_') === false) {
		return;
	}
	// Exclude metadata about changes, not the role assignments themselves
	if(strpos($meta_key,'_changed') === 0) {
		return;
	}
	// Skip logging for intro/title/manual/project text fields that aren't the main role assignment
	if(strpos($meta_key,'_intro_role_') === 0 || strpos($meta_key,'_title_role_') === 0 || strpos($meta_key,'_manual_role_') === 0 || strpos($meta_key,'_project_role_') === 0 || strpos($meta_key,'_display_time_role_') === 0 || strpos($meta_key,'_maxtime_role_') === 0) {
		return;
	}
	$was = get_post_meta($post_id,$meta_key,true);
	if(empty($current_user->ID))
		$by = isset($_GET['oneclick']) ? 'oneclick' : 'unknown';
	else
		$by = $current_user->ID;
	update_post_meta($post_id,'_changed'.$meta_key,array('time' => time(), 'assigned_to' => $meta_value, 'by' => $by,'was' => $was));
	$ts               = get_rsvpmaker_timestamp( $post_id );
	$soon = ($ts < time() + DAY_IN_SECONDS);
	if($soon && empty($didthis) && !wpt_exclude_agenda_functions()) {
		wp_unschedule_hook( 'wp4t_log_notify'); //clear any that might be waiting
		wp_schedule_single_event( time() + 1800, 'wp4t_log_notify', array($post_id));
		$didthis = true;
	}
}

function wpt_get_former_member_emails() {



	global $wpdb;



	$former_emails = [];



	$member_emails = [];



	$members = wp4t_get_club_members();



	foreach($members as $m) {



		$member_emails[] = $m->user_email;



	}



	$sql = $wpdb->prepare('SELECT * FROM ' . $wpdb->prefix . 'users_archive');



$results = $wpdb->get_results( $sql );



foreach($results as $row) {



	if(is_user_member_of_blog($row->user_id) )



		continue;



	if(in_array($row->email,$former_emails))



		continue;



	$former_emails[] = $row->email;



	}



	return $former_emails;



}



function wp4t_get_tm_guest_registration() {
	return '<!-- wp:group {"metadata":{"name":"Guest Registration"},"layout":{"type":"default"}} -->
<div class="wp-block-group"><!-- wp:heading -->
<h2 class="wp-block-heading" id="visit">Visit as a Guest</h2>
<!-- /wp:heading -->
<!-- wp:query {"queryId":0,"query":{"perPage":"1","pages":0,"offset":0,"postType":"rsvpmaker","order":"asc","author":"","search":"","exclude":[],"sticky":"","inherit":false,"eventOrder":"future","excludeType":0},"namespace":"rsvpmaker/rsvpmaker-loop"} -->
<div class="wp-block-query"><!-- wp:post-template {"layout":{"type":"grid","columnCount":1}} -->
<!-- wp:post-title {"level":3,"isLink":true} /-->
<!-- wp:rsvpmaker/loop-blocks -->
<div class="wp-block-rsvpmaker-loop-blocks"><!-- wp:rsvpmaker/rsvpdateblock /-->
<!-- wp:rsvpmaker/button -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"style":{"color":{"background":"#f71b1b"},"className":"rsvplink","border":{"radius":"14px"}}} -->
<div class="wp-block-button"><a class="wp-block-button__link has-background wp-element-button" href="#rsvpnow" style="border-radius:14px;background-color:#f71b1b">RSVP Now!</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
<!-- /wp:rsvpmaker/button --></div>
<!-- /wp:rsvpmaker/loop-blocks -->
<!-- /wp:post-template --></div>
<!-- /wp:query -->
<!-- wp:query {"queryId":0,"query":{"perPage":"5","pages":0,"offset":"1","postType":"rsvpmaker","order":"asc","author":"","search":"","exclude":[],"sticky":"","inherit":false,"eventOrder":"future","excludeType":0},"namespace":"rsvpmaker/rsvpmaker-loop"} -->
<div class="wp-block-query"><!-- wp:post-template {"layout":{"type":"grid","columnCount":1}} -->
<!-- wp:rsvpmaker/title-date {"style":{"spacing":{"padding":{"top":"0","bottom":"0","left":"0","right":"0"},"margin":{"top":"0","bottom":"0","left":"0","right":"0"}},"typography":{"lineHeight":"1"}}} /-->
<!-- /wp:post-template --></div>
<!-- /wp:query --></div>
<!-- /wp:group -->';
}



function wp4t_tm_random_available_check() {



	global $wpdb;



	global $post;



	global $current_user;



	global $random_available;



		if ( ! empty( $random_available ) ) {



			return $random_available;



		} else {



			$random_available = array();



		}



		if ( isset( $_REQUEST['rm'] ) ) {



	



			if ( isset( $_REQUEST['sure'] ) ) {



				$sure = intval($_REQUEST['sure']);



				update_user_meta( $current_user->ID, 'assign_okay', $sure );



			}



	



			$sql     = $wpdb->prepare("SELECT meta_value FROM $wpdb->postmeta WHERE meta_key LIKE %s AND post_id = %d", $wpdb->esc_like('_role_%'), intval($post->ID));

			$results = $wpdb->get_results( $sql );



	



			$preassigned = array();



			global $histories;



			if ( empty( $histories ) ) {



				$histories = wp4t_tm_get_histories();



			}



	



			foreach ( $results as $row ) {



				if ( is_numeric( $row->meta_value ) ) {



					$preassigned[] = $row->meta_value;



				}



			}



	



			$blogusers = get_users( 'blog_id=' . get_current_blog_id() );



			foreach ( $blogusers as $user ) {



				if ( isset( $_GET['debug'] ) ) {

					echo '<div style="background-color: #fff;">test user ' . intval( $user->ID ) . ': <pre>';


					echo "\npreassigned";



					echo '<pre>' . esc_html( print_r( $preassigned, true ) ) . '</pre>';



					echo "\naway";



					print_r( $histories[ $user->ID ]->away_active );



					echo '</pre></div>';



				}



	



				if ( in_array( $user->ID, $preassigned ) ) {



					continue;



				}



				if ( ! empty( $histories[ $user->ID ]->away_active ) ) {



					continue;



				}

				$userdata = get_userdata( $user->ID );



				//if($userdata->hidden_profile)



				// continue;



				if ( is_array( $random_available ) ) {



					$random_available[] = $user->ID;



				} elseif ( isset( $_GET['debug'] ) ) {



					echo '<div>not an array"';



					print_r( $random_array );



					echo '"</div>';



				}



				if ( isset( $_GET['debug'] ) ) {



					echo '<div style="background-color: #fff;">add to array ' . esc_html( $user->ID );



					echo '<pre>' . esc_html( print_r( $random_available, true ) ) . '</pre>';



					echo '</div>';



				}



			}



			if ( ! empty( $random_available ) && is_array( $random_available ) ) {



				shuffle( $random_available );



			}



		}



	return $random_available;



}



function wpt_mobile_translations() {

	$translations = get_transient('wp4t_translations');
	if($translations) {
		return $translations;
	}

	$locale = get_locale();



	if($locale == 'en_EN')



		return;



	global $toast_roles;



	$translations = $toast_roles;



	$localkey = 'wp4t_translations_'.$locale;



	$localtranslations = get_option($localkey,[]);



	$terms = array(



		'Take Role' => esc_html__('Take Role','rsvpmaker-for-toastmasters'),



		'Cancel' => esc_html__('Cancel','rsvpmaker-for-toastmasters'),



		'Edit' => esc_html__('Edit','rsvpmaker-for-toastmasters'),



		'Suggest' => esc_html__('Suggest','rsvpmaker-for-toastmasters'),



		'Delete' => esc_html__('Delete','rsvpmaker-for-toastmasters'),



		'Select' => esc_html__('Select','rsvpmaker-for-toastmasters'),



		'Send Email' => esc_html__('Send Email','rsvpmaker-for-toastmasters'),



		'Request by Email' => esc_html__('Request by Email','rsvpmaker-for-toastmasters'),



		'Suggest' => esc_html__('Suggest','rsvpmaker-for-toastmasters'),



		'Vote' => esc_html__('Vote','rsvpmaker-for-toastmasters'),



		'Voting' => esc_html__('Voting','rsvpmaker-for-toastmasters'),



		'Home' => esc_html__('Home','rsvpmaker-for-toastmasters'),



		'Agenda' => esc_html__('Agenda','rsvpmaker-for-toastmasters'),



		'Timer' => esc_html__('Timer','rsvpmaker-for-toastmasters'),



		'Start' => esc_html__('Start','rsvpmaker-for-toastmasters'),



		'Stop' => esc_html__('Stop','rsvpmaker-for-toastmasters'),



		'Pause' => esc_html__('Pause','rsvpmaker-for-toastmasters'),



		'Settings' => esc_html__('Settings','rsvpmaker-for-toastmasters'),



		"Vote Counter's Tool" => esc_html__("Vote Counter's Tool",'rsvpmaker-for-toastmasters'),



		"Publish" => esc_html__("Publish",'rsvpmaker-for-toastmasters'),



		"Unpublish" => esc_html__("Unpublish",'rsvpmaker-for-toastmasters'),



		"New Ballot" => esc_html__("New Ballot",'rsvpmaker-for-toastmasters'),



		"Include for every meeting" => esc_html__("Include for every meeting",'rsvpmaker-for-toastmasters'),



		"Signature Required" => esc_html__("Signature Required",'rsvpmaker-for-toastmasters'),



		"Send web voting link" => esc_html__("Send web voting link",'rsvpmaker-for-toastmasters'),



		"Email the link to me" => esc_html__("Email the link to me",'rsvpmaker-for-toastmasters'),



		"Email the link to members" => esc_html__("Email the link to members",'rsvpmaker-for-toastmasters'),



		"Reset Ballot" => esc_html__("Reset Ballot",'rsvpmaker-for-toastmasters'),



		"Domain or domain|code" => esc_html__("Domain or domain|code",'rsvpmaker-for-toastmasters'),



		"Code or email" => esc_html__("Code or email",'rsvpmaker-for-toastmasters'),



		"Add" => esc_html__("Add",'rsvpmaker-for-toastmasters'),



		"Reset Clubs List" => esc_html__("Reset Clubs List",'rsvpmaker-for-toastmasters'),



		"Assign" => esc_html__("Assign","rsvpmaker-for-toastmasters"),



		"Back to Vote Counter Controls?" => esc_html__("Back to Vote Counter Controls?","rsvpmaker-for-toastmasters"),



		"Backup Speaker" => esc_html__("Backup Speaker","rsvpmaker-for-toastmasters"),



		"Checking for ballots ..." => esc_html__("Checking for ballots ...","rsvpmaker-for-toastmasters"),



		"Done" => esc_html__("Done","rsvpmaker-for-toastmasters"),



		"Go Back" => esc_html__("Go Back","rsvpmaker-for-toastmasters"),



		"Language Preference" => esc_html__("Language Preference","rsvpmaker-for-toastmasters"),



		"Log missed translations" => esc_html__("Log missed translations","rsvpmaker-for-toastmasters"),



		"Members can vote using the app or a web link." => esc_html__("Members can vote using the app or a web link.","rsvpmaker-for-toastmasters"),



		"Note" => esc_html__("Note","rsvpmaker-for-toastmasters"),



		"Or Type Choice" => esc_html__("Or Type Choice","rsvpmaker-for-toastmasters"),



		"Planned Absence" => esc_html__("Planned Absence","rsvpmaker-for-toastmasters"),



		"Progress Report" => esc_html__("Progress Report","rsvpmaker-for-toastmasters"),



		"Send Web Voting Link" => esc_html__("Send Web Voting Link","rsvpmaker-for-toastmasters"),



		"Status: French translation started." => esc_html__("Status: French translation started.","rsvpmaker-for-toastmasters"),



		"Status: Spanish planned." => esc_html__("Status: Spanish planned.","rsvpmaker-for-toastmasters"),



		"Suggest Role" => esc_html__("Suggest Role","rsvpmaker-for-toastmasters"),



		"Translation" => esc_html__("Translation","rsvpmaker-for-toastmasters"),



		"Use this function to recommend that another member take the selected role" => esc_html__("Use this function to recommend that another member take the selected role","rsvpmaker-for-toastmasters"),



		"Voted" => esc_html__("Voted","rsvpmaker-for-toastmasters"),



		"beta" => esc_html__("beta","rsvpmaker-for-toastmasters"),



	"Path Not Set" => esc_html__("Path Not Set",'rsvpmaker-for-toastmasters'),



	"Dynamic Leadership" => esc_html__("Dynamic Leadership",'rsvpmaker-for-toastmasters'),



	"Effective Coaching" => esc_html__("Effective Coaching",'rsvpmaker-for-toastmasters'),



	"Engaging Humor" => esc_html__("Engaging Humor",'rsvpmaker-for-toastmasters'),



	"Innovative Planning" => esc_html__("Innovative Planning",'rsvpmaker-for-toastmasters'),



	"Leadership Development" => esc_html__("Leadership Development",'rsvpmaker-for-toastmasters'),



	"Motivational Strategies" => esc_html__("Motivational Strategies",'rsvpmaker-for-toastmasters'),



	"Persuasive Influence" => esc_html__("Persuasive Influence",'rsvpmaker-for-toastmasters'),



	"Presentation Mastery" => esc_html__("Presentation Mastery",'rsvpmaker-for-toastmasters'),



	"Strategic Relationships" => esc_html__("Strategic Relationships",'rsvpmaker-for-toastmasters'),



	"Team Collaboration" => esc_html__("Team Collaboration",'rsvpmaker-for-toastmasters'),



	"Visionary Communication" => esc_html__("Visionary Communication",'rsvpmaker-for-toastmasters'),



	"Pathways 360" => esc_html__("Pathways 360",'rsvpmaker-for-toastmasters'),



	"Pathways Mentor Program" => esc_html__("Pathways Mentor Program",'rsvpmaker-for-toastmasters'),



	"Other" => esc_html__("Other",'rsvpmaker-for-toastmasters'),



	"Level" => esc_html__("Level",'rsvpmaker-for-toastmasters'),



	"Pathways 360Â° Evaluation" => esc_html__("Pathways 360Â° Evaluation",'rsvpmaker-for-toastmasters'),



	"Mentor Program: Mentoring" => esc_html__("Mentor Program: Mentoring",'rsvpmaker-for-toastmasters'),



	"Mentor Program: Advanced Mentoring" => esc_html__("Mentor Program: Advanced Mentoring",'rsvpmaker-for-toastmasters'),



	"Ice Breaker" => esc_html__("Ice Breaker",'rsvpmaker-for-toastmasters'),



	"Evaluation and Feedback - First Speech" => esc_html__("Evaluation and Feedback - First Speech",'rsvpmaker-for-toastmasters'),



	"Evaluation and Feedback - Second Speech" => esc_html__("Evaluation and Feedback - Second Speech",'rsvpmaker-for-toastmasters'),



	"Evaluation and Feedback - Evaluator Speech" => esc_html__("Evaluation and Feedback - Evaluator Speech",'rsvpmaker-for-toastmasters'),



	"Writing a Speech with Purpose" => esc_html__("Writing a Speech with Purpose",'rsvpmaker-for-toastmasters'),



	"Introduction to Vocal Variety and Body Language" => esc_html__("Introduction to Vocal Variety and Body Language",'rsvpmaker-for-toastmasters'),



	"Introduction to Vocal Variety and Body Language - Emphasis on Vocal Variety" => esc_html__("Introduction to Vocal Variety and Body Language - Emphasis on Vocal Variety",'rsvpmaker-for-toastmasters'),



	"Researching and Presenting" => esc_html__("Researching and Presenting",'rsvpmaker-for-toastmasters'),



	"Understanding Your Leadership Style" => esc_html__("Understanding Your Leadership Style",'rsvpmaker-for-toastmasters'),



	"Understanding Your Communication Style" => esc_html__("Understanding Your Communication Style",'rsvpmaker-for-toastmasters'),



	"Introduction to Toastmasters Mentoring" => esc_html__("Introduction to Toastmasters Mentoring",'rsvpmaker-for-toastmasters'),



	"Negotiate the Best Outcome" => esc_html__("Negotiate the Best Outcome",'rsvpmaker-for-toastmasters'),



	"Active Listening" => esc_html__("Active Listening",'rsvpmaker-for-toastmasters'),



	"Connect with Storytelling" => esc_html__("Connect with Storytelling",'rsvpmaker-for-toastmasters'),



	"Connect with Your Audience" => esc_html__("Connect with Your Audience",'rsvpmaker-for-toastmasters'),



	"Creating Effective Visual Aids" => esc_html__("Creating Effective Visual Aids",'rsvpmaker-for-toastmasters'),



	"Deliver Social Speeches - First Speech" => esc_html__("Deliver Social Speeches - First Speech",'rsvpmaker-for-toastmasters'),



	"Deliver Social Speeches - Second Speech" => esc_html__("Deliver Social Speeches - Second Speech",'rsvpmaker-for-toastmasters'),



	"Effective Body Language" => esc_html__("Effective Body Language",'rsvpmaker-for-toastmasters'),



	"Focus on the Positive" => esc_html__("Focus on the Positive",'rsvpmaker-for-toastmasters'),



	"Inspire Your Audience" => esc_html__("Inspire Your Audience",'rsvpmaker-for-toastmasters'),



	"Know Your Sense of Humor" => esc_html__("Know Your Sense of Humor",'rsvpmaker-for-toastmasters'),



	"Make Connections Through Networking" => esc_html__("Make Connections Through Networking",'rsvpmaker-for-toastmasters'),



	"Prepare for an Interview" => esc_html__("Prepare for an Interview",'rsvpmaker-for-toastmasters'),



	"Using Descriptive Language" => esc_html__("Using Descriptive Language",'rsvpmaker-for-toastmasters'),



	"Using Presentation Software" => esc_html__("Using Presentation Software",'rsvpmaker-for-toastmasters'),



	"Understanding Vocal Variety" => esc_html__("Understanding Vocal Variety",'rsvpmaker-for-toastmasters'),



	"Manage Change" => esc_html__("Manage Change",'rsvpmaker-for-toastmasters'),



	"Building a Social Media Presence" => esc_html__("Building a Social Media Presence",'rsvpmaker-for-toastmasters'),



	"Create a Podcast" => esc_html__("Create a Podcast",'rsvpmaker-for-toastmasters'),



	"Manage Online Meetings" => esc_html__("Manage Online Meetings",'rsvpmaker-for-toastmasters'),



	"Managing a Difficult Audience" => esc_html__("Managing a Difficult Audience",'rsvpmaker-for-toastmasters'),



	"Manage Projects Successfully - First Speech" => esc_html__("Manage Projects Successfully - First Speech",'rsvpmaker-for-toastmasters'),



	"Manage Projects Successfully - Second Speech" => esc_html__("Manage Projects Successfully - Second Speech",'rsvpmaker-for-toastmasters'),



	"Public Relations Strategies" => esc_html__("Public Relations Strategies",'rsvpmaker-for-toastmasters'),



	"Question-and-Answer Session" => esc_html__("Question-and-Answer Session",'rsvpmaker-for-toastmasters'),



	"Write a Compelling Blog" => esc_html__("Write a Compelling Blog",'rsvpmaker-for-toastmasters'),



	"Lead in Any Situation" => esc_html__("Lead in Any Situation",'rsvpmaker-for-toastmasters'),



	"Reflect on Your Path" => esc_html__("Reflect on Your Path",'rsvpmaker-for-toastmasters'),



	"Ethical Leadership" => esc_html__("Ethical Leadership",'rsvpmaker-for-toastmasters'),



	"High Performance Leadership - First Speech" => esc_html__("High Performance Leadership - First Speech",'rsvpmaker-for-toastmasters'),



	"High Performance Leadership - Second Speech" => esc_html__("High Performance Leadership - Second Speech",'rsvpmaker-for-toastmasters'),



	"Leading in Your Volunteer Organization" => esc_html__("Leading in Your Volunteer Organization",'rsvpmaker-for-toastmasters'),



	"Lessons Learned" => esc_html__("Lessons Learned",'rsvpmaker-for-toastmasters'),



	"Moderate a Panel Discussion" => esc_html__("Moderate a Panel Discussion",'rsvpmaker-for-toastmasters'),



	"Prepare to Speak Professionally" => esc_html__("Prepare to Speak Professionally",'rsvpmaker-for-toastmasters'),



	"DTM Project Speech 1" => esc_html__("DTM Project Speech 1",'rsvpmaker-for-toastmasters'),



	"DTM Project Speech 2" => esc_html__("DTM Project Speech 2",'rsvpmaker-for-toastmasters'),



	"Pathways 360 Evaluation" => esc_html__("Pathways 360 Evaluation",'rsvpmaker-for-toastmasters'),



	"Reaching Consensus - Assignment Option 1" => esc_html__("Reaching Consensus - Assignment Option 1",'rsvpmaker-for-toastmasters'),



	"Reaching Consensus - Assignment Option 2" => esc_html__("Reaching Consensus - Assignment Option 2",'rsvpmaker-for-toastmasters'),



	"Improvement Through Positive Coaching" => esc_html__("Improvement Through Positive Coaching",'rsvpmaker-for-toastmasters'),



	"Engage Your Audience with Humor" => esc_html__("Engage Your Audience with Humor",'rsvpmaker-for-toastmasters'),



	"The Power of Humor in an Impromptu Speech" => esc_html__("The Power of Humor in an Impromptu Speech",'rsvpmaker-for-toastmasters'),



	"Deliver Your Message With Humor" => esc_html__("Deliver Your Message With Humor",'rsvpmaker-for-toastmasters'),



	"Present a Proposal" => esc_html__("Present a Proposal",'rsvpmaker-for-toastmasters'),



	"Managing Time" => esc_html__("Managing Time",'rsvpmaker-for-toastmasters'),



	"Planning and Implementing" => esc_html__("Planning and Implementing",'rsvpmaker-for-toastmasters'),



	"Leading Your Team" => esc_html__("Leading Your Team",'rsvpmaker-for-toastmasters'),



	"Manage Successful Events" => esc_html__("Manage Successful Events",'rsvpmaker-for-toastmasters'),



	"Understanding Emotional Intelligence" => esc_html__("Understanding Emotional Intelligence",'rsvpmaker-for-toastmasters'),



	"Motivate Others" => esc_html__("Motivate Others",'rsvpmaker-for-toastmasters'),



	"Team Building" => esc_html__("Team Building",'rsvpmaker-for-toastmasters'),



	"Understanding Conflict Resolution" => esc_html__("Understanding Conflict Resolution",'rsvpmaker-for-toastmasters'),



	"Leading in Difficult Situations" => esc_html__("Leading in Difficult Situations",'rsvpmaker-for-toastmasters'),



	"Persuasive Speaking" => esc_html__("Persuasive Speaking",'rsvpmaker-for-toastmasters'),



	"Cross-Cultural Understanding" => esc_html__("Cross-Cultural Understanding",'rsvpmaker-for-toastmasters'),



	"Successful Collaboration" => esc_html__("Successful Collaboration",'rsvpmaker-for-toastmasters'),



	"Develop a Communication Plan" => esc_html__("Develop a Communication Plan",'rsvpmaker-for-toastmasters'),



	"Communicate Change" => esc_html__("Communicate Change",'rsvpmaker-for-toastmasters'),



	"Develop Your Vision - First Speech" => esc_html__("Develop Your Vision - First Speech",'rsvpmaker-for-toastmasters'),



	"Develop Your Vision - Second Speech" => esc_html__("Develop Your Vision - Second Speech",'rsvpmaker-for-toastmasters'),



	);



	$combined = array_merge($translations,$terms);



	$missed = [];



	$translated = [];



	$localsize = sizeof($localtranslations);



	if($localsize) {



		foreach($localtranslations as $key => $value) {



			if((empty($combined[$key]) || $combined[$key] == $key)) {



				$combined[$key] = $localtranslations[$key];



			}



		}



	}



	foreach($combined as $key => $value) {



		if($value == $key) {



			$missed[] = $key;



		}



		else



			$translated[$key] = $value;



	}



	$t = array('translations'=>$translated,'missed'=>$missed);



	if(isset($_GET['wp'])) {



		$wptrans = [];



		foreach($missed as $miss) {



			$try = esc_html__($miss,'wordpress');



			if($try != $miss) {



				$wptrans[$miss] = $try;



			}



		}



		$t['wp'] = $wptrans;



	}

	set_transient('wp4t_translations', $t, DAY_IN_SECONDS);

	return $t;

}



function wpt_all_assignments($post_id) {

	global $wpdb;

	$assignments = array();

	$sql = $wpdb->prepare("SELECT * FROM $wpdb->postmeta WHERE post_id = %d AND (meta_key LIKE %s OR meta_key LIKE %s)", intval($post_id), '%_role_%', 'agenda_note_%');

	$results = $wpdb->get_results($sql);

	foreach($results as $row) {
		if(!empty($row->meta_value)) {
			$assignments[$row->meta_key] = $row->meta_value;
		}
	}

	return $assignments;



}







function wpt_exclude_agenda_functions() {
	if(!defined('EXCLUDE_AGENDA'))
		return false;
	return in_array(get_current_blog_id(),EXCLUDE_AGENDA);
}





function wp4t_agendanoterich2($atts, $content) {



if(wp_is_json_request())

	return;



$output = false;

global $emailcontext;



$showonagenda = (empty($atts['visibility']) || $atts['visibility'] == 'both');

$showonsignup = ($atts['visibility'] == 'signup' || $atts['visibility'] == 'both');

if($emailcontext && $showonagenda)

	$output = true;

if(isset($_GET['print_agenda']) || isset($_GET['show_agenda']) || isset($_GET['email_agenda']))

	$output = true;

if(!$output && $showonsignup)

	$output = true;

if($output)

	return function_exists( 'wp4t_decode_editable_note_content' ) ? wp4t_decode_editable_note_content( $content ) : $content;

return;



}







add_action( 'admin_init', 'toastmasters_fix_agenda_attribute_type' );



function toastmasters_fix_agenda_attribute_type() {



	global $wpdb;

	$version = get_option( 'toastmasters_agenda_attribute_version', 0 );

	if ( $version >= 1 ) {

		// Already done, nothing to do.

		return;

	}

	// Fetch all relevant posts.

	$sql = "SELECT ID, post_content FROM $wpdb->posts WHERE post_content LIKE '%\"count\":\"%' OR post_content LIKE '%\"time_allowed\":\"%' OR post_content LIKE '%\"padding_time\":\"%'";

	$posts = $wpdb->get_results(



		$sql,



		ARRAY_A



	);



	if ( empty( $posts ) ) {



		// Nothing to do â€” still mark as complete so we don't check again.

		// error_log( 'toastmasters_fix_agenda_attribute_type: no posts found needing update.' );

		update_option( 'toastmasters_agenda_attribute_version', 1 );



		return;



	}



	$updated_count = 0;



	foreach ( $posts as $index => $post ) {



		$original_content = $post['post_content'];



		// Replace  "count":"<digits>"  with  "count":<digits>



		// Handles any non-negative integer value.



		$new_content = preg_replace(



			'/"(count|time_allowed|padding_time)"\s*:\s*"(\d+)"/',



			'"$1":$2',



			$original_content



		);

		$new_content = preg_replace(

			'/"(time_allowed|padding_time)"\s*:\s*""/',

			'"$1":0',

			$new_content

		);



		// Only write back if something actually changed.



		if ( $new_content !== $original_content ) {



			$wpdb->update(



				$wpdb->posts,



				[ 'post_content' => $new_content ],



				[ 'ID'           => (int) $post['ID'] ],



				[ '%s' ],



				[ '%d' ]



			);



			// Bust the post cache so stale content isn't served.



			clean_post_cache( (int) $post['ID'] );



			$updated_count++;



		}



	}



	// Log result to the error log for easy verification.



	// error_log(
// 
// 
// 
		// sprintf(
// 
// 
// 
			// 'toastmasters_fix_agenda_attribute_type: migration complete. %d of %d posts updated.',
// 
// 
// 
			// $updated_count,
// 
// 
// 
			// count( $posts )
// 
// 
// 
		// )
// 
// 
// 
	// );



	// Mark as done so this never runs again.



	update_option( 'toastmasters_agenda_attribute_version', 1 );



}



function wp4t_tm_member_profile_display($attributes) {

	global $current_user, $profiles_shown;

	extract($attributes); //identifier,showPicture,pictureSize,pictureShape,nameFontSize,titleFontSize,showEmail,showEmailAlias,showBio,joinedClub,joinedTm,showLinks,showEdAwards,centerHeading

	if(empty($profiles_shown))
		$profiles_shown = [];
	$profiles_shown[] = $identifier;

	$response = wp4t_tm_member_profile_retrieve($identifier, $attributes);

	if($pictureShape === 'rounded')

		$rounding = '10px';

	elseif($pictureShape === 'circle')

		$rounding = '50%';

	else

		$rounding = '0';

	$profileMap = $response['map'];

	$excludeFromContacts = ['ID', 'toastmasters_id', 'education_awards', 'public_profile', 'alias'];

	foreach($response['list'] as $profile) {
		$id = $profile['ID'];
		global $profiles_shown;
		if(empty($profiles_shown))
			$profiles_shown = [];
		if(in_array($id, $profiles_shown)) {
			continue;
		}
		$profiles_shown[] = $id;

		echo '<div class="tm-profile" style="text-align:'.($centerHeading ? 'center' : 'left').'">';

		if($showPicture) {

			echo '<div><img src="'. esc_url( $profile['avatar'] ) .'" style="width:'.intval($pictureSize).'px;height:auto;border-radius:'. esc_attr( $rounding ) .';margin:10px;"></div>';

		}

		echo '<h2 style="font-size:'.esc_attr($nameFontSize).'">'. esc_html( $profile['display_name'] ) . ( $showEdAwards && !empty($profile['education_awards']) ? ', ' . esc_html( $profile['education_awards'] ) : '' ) . '</h2>';

		if(!empty($profile['title']))

			echo '<h3 style="font-size:'.esc_attr($titleFontSize).'">'. esc_html( $profile['title'] ) . '</h3>';

		if(!empty($profile['alias']) && $showEmailAlias)
			{
				printf('<p><a href="mailto:%s">%s</a></p>', esc_attr($profile['alias']), esc_html($profile['alias']));
			}
		echo '</div>';

		if($showBio &&!empty($profile['description']))

			echo wp_kses(wpautop($profile['description']), dcarr_kses_form());;

		foreach($profileMap as $key => $label) {

			if(in_array($key,$excludeFromContacts))

				continue;

			if(empty($profile[$key]))
				continue;
			if(!empty($profile[$key]) && strpos($profile[$key],'@') !== false)

				{

				if($showEmail)

				printf('<div class="contactdetails"><label>%s:</label> <a href="mailto:%s">%s</a></div>', esc_html($label), esc_attr($profile[$key]), esc_html($profile[$key]));

				}  

			elseif(!empty($profile[$key]) && strpos($profile[$key],'http') !== false)

				{

				if($showLinks)

				printf('<div class="contactdetails"><label>%s:</label> <a href="%s">%s</a></div>', esc_html($label), esc_url($profile[$key]), esc_html($profile[$key]));

				}

			else

				printf('<div class="contactdetails"><label>%s:</label> %s</div>', esc_html($label), esc_html($profile[$key]));

		}

	if(current_user_can('manage_options') && !empty($profile['title']))

		{

		printf('<div class="contactdetails">For the Administrator: <a href="%s">%s</a></div>',esc_url(admin_url('options-general.php?page=wp4toastmasters_settings')), esc_html(__('Edit Officers List','rsvpmaker-for-toastmasters')));

		}

	if($profile['ID'] == $current_user->ID )

		{

		printf('<div class="contactdetails">Your Data: <a href="%s">%s</a> | <a href="%s">%s</a></div>', esc_url( admin_url('profile.php') ), esc_html(__('Edit Profile','rsvpmaker-for-toastmasters')), esc_url( admin_url('profile.php#simple-local-avatar-section') ), esc_html(__('Edit Profile Picture','rsvpmaker-for-toastmasters')));

		}

	elseif(current_user_can('edit_user', $profile['ID']) && !user_can($profile['ID'],'manage_options') )
		{
		printf('<div class="contactdetails">Based on Your Editing Rights: <a href="%s">%s</a> | <a href="%s">%s</a></div>', esc_url( admin_url('user-edit.php?user_id=' . $profile['ID']) ), esc_html(__('Edit Profile','rsvpmaker-for-toastmasters')), esc_url( admin_url('user-edit.php?user_id=' . $profile['ID'] . '#simple-local-avatar-section') ), esc_html(__('Edit Profile Picture','rsvpmaker-for-toastmasters')));
		}
	}

	isset($_GET['debug']) && printf('<pre>%s</pre>', esc_html( print_r($profiles_shown, true) ) );
}

function wp4t_tm_member_profile_retrieve($identifier, $attributes) {
	$dp = wpt_domain_prefix(get_current_blog_id());
	$response['profile'] = null;

	$response['map'] = wpt_get_contact_methods(true);

	$response['options'] = [array('value' => 'any','label' => esc_html__('Choose an option','rsvpmaker-for-toastmasters'))];

	$officers = wpt_get_club_officers();

	$officers_by_id = [];

	$response['list'] = [];

	foreach($officers as $key => $data) {

		$officers_by_id[$data['id']] = $data['title'];
		$officer_ids[] = $data['id'];
		$titles[$data['id']][] = $data['title'];
		$slugs[$data['id']][] = $key;
		$response['officer_ids'][] = $data['id'];
		$response['titles'][$data['id']][] = $data['title'];
		$response['slugs'][$data['id']][] = $key;

	}

	$members = wp4t_get_club_members();

	foreach($officers as $key => $data) {

		$response['options'][] = array('value' => $key,'label' => $data['title']);

	}

	$response['options'][] = array('value' => 'list','label' => esc_html__('Member list (public profiles)','rsvpmaker-for-toastmasters'));

	$response['options'][] = array('value' => 'officerslist','label' => esc_html__('Officers List','rsvpmaker-for-toastmasters'));

	$response['options'][] = array('value' => 'nonofficers','label' => esc_html__('Non-officers list','rsvpmaker-for-toastmasters'));

	foreach($members as $key => $data) {

		$response['options'][] = array('value' => $data->ID,'label' => $data->display_name);

	}

	if(is_numeric($identifier)) {

		$identifier = intval($identifier);

		$response['list'][] = wpt_public_profile($identifier,$response['map'],$attributes);

	}

	elseif('list' == $identifier) {

		foreach($members as $key => $data) {

			$profile = wpt_public_profile($data->ID,$response['map'],$attributes);

			if($profile) {

				$profile['title'] = $officers_by_id[$data->ID] ?? '';

				$response['list'][] = $profile;

			}

		}

	}

	elseif('nonofficers' == $identifier) {

		$response['list'] = [];

		$exclude = [];

			foreach($officers as $key => $data) {

				$exclude[] = $data['id'];

			}

		foreach($members as $key => $data) {

			if(in_array($data->ID,$exclude))

				continue;

			$profile = wpt_public_profile($data->ID,$response['map'],$attributes);

			if($profile) {

				$response['list'][] = $profile;

			}

		}

	}

	elseif('officerslist' == $identifier) {

		$response['list'] = [];

		$include = [];

		foreach($officer_ids as $index => $id) {

			if(0 == $id) {

				$profile['display_name'] = 'Open';

				$profile['title'] = implode(', ',$titles[0]);

			}

			else {

				$data = get_userdata($id);

				$profile = wpt_public_profile($data->ID ?? 0,$response['map'],$attributes, true);

				if($profile) {

					$profile['title'] = implode(', ',$titles[$id]);
					$profile['alias'] = $dp['prefix'] . $slugs[$id][0].'@'.$dp['domain'];

				}

			}

			$response['list'][] = $profile;

		}

	}

	elseif('any' != $identifier) {

		$identifier = sanitize_text_field($identifier);

		if(!empty($officers[$identifier]) ) {
			$profile = wpt_public_profile($officers[$identifier]['id'],$response['map'],$attributes, true);
			$profile['title'] = !empty($titles[$officers[$identifier]['id']]) ? implode(', ',$titles[$officers[$identifier]['id']]) : '';
			if(!empty($profile['title']) && !empty($slugs[$officers[$identifier]['id']]))
			{
			$profile['alias'] = $dp['prefix'] . $slugs[$officers[$identifier]['id']][0].'@'.$dp['domain'];
			}
			$response['list'][] = $profile;
		}
	}

	return $response;

}

function wpt_public_profile($id,$contactmethods,$attributes, $is_officer = false) {
	if(!$is_officer)
		$is_officer = wpt_is_officer($id);

	$profile = [];

	$data = get_userdata($id);

	$public_profile = !empty($data->public_profile) || get_user_meta($id,'public_profile',true) || $is_officer;

	$public_email = !empty($data->public_email) || get_user_meta($id,'public_email',true);
	$public_phone = !empty($data->public_phone) || get_user_meta($id,'public_phone',true);

	if(!wp4t_is_club_member() && !$public_profile && !$is_officer) {

		// error_log('wpt_public_profile: user ' . $id . ' does not have a public profile and is not an officer, returning null '.var_export($data->public_profile,true) . ' '.var_export(get_user_meta($id,'public_profile',true), true).' '.var_export($data,true));

		// error_log('wp4t_is_club_member '.var_export(wp4t_is_club_member(), true));

		return null;

	}

	if(!empty($data->tm_directory_blocked) || get_user_meta($id,'tm_directory_blocked',true))

		return null;

	else {

		$contactmethods = array_keys($contactmethods);

		$contactmethods[] = 'ID';
		$contactmethods[] = 'user_login';
		$contactmethods[] = 'display_name';
		$contactmethods[] = 'description';
		$contactmethods[] = 'original_join_date';
		$contactmethods[] = 'alias';

	}

	foreach($contactmethods as $method) {

		$item = $data->$method ?? get_user_meta($id,$method,true);

		if(strpos($method,'phone') !== false && !$public_phone)
			continue;
		if('x_url' == $method && !empty($item) && strpos($item,'https://x.com/') === false)
			$item = 'https://x.com/'.$item;//handle only
		if(!empty($item) && strpos($method,'url') !== false && !strpos($item,'//'))
			$item = 'https://'.$item;//missing http prefix

		if(strpos($item,'@') !== false && !$public_email)

			continue;

		$profile[$method] = $item;

	}

	$avatar_subject = ! empty( $data->user_email ) ? $data->user_email : $id;
	$profile['avatar'] = wp4t_safe_get_avatar_url($avatar_subject,[

		'size' => isset($attributes['pictureSize']) ? intval($attributes['pictureSize']) : 200

	]);

	$profile['joined_club'] = get_user_meta( $id, 'joined' . get_current_blog_id(), true );

	return $profile;

}

add_filter( 'pre_user_description', 'wpt_sanitize_user_html' );
function wpt_sanitize_user_html( $description ) {
	$allowed = array(
		'p'      => array(),
		'ul'      => array(),
		'li'      => array(),
		'ol'      => array(),
		'br'     => array(),
		'strong' => array(),
		'b'      => array(),
		'em'     => array(),
		'i'      => array(),
		'a'      => array(
			'href'   => true,
			'target' => true,
			'rel'    => true,
		),
	);

	return wp_kses( $description, $allowed );
}

add_action( 'admin_init', 'wpt_cleanup_old_role_meta_keys' );
/**
 * Cleanup old role metadata format from _role_*_changed to _changed_role_*
 * Runs once per site on admin_init. For multisite, runs independently on each site.
 */
function wpt_cleanup_old_role_meta_keys() {
	global $wpdb;

	// Use a blog-specific transient to track if cleanup has run for this site
	$cleanup_flag = 'wpt_role_meta_cleanup_' . get_current_blog_id();
	
	if ( get_transient( $cleanup_flag ) ) {
		return; // Cleanup already ran on this site
	}

	// Find all old-format meta keys: _role_*_changed
	$old_format_pattern = $wpdb->esc_like( '_role_' ) . '%' . $wpdb->esc_like( '_changed' );
	
	$sql = $wpdb->prepare(
		"SELECT meta_id, post_id, meta_key, meta_value FROM $wpdb->postmeta WHERE meta_key LIKE %s",
		$old_format_pattern
	);
	
	$old_meta = $wpdb->get_results( $sql );
	
	if ( empty( $old_meta ) ) {
		// No old entries found, mark as done
		set_transient( $cleanup_flag, 1, 0 );
		return;
	}

	$updated = 0;
	$deleted = 0;

	foreach ( $old_meta as $meta ) {
		// Extract role name from old format: _role_RoleName_changed -> RoleName
		// Example: _role_Evaluator_changed -> Evaluator
		$old_key = $meta->meta_key;
		$role_part = str_replace( '_role_', '', $old_key );
		$role_part = str_replace( '_changed', '', $role_part );

		// New format: _changed_role_RoleName
		$new_key = '_changed_role_' . $role_part;

		// Only migrate if meta_value is not empty and looks like it was logged data
		// (array or non-empty serialized data, not just user IDs)
		if ( ! empty( $meta->meta_value ) ) {
			$unserialized = maybe_unserialize( $meta->meta_value );
			
			// If it's an array with the expected structure, migrate it
			if ( is_array( $unserialized ) && ( isset( $unserialized['time'] ) || isset( $unserialized['by'] ) ) ) {
				// Update to new format
				$wpdb->update(
					$wpdb->postmeta,
					array( 'meta_key' => $new_key ),
					array( 'meta_id' => $meta->meta_id ),
					array( '%s' ),
					array( '%d' )
				);
				$updated++;
				continue;
			}
		}

		// If value is empty or doesn't match expected format, delete it
		$wpdb->delete(
			$wpdb->postmeta,
			array( 'meta_id' => $meta->meta_id ),
			array( '%d' )
		);
		$deleted++;
	}

	// Mark this site as cleaned up with a transient that lasts indefinitely
	set_transient( $cleanup_flag, 1, 0 );

	// Log the cleanup for debugging if needed
	if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
		error_log( sprintf(
			'wpt_cleanup_old_role_meta_keys: Site %d - Updated: %d, Deleted: %d',
			get_current_blog_id(),
			$updated,
			$deleted
		) );
	}
}

