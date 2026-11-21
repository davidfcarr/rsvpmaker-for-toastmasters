<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
Email routines
*/
add_action( 'wp4toast_reminders_cron', 'wp4toast_reminders_cron', 10, 1 );
function wp4toast_reminders_cron( $meeting_hours ) {
	wp_suspend_cache_addition(true);
	// error_log('wp4toast_reminders_cron: ' . $meeting_hours);
	wp4t_email_with_without_role( $meeting_hours );
	wp_suspend_cache_addition(false);
	rsvp_memory_peak_limit(0.9,'wp4toast_reminders_cron');
	return;
}
add_action( 'wp4toast_tod_reminder_cron', 'wp4toast_tod_reminder_cron', 10, 1 );
function wp4toast_tod_reminder_cron( $meeting_hours ) {
	wp_suspend_cache_addition(true);
	wpt_email_tod( $meeting_hours );
	wp_suspend_cache_addition(false);
	return;
}
function wp4t_role($role) {
	global $toast_roles;
	if(empty($toast_roles))
		wp4t_role_array();
	return (isset($toast_roles[$role])) ? $toast_roles[$role] : $role;
}
function wpt_notification_from($post_id) {
/* have replies go to tod or vpe */
	$mail['fromname'] = get_bloginfo( 'name' );	
	$toastmaster = (int) get_post_meta( $post_id, '_Toastmaster_of_the_Day_1', true );
	$mail['tmid'] = $toastmaster;
	if ( $toastmaster )
		$tmdata       = get_userdata( $toastmaster );
	if(!empty($tmdata))
		$mail['from'] = $tmdata->user_email;
	else {
		$blog_id = get_current_blog_id();
		$officer_ids    = (is_multisite()) ? get_blog_option( $blog_id, 'wp4toastmasters_officer_ids' ) : get_option( 'wp4toastmasters_officer_ids' );
        $officer_titles = (is_multisite()) ? get_blog_option( $blog_id, 'wp4toastmasters_officer_titles' ) : get_option( 'wp4toastmasters_officer_titles' );
        if(is_array($officer_ids))
        {
            foreach($officer_titles as $index => $title) {
                    if(strpos($title,'Education') && !empty($officer_ids[$index]))
                        $vpe = get_userdata($officer_ids[$index]);
			}
		}
		if(!empty($vpe))
			$mail['from'] = $vpe->user_email;
		else
			$mail['from']     = get_option( 'admin_email' );
	}
	return $mail;
}
function wpt_email_tod($meeting_hours = 0) {
	global $wpdb, $rsvp_options;
	$future = future_toastmaster_meetings( 1 );
	if ( empty( $future ) ) {
		return;
	}
	$next = $future[0];
	$hours_away = floor( ( $next->ts_start - time() ) / 3600 );
	$tod = get_post_meta( $next->ID, '_role_Toastmaster_of_the_Day_1', true );
	$vpe_email = toastmasters_officer_email_by_title('vpe');

	if(is_numeric($tod)) {
		$tmdata = get_userdata( $tod );
		$todemail = $tmdata->user_email;
	}
	if(isset($todemail))
	{
		$mail['to']       = $todemail;
		/*
		if($vpe_email) {
			$mail['cc']       = $vpe_email;
		}*/
	}
	/*
	elseif($vpe_email) {
		$mail['to']       = $vpe_email;
	}
	*/
	$nospeakers = true;
	$results = $wpdb->get_results($wpdb->prepare("SELECT * FROM $wpdb->postmeta WHERE post_id = %d and meta_key LIKE %s", $next->ID, '_role_Speaker_%'));
	foreach ( $results as $row ) {
		if(!empty($row->meta_key))
			$nospeakers = false;
	}
	if($nospeakers)
	{
		return;
	}
	$message = '<p>'.__( 'Here is the speaker lineup with the path, project, title, and introduction information they provided through the online form.', 'rsvpmaker-for-toastmasters' ).'<p>';
	foreach ( $results as $row ) {
		$message .= '<div style="margin-bottom: 20px; padding: 10px; border: thin dotted #000;">' . wpautop( wp4t_speech_intro_data( $row->meta_value, $next->ID, $row->meta_key ) ) . '</div>'."\n";
	}
	$message .= '<p>'.sprintf(__( 'If the speakers post updates, you will be able to see them here: <a href="%s">%s</a>.', 'rsvpmaker-for-toastmasters' ), get_permalink( $next->ID ) .'?show_agenda=1', get_permalink( $next->ID ) .'?intros=1').'</p>';
	$message .= '<p>'.sprintf(__( 'You can view the full agenda here: <a href="%s">%s</a>.', 'rsvpmaker-for-toastmasters' ), get_permalink( $next->ID ) .'?show_agenda=1', get_permalink( $next->ID ) .'?show_agenda=1').'</p>';
	$message .= "<p>This meeting is $hours_away hours away</p>";
	if(!empty($mail)) {
			$subject = sprintf( esc_html__( 'Speakers and Introductions for %s %s', 'rsvpmaker-for-toastmasters' ), $next->post_title, rsvpmaker_date($rsvp_options['short_date'],$next->ts_start ));
			$mail['from']     = get_option( 'admin_email' );
			$mail['fromname'] = get_bloginfo( 'name' );
			$mail['subject']  = $subject;
			$mail['html']     = "<html>\n<body>\n" . wpautop( $message ) . "\n</body></html>";
			if(isset($_GET['test_email']))
				wp4t_awemailer( $mail );
			printf('<p>tod %s vpe %s</p>', esc_html($todemail), esc_html($vpe_email));
	}
}
/*
add_shortcode('wp4t_email_with_without_role_short','wp4t_email_with_without_role_short');

function wp4t_email_with_without_role_short( $atts ) {
	$atts = shortcode_atts( array(
		'meeting_hours' => '',
	), $atts, 'wp4t_email_with_without_role_short' );
	return wp4t_email_with_without_role( $atts['meeting_hours'], true );
}
*/

function wp4t_email_with_without_role( $meeting_hours, $test = false ) {
	global $wpdb, $email_context, $post, $rsvp_options, $toast_roles;
	$output = '';
	$waspost       = $post;
	$role_pages = get_option('wp4t_role_pages',[]);
	if ( ! is_array( $role_pages ) ) {
		$role_pages = array();
	}

	$email_context = true;
	if ( empty( $meeting_hours ) ) {
		$meetings      = future_toastmaster_meetings( 1 );
		$next          = $meetings[0];
		$date          = $next->date;
		$meeting_hours = $next->ID . ':0';
		if ( $test ) {
			$meeting_hours .= time();
		}
	} elseif ( ! strpos( $meeting_hours, ':' ) ) {
		// error_log( 'Invalid meeting_hours format: ' . $meeting_hours );
		return;
	} else {
		$p    = explode( ':', $meeting_hours );
		$next = get_post( $p[0] );
	}
	if ( empty( $next ) ) {
		// error_log( 'No upcoming meeting found for meeting_hours: ' . $meeting_hours );
		return;
	}
	$t      = (!empty($next->ts_start)) ? (int) $next->ts_start : get_rsvpmaker_timestamp( $next->ID );
	$date   = rsvpmaker_date( $rsvp_options['short_date'], $t );
	$post   = $next;
	$dupkey = '';
	$mail['from'] = wpt_format_email_forwarder('info');
	$mail['fromname'] = get_bloginfo( 'name' );
	if(!$test)
	{
		$dupkey = 'rsvpemail_reminder_' . $meeting_hours;
		if ( get_post_meta( $post->ID, $dupkey, true ) ) {
			return; // don't do more than once
		}
	}
	$members   = wp4t_get_club_members();
	if(get_post_meta($next->ID,'_nomeeting',true)) {
		if(!get_post_meta($next->ID,'_nomeeting_notice_sent',true)) {
			// error_log( 'Sending no-meeting notice for meeting_hours: ' . $meeting_hours );
			$mail['subject'] = $next->post_title . ' - ' . $date;
			$mail['html'] = do_blocks($next->post_content);
			foreach($members as $member) {
				if(empty($member->user_email))
					continue;
				$mail['to'] = $member->user_email;
				rsvpmailer( $mail );
			}
			update_post_meta($next->ID,'_nomeeting_notice_sent',true);
		}
		return;
	}
	$toast_roles['Toastmaster_of_the_Day'] = 'Toastmaster of the Day';
	$templates = get_rsvpmaker_notification_templates();
	$permalink = get_permalink( $next->ID );
	$content   = do_shortcode( $templates['wp4t_norole']['body'] );
	$absences  = wp4t_get_absences_array( $next->ID );
	$ical_sent = get_post_meta( $next->ID, '_ical_sent', true );
	if(empty($ical_sent))
		update_post_meta( $next->ID, '_ical_sent', true );
	$ical_message = sprintf( esc_html__( "<p>Here is the agenda for the meeting on %s</p>.\n\n<p>%s <a href=\"%s\">%s</a></p>\n\n<p>View agenda: <a href=\"%s\">%s</a></p>\n\n", 'rsvpmaker-for-toastmasters' ), $date, esc_html__( 'Sign up', 'rsvpmaker-for-toastmasters' ), $permalink, $permalink, $permalink.'?show_agenda=1', $permalink.'?show_agenda=1' );
	$ical_message .= get_option('wpt_ical_message');

	$log = array(
		'meeting_hours' => $meeting_hours,
		'post_id' => (int) $next->ID,
		'test_mode' => (bool) $test,
		'started' => rsvpmaker_date( 'r' ),
		'members_total' => is_array( $members ) ? count( $members ) : 0,
		'with_roles' => 0,
		'without_roles' => 0,
		'absent' => 0,
		'reminder_recipients' => 0,
		'send_ok' => 0,
		'send_fail' => 0,
		'send_fail_detail' => array(),
		'role_link_found' => 0,
		'role_link_missing' => 0,
		'norole_recipient_count' => 0,
		'norole_send' => '',
	);
	$summary = 	empty(get_option('wpt_notification_summary_off'));
	$reminders = array();
	$absent    = array();
	$wp4t_norole    = array();
	foreach ( $members as $member ) {
		$member_id = isset( $member->ID ) ? (int) $member->ID : 0;
		if ( ! $member_id || empty( $member->user_email ) ) {
			continue;
		}
		$sql                             = $wpdb->prepare("SELECT * FROM `$wpdb->postmeta` where post_id=%d AND meta_value=%d AND meta_key LIKE %s", $next->ID, $member_id, '_role%');
		$role_results                    = $wpdb->get_results( $sql );
		$roles                           = array();
		$reminder_details[ $member_id ] = '';
	        $reminder_body[ $member_id ] = '';
	        $reminder_subject[ $member_id ] = '';
		if ( in_array( $member_id, $absences ) ) {
			$log['absent']++;
			$absent[] = $member->user_email;
		} elseif ( $role_results ) {
			$log['with_roles']++;
			foreach ( $role_results as $index => $role_row ) {
				$role    = trim( preg_replace( '/[^A-Za-z]/', ' ', $role_row->meta_key ) );
				$role = str_replace('role ','',$role);
				$role_page_id = isset( $role_pages[ $role ] ) ? (int) $role_pages[ $role ] : 0;
				if ( ! $role_page_id ) {
					foreach ( $role_pages as $role_key => $page_id ) {
						if ( sanitize_title( $role_key ) === sanitize_title( $role ) ) {
							$role_page_id = (int) $page_id;
							break;
						}
					}
				}
				$description_page = $role_page_id ? sprintf( ' <a href="%s">%s</a>', esc_url( get_permalink( $role_page_id ) ), esc_html__( 'Role Description', 'rsvpmaker-for-toastmasters' ) ) : '';
				if ( $description_page ) {
					$log['role_link_found']++;
				} else {
					$log['role_link_missing']++;
				}
				$rt = wp4t_role($role);
				if(sizeof($role_results) > 1)
					$reminder_body[$member_id] .= '<h1>'.$rt.'</h1>';
				$roles[] = $rt;
				if ( $role == 'Speaker' ) {
					$manual                           = get_post_meta( $next->ID, '_manual' . $role_row->meta_key, true );
					$title                            = get_post_meta( $next->ID, '_title' . $role_row->meta_key, true );
					$project_key                      = get_post_meta( $next->ID, '_project' . $role_row->meta_key, true );
					$project                          = ( $project_key ) ? wp4t_get_project_text( $project_key ) : 'Please specify project';
					$intro                            = get_post_meta( $next->ID, '_intro' . $role_row->meta_key, true );
					$wp4t_speaker_details = sprintf( '<p>Manual: %s<br />Project: %s<br />Title: %s<br />Intro: %s</p>', $manual, $project, $title, $intro );
	                    $reminder_body[$member_id] .= str_replace('[wpt_speech_details]',$wp4t_speaker_details,str_replace('[wptrole]',$rt.$description_page,wpautop($templates['Speaker']['body'])));
	                    $reminder_subject[ $member_id ] .= str_replace('[wptrole]',$rt,$templates['Speaker']['subject']);
				}
                elseif(isset($templates[$role]['body'])) {
	                    $reminder_body[$member_id] .= str_replace('[wptrole]',$rt.$description_page,wpautop($templates[$role]['body']));
	                    $reminder_subject[ $member_id ] .= str_replace('[wptrole]',$rt,$templates[$role]['subject']);
                }
                else {
	                    $reminder_body[$member_id] .= str_replace('[wptrole]',$rt.$description_page,wpautop($templates['role_reminder']['body']));
	                    $reminder_subject[ $member_id ] .= str_replace('[wptrole]',$rt,$templates['role_reminder']['subject']);
                }
			}
			$reminders[ $member_id ]      = $member->user_email;
            if(sizeof($roles) > 1) {
				// member has multiple roles
                $multirole = implode(', ',$roles);
	                $reminder_subject[ $member_id ] = str_replace('[wptrole]',$multirole,$templates['role_reminder']['subject']);
            } 
	            if($summary && strpos($reminder_body[$member_id],'[wpt_open_roles]') === false && strpos($reminder_body[$member_id],'[wp4t_assigned_open] ') === false)
	                $reminder_body[$member_id] .= $content;
		} else {
			$log['without_roles']++;
			$wp4t_norole[] = $member->user_email;
		}
	}
	if(isset($_GET['debug']))
	$output = '<pre>'.var_export($toast_roles,true).'</pre>';
	foreach ( $reminders as $index => $email ) {
		//if('david@carrcommunications.com' != $email)
			//continue;
		$log['reminder_recipients']++;
		$mail['to']      = ( $test ) ? $mail['from'] : $email;
		$testtext        = ( $test ) ? "<p>$email</p>" : '';
		if(empty($ical_sent))
			$mail["ical"] = rsvpmaker_to_ical_email ($next->ID, $mail["from"], $mail['to'], $ical_message);
		// error_log('ical agenda reminder: ' . $mail['ical']);
        $mail['html'] = str_replace('[wpt_open_roles]',$content,$reminder_body[$index]);
        $mail['html'] = str_replace('[rsvpdate]',$date,$mail['html']);
        $mail['html'] = str_replace('[rsvptitle]',$next->post_title,$mail['html']);
		$mail['html']    = wpt_email_agenda_wrapper(do_shortcode($mail['html']));
		$mail['subject'] = $reminder_subject[$index];
        $mail['subject'] = str_replace('[rsvpdate]',$date,$mail['subject']);
        $mail['subject'] = str_replace('[rsvptitle]',$next->post_title,$mail['subject']);
        $mail['subject'] = do_shortcode($mail['subject']);
		if(!empty($reminder_roles[ $index ]) && is_array($reminder_roles[ $index ]))
			$role = array_shift($reminder_roles[ $index ]);
		if($test) {
			$output .= sprintf('<h3>Subject: %s</h3><p><strong>To:</strong> %s</p>%s',$mail['subject'],$mail['to'],$mail['html']);
			$log['send_ok']++;
		}
		else {
			$result = rsvpmailer($mail);
			if ( is_wp_error( $result ) ) {
				$log['send_fail']++;
				$log['send_fail_detail'][] = array(
					'email' => $mail['to'],
					'error' => $result->get_error_message(),
				);
			} elseif ( false === $result ) {
				$log['send_fail']++;
				$log['send_fail_detail'][] = array(
					'email' => $mail['to'],
					'error' => 'rsvpmailer returned false',
				);
			} else {
				$log['send_ok']++;
			}
			update_post_meta( $post->ID, 'reminder', $mail );	
		}
	}
	//return;
	$log['norole_recipient_count'] = count( $wp4t_norole );
	if(!empty($wp4t_norole)) {
		$mail['html'] = wpt_email_agenda_wrapper("<p>".__("You're not yet signed up for a role",'rsvpmaker-for-toastmasters')."</p>\n" . $content);
		$mail['subject'] = 'Reminder: ' . $date . ' - ' . $next->post_title;
		if($test) {
			$output .= sprintf('<h2>Subject: %s</h3><p><strong>To:</strong> %s</p>%s',$mail['subject'],implode(', ',$wp4t_norole),$mail['html']);
			$log['norole_send'] = 'test_preview_only';
		}
		else {
			foreach($wp4t_norole as $index => $email) {
				$mail['to'] = $email;
				if(empty($ical_sent))
					$mail["ical"] = rsvpmaker_to_ical_email ($next->ID, $mail['from'], $email, $ical_message);
				$result = rsvpmailer( $mail );
			}
		}
	}
	elseif ( $test ) {
		$log['norole_send'] = 'test_preview_only_no_recipients';
	} else {
		$log['norole_send'] = 'no_recipients';
	}
	$log['finished'] = rsvpmaker_date( 'r' );
	if(!$test)
		update_post_meta( $post->ID, $dupkey, true );
	if(!$test)
		update_post_meta( $post->ID, '_reminder_email', 'Role reminders ' . implode( ',', $reminders ) . ' prompt: ' . implode( ',', $wp4t_norole ).rsvpmaker_date('r') );
	update_post_meta( $post->ID, '_reminder_email_log', $log );
	// error_log('wp4t_email_with_without_role: ' . print_r($log,true));
	$post = $waspost;
	return $output;
}

function wp4t_reminder_log_report( $post_id = 0 ) {
	$post_id = (int) $post_id;
	if ( ! $post_id ) {
		global $post;
		if ( ! empty( $post->ID ) ) {
			$post_id = (int) $post->ID;
		}
	}
	if ( ! $post_id ) {
		return '<p>No post ID specified.</p>';
	}
	$log = get_post_meta( $post_id, '_reminder_email_log', true );
	if ( empty( $log ) || ! is_array( $log ) ) {
		return '<p>No reminder log found.</p>';
	}

	$summary_rows = array(
		'Post ID' => $log['post_id'] ?? $post_id,
		'Meeting Hours' => $log['meeting_hours'] ?? '',
		'Test Mode' => ! empty( $log['test_mode'] ) ? 'yes' : 'no',
		'Started' => $log['started'] ?? '',
		'Finished' => $log['finished'] ?? '',
		'Members Total' => $log['members_total'] ?? 0,
		'With Roles' => $log['with_roles'] ?? 0,
		'Without Roles' => $log['without_roles'] ?? 0,
		'Absent' => $log['absent'] ?? 0,
		'Reminder Recipients' => $log['reminder_recipients'] ?? 0,
		'Send OK' => $log['send_ok'] ?? 0,
		'Send Fail' => $log['send_fail'] ?? 0,
		'Role Links Found' => $log['role_link_found'] ?? 0,
		'Role Links Missing' => $log['role_link_missing'] ?? 0,
		'No-Role Recipients' => $log['norole_recipient_count'] ?? 0,
		'No-Role Send' => $log['norole_send'] ?? '',
	);

	$out = '<h3>Reminder Email Log</h3><table class="widefat striped"><tbody>';
	foreach ( $summary_rows as $label => $value ) {
		$out .= sprintf(
			'<tr><th scope="row" style="width:240px;">%s</th><td>%s</td></tr>',
			esc_html( $label ),
			esc_html( (string) $value )
		);
	}
	$out .= '</tbody></table>';

	if ( ! empty( $log['send_fail_detail'] ) && is_array( $log['send_fail_detail'] ) ) {
		$out .= '<h4>Send Fail Detail</h4><table class="widefat striped"><thead><tr><th>Email</th><th>Error</th></tr></thead><tbody>';
		foreach ( $log['send_fail_detail'] as $item ) {
			$out .= sprintf(
				'<tr><td>%s</td><td>%s</td></tr>',
				esc_html( $item['email'] ?? '' ),
				esc_html( $item['error'] ?? '' )
			);
		}
		$out .= '</tbody></table>';
	}

	return $out;
}

function wp4t_reminder_log_admin_screen() {
	if ( ! current_user_can( 'edit_users' ) ) {
		wp_die( esc_html__( 'You do not have permission to view this page.', 'rsvpmaker-for-toastmasters' ) );
	}
	$show_count = ( isset( $_REQUEST['show'] ) && (int) $_REQUEST['show'] === 5 ) ? 5 : 1;
	$meetings = past_toastmaster_meetings( $show_count );
	echo '<div class="wrap">';
	echo '<h1>' . esc_html__( 'Reminder Email Log', 'rsvpmaker-for-toastmasters' ) . '</h1>';
	echo '<p>';
	printf(
		'<a class="button%s" href="%s">%s</a> <a class="button%s" href="%s">%s</a>',
		( 1 === $show_count ) ? ' button-primary' : '',
		esc_url( admin_url( 'admin.php?page=wp4t_reminder_email_log&show=1' ) ),
		esc_html__( 'Last Meeting', 'rsvpmaker-for-toastmasters' ),
		( 5 === $show_count ) ? ' button-primary' : '',
		esc_url( admin_url( 'admin.php?page=wp4t_reminder_email_log&show=5' ) ),
		esc_html__( 'Last 5 Meetings', 'rsvpmaker-for-toastmasters' )
	);
	echo '</p>';

	if ( empty( $meetings ) || ! is_array( $meetings ) ) {
		echo '<p>' . esc_html__( 'No past meeting events found.', 'rsvpmaker-for-toastmasters' ) . '</p>';
		echo '</div>';
		return;
	}

	foreach ( $meetings as $meeting ) {
		$meeting_id = ! empty( $meeting->ID ) ? (int) $meeting->ID : 0;
		if ( ! $meeting_id ) {
			continue;
		}
		echo '<hr />';
		echo '<h2>' . esc_html( get_the_title( $meeting_id ) ) . '</h2>';
		if ( ! empty( $meeting->date ) ) {
			echo '<p><strong>' . esc_html__( 'Date:', 'rsvpmaker-for-toastmasters' ) . '</strong> ' . esc_html( $meeting->date ) . '</p>';
		}
		echo wp_kses(wp4t_reminder_log_report( $meeting_id ) , dcarr_kses_form());
	}
	echo '</div>';
}

function wp4t_awemailer( $mail ) {
	global $rsvp_options;
	if ( strpos( $mail['to'], 'example.com' ) ) {
		return;
	}
	if ( get_option( 'wp4toastmasters_disable_email' ) ) {
			return false;
	}
	$result = rsvpmailer( $mail );
	return $result;
}
function rsvptoast_email( $postdata, $rsvp_html, $rsvp_text ) {
	if ( empty( $postdata['guests'] ) && empty( $postdata['ex'] ) ) {
		return;
	}
	global $wpdb;
	global $unsubscribed;
	global $current_user;
	$unsub = get_option( 'rsvpmail_unsubscribed' );
	if ( ! empty( $postdata['guests'] ) ) {
		// guests
		$sql    = $wpdb->prepare( 'SELECT email FROM `' . $wpdb->prefix . 'users_archive` WHERE `' . $wpdb->prefix . 'users_archive`.guest AND user_id=%d ORDER BY updated DESC', 0 );
		$guests = $wpdb->get_results( $sql );
		if ( ! empty( $guests ) ) {
			printf( '<p>Sending to %d guests</p>', (int) sizeof( $guests ) );
			foreach ( $guests as $guest ) {
				// printf('<div>Guest %s</div>',$guest->email);
				if ( is_array( $unsub ) && in_array( strtolower( $guest->email ), $unsub ) ) {
					$unsubscribed[] = $guest->email;
					continue;
				}
				$mail['to']       = $guest->email;
				$mail['from']     = ( isset( $_POST['user_email'] ) ) ? $current_user->user_email : sanitize_text_field($_POST['from_email']);
				$mail['fromname'] = sanitize_text_field(stripslashes( $_POST['from_name'] ));
				$mail['subject']  = sanitize_text_field(stripslashes( $_POST['subject'] ));
				$mail['html']     = rsvpmaker_personalize_email( $rsvp_html, $mail['to'], esc_html__( 'This message was sent to you as a guest of ', 'rsvpmaker' ) . ' ' . sanitize_text_field($_SERVER['SERVER_NAME']) );
				$mail['text']     = rsvpmaker_personalize_email( $rsvp_text, $mail['to'], esc_html__( 'This message was sent to you as a guest of', 'rsvpmaker' ) . ' ' . sanitize_text_field($_SERVER['SERVER_NAME']) );
				$result           = rsvpmailer( $mail );
			}
		} // end db lookup
	}
	if ( ! empty( $postdata['ex'] ) ) {
		// former members
		$exes = wpt_get_former_member_emails();
		if ( ! empty( $exes ) ) {
			printf( '<p>Sending to %d former members</p>', (int) sizeof( $exes ) );
			foreach ( $exes as $ex ) {
				if ( is_array( $unsub ) && in_array( strtolower( $ex->email ), $unsub ) ) {
					$unsubscribed[] = $ex->email;
					continue;
				}
				$mail['to']       = $ex->email;
				$mail['from']     = ( isset( $_POST['user_email'] ) ) ? $current_user->user_email : sanitize_text_field($_POST['from_email']);
				$mail['fromname'] = sanitize_text_field(stripslashes( $_POST['from_name'] ));
				$mail['subject']  = sanitize_text_field(stripslashes( $_POST['subject'] ));
				$mail['html']     = rsvpmaker_personalize_email( $rsvp_html, $mail['to'], esc_html__( 'This message was sent to you as a guest of ', 'rsvpmaker' ) . ' ' . sanitize_text_field($_SERVER['SERVER_NAME']) );
				$mail['text']     = rsvpmaker_personalize_email( $rsvp_text, $mail['to'], esc_html__( 'This message was sent to you as a guest of', 'rsvpmaker' ) . ' ' . sanitize_text_field($_SERVER['SERVER_NAME']) );
				$result           = rsvpmailer( $mail );
			}
		} // end db lookup
	}
}
add_action( 'rsvpmaker_email_send_ui_submit', 'rsvptoast_email', 10, 3 );
function rsvptoast_email_ui() { ?><div><input type="checkbox" name="guests" value="1"> <?php esc_html_e( 'Guests', 'rsvpmaker' ); ?> </div>
<div><input type="checkbox" name="ex" value="1"> <?php esc_html_e( 'Former Members', 'rsvpmaker' ); ?> </div><?php }
add_action( 'rsvpmaker_email_send_ui_options', 'rsvptoast_email_ui' );
function toastmasters_rsvpmailer_rule( $content, $email, $message_type ) {
	if ( empty( $message_type ) ) {
		return;
	}
	$user = get_user_by( 'email', $email );
	if ( ! $user ) {
		return '';
	}
	if(get_user_meta($user->ID,'wp4t_tm_privacy_prompt',true) == '2')
		return 'deny';
	return get_user_meta( $user->ID, 'email_rule_' . $message_type, true );
}
add_filter( 'rsvpmailer_rule', 'toastmasters_rsvpmailer_rule', 10, 3 );
function wp4t_intro_notification( $post_id, $actiontext, $user_id, $field = '', $actiontype = '' ) {
	global $rsvp_options;
	if ( $actiontype != 'intro' ) {
		return;
	}
	$meeting_leader = get_post_meta( $post_id, 'meeting_leader', true );
	if ( empty( $meeting_leader ) ) {
		$meeting_leader = '_Toastmaster_of_the_Day_1';
	}
	$toastmaster = get_post_meta( $post_id, $meeting_leader, true );
	if ( $toastmaster && is_numeric( $toastmaster ) ) {
		$speaker       = get_userdata( $user_id );
		$manual        = get_post_meta( $post_id, '_manual' . $field, true );
		$project_index = get_post_meta( $post_id, '_project' . $field, true );
		if ( ! empty( $project_index ) ) {
			$project = wp4t_get_project_text( $project_index );
			$manual .= ': ' . $project;
		}
		$title = get_post_meta( $post_id, '_title' . $field, true );
		$t        = get_rsvpmaker_timestamp( $post_id );
		$date     = rsvpmaker_date( $rsvp_options['short_date'], $t );
		$userdata = get_userdata( $toastmaster );
		$url      = get_permalink( $post_id );
		$subject = $speaker->first_name . ' ' . $speaker->last_name . ' ' . esc_html__( 'Speech Intro for', 'rsvpmaker-for-toastmasters' ) . ' ' . $date;
		$message = $speaker->first_name . ' ' . $speaker->last_name . ' ' . esc_html__( 'Speech for', 'rsvpmaker-for-toastmasters' ) . ' <a href="' . $url . '">' . $date . "</a>\n\n" . $manual . "\n\n" . $title . "\n\n" . $actiontext;
		$toastmaster_email = $userdata->user_email;
		$message          .= "\n\nThis is an automated message. Replies will be sent to " . $speaker->user_email;
		$mail['subject']   = substr( strip_tags( $subject ), 0, 100 );
		$mail['replyto']   = $speaker->user_email;
		$mail['html']      = "<html>\n<body>\n" . wpautop( $message ) . "\n</body></html>";
		$mail['to']        = $toastmaster_email;
		$mail['from']      = $speaker->user_email;
		$mail['fromname']  = $speaker->display_name;
		wp4t_awemailer( $mail );
	}
}
function wp4t_editor_signup_notification( $post_id, $user_id, $role, $manual = '', $project = '', $title = '' ) {
	if ( is_admin() ) {
		return; // don't do this on the reconcile screen
	}
	$role = wp4t_clean_role( $role );
	global $current_user;
	global $wpdb;
	global $rsvp_options;
	$meetingdate = rsvpmaker_date( $rsvp_options['short_date'], get_rsvpmaker_timestamp( $post_id ) );
	if ( ! is_numeric( $user_id ) ) {
		return;
	}
	$speakerdata = get_userdata( $user_id );
	if ( ! isset( $speakerdata->user_email ) ) {
		return;
	}
	if ( $project ) {
		$project = wp4t_get_project_text( $project );
	}
	$subject = $message = sprintf( esc_html__( 'Your role: %1$s for %2$s %3$s', 'rsvpmaker-for-toastmasters' ), wp4t_clean_role( $role ), $meetingdate, get_bloginfo( 'name' ) );
		$message .= "\n\n";
	if ( strpos( $role, 'peaker' ) ) {
		$message .= sprintf(
			'Manual: %s
Project: %s
Title: %s',
			$manual,
			$project,
			$title
		);
		if ( ! $project ) {
			$message .= "\n\n" . esc_html__( 'Please sign into the website to add speech project details, particularly if the speech project will require more than the default 7 minutes on the agenda.', 'rsvpmaker-for-toastmasters' );
			$subject .= ' (' . esc_html__( 'Please add project/timing', 'rsvpmaker-for-toastmasters' ) . ')';
		}
	}
		$message .= "\n\n" . esc_html__( 'If this information is not correct, or if you cannot attend on this date, please let us know as soon as possible.', 'rsvpmaker-for-toastmasters' );
		$meeting_leader = get_post_meta( $post_id, 'meeting_leader', true );
	if ( empty( $meeting_leader ) ) {
		$meeting_leader = '_Toastmaster_of_the_Day_1';
	}
		$toastmaster = (int) get_post_meta( $post_id, $meeting_leader, true );
	if ( $toastmaster && ( $user_id != $toastmaster ) ) {
		$tmdata       = get_userdata( $toastmaster );
		$leader_email = $tmdata->user_email;
	} else {
		$leader_email = get_option( 'admin_email' );
	}
		$p      = get_permalink( $post_id );
		$footer = "\n\nTo update this information, visit " . sprintf( '<a href="%s">%s</a>', $p, $p );
		$mail['subject']  = $subject;
		$mail['html']     = "<html>\n<body>\n" . wpautop( $message . $footer ) . "\n</body></html>";
		$mail['replyto']  = $leader_email;
		$mail['to']       = $speakerdata->user_email;
		$mail['from']     = $current_user->user_email;
		$mail['fromname'] = $current_user->display_name;
		wp4t_awemailer( $mail ); // notify member
}
function wp4t_tm_recommend_send( $name, $value, $permalink, $count, $post_id, $editor_id ) {
	global $wpdb;
	global $rsvp_options;
	$code = get_post_meta( $post_id, 'suggest_code', true );
	if ( ! $code ) {
			$code = wp_generate_password();
			update_post_meta( $post_id, 'suggest_code', $code );
	}
		$invite_check = $value . ':' . $post_id;
	if ( isset( $_SESSION[ $invite_check ] ) ) { // prevent double notifications
		return;
	}
		$_SESSION[ $invite_check ] = 1;
		$date     = rsvpmaker_date( $rsvp_options['long_date'], get_rsvpmaker_timestamp( $post_id ) );
		$neatname = trim( preg_replace( '/[_\-0-9]/', ' ', $name ) );
		$user     = get_userdata( $editor_id );
		$msg      = sprintf( '<p>Toastmaster %s %s %s %s %s %s</p>', $user->first_name, $user->last_name, esc_html__( 'has recomended you for the role of', 'rsvpmaker-for-toastmasters' ), $neatname, esc_html__( 'for', 'rsvpmaker-for-toastmasters' ), $date );
		$member   = get_userdata( $value );
		$email    = $member->user_email;
		$hash     = wp4t_recommend_hash( $name, $value, $post_id );
		$url  = add_query_arg(
			array(
				'key'   => $name,
				'you'   => $value,
				'code'  => $hash,
				'count' => $count,
			),
			$permalink
		);
		$msg .= sprintf( "\n\n" . esc_html__( '<p>Click here to <a href="%s">ACCEPT</a> (no password required if you act before someone else takes this role)</p>', 'rsvpmaker-for-toastmasters' ), $url );
	if ( ! empty( $_POST['editor_suggest_note'][ $name ] ) && wp_verify_nonce( isset( $_REQUEST[ RSVPMAKER_NONCE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ RSVPMAKER_NONCE_FIELD ] ) ) : '',RSVPMAKER_NONCE_ACTION) ) {
		$msg .= "\n\n<p><b>" . esc_html__( 'Note from', 'rsvpmaker-for-toastmasters' ) . ' ' . $user->first_name . ' ' . $user->last_name . ': </b>' . wp_kses(stripslashes( $_POST['editor_suggest_note'][ $name ]) , dcarr_kses_form()) . '</p>';
	}
		$mail['html']     = $msg;
		$mail['to']       = $email;
		$mail['from']     = $user->user_email;
		$mail['cc']       = $user->user_email;
		$mail['fromname'] = $user->first_name . ' ' . $user->last_name;
		$mail['subject']  = 'You have been recommended for the role of ' . $neatname . ' on ' . $date;
		wp4t_awemailer( $mail );
		$msg = '<div style="background-color: #eee; border: thin solid #000; padding: 5px; margin-5px;">' . $msg . '<p><em>' . esc_html__( 'Recommendation sent by email to', 'rsvpmaker-for-toastmasters' ) . ' <b>' . $email . '</b></em></p></div>';
		add_post_meta( $post_id, '_activity_editor', $user->first_name . ' ' . $user->last_name . ' recommended ' . $member->first_name . ' ' . $member->last_name . ' for ' . $neatname . ' on ' . $date . ', email sent to ' . $email );
		update_option( '_tm_updates_logged', strtotime( '+ 2 minutes' ) );
}
function wpt_email_agenda_wrapper($content) {
ob_start();
?>
<html <?php language_attributes(); ?> >
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
<head>
<body>
<?php
$header = ob_get_clean();
return $header.$content.'<body></html>';
}
function wp4t_awesome_open_roles( $post_id = null, $scheduled = false, $request_vars = array() ) {
	if ( ! isset( $_REQUEST['open_roles'] ) && ! $post_id && empty( $request_vars ) ) {
		return;
	}
	if ( ! wp4t_is_club_member() && empty( $request_vars )) {
		echo 'This function is only available to club members';
		return;
	}
	if ( function_exists( 'rsvpmaker_email_content_minfilters' ) ) {
		rsvpmaker_email_content_minfilters();
	} else {
		global $wp_filter;
		$corefilters = array( 'convert_chars', 'wpautop', 'wptexturize' );
		foreach ( $wp_filter['the_content'] as $priority => $filters ) {
			foreach ( $filters as $name => $details ) {
				// keep only core text processing or shortcode
				if ( ! in_array( $name, $corefilters ) && ! strpos( $name, 'hortcode' ) ) {
					remove_filter( 'the_content', $name, $priority );
				}
			}
		}
	}
	global $post;
	if($post_id) {
		$post = get_post($post_id);
	}
	the_post();
	$content = wp4t_tm_agenda_content();
	$content = apply_filters( 'email_agenda', $content );
	global $wpdb;
	global $rsvp_options;
	global $current_user;
	global $open;
	if ( ! $post_id ) {
		$post_id = (int) $_REQUEST['open_roles'];
	}
	$permalink = rsvpmaker_permalink_query( $post_id );
	$event       = get_rsvpmaker_event( $post_id );
	// year not necessary in this context
	$dateformat = str_replace( ', ', '', str_replace( 'Y', '', $rsvp_options['long_date'] ) );
	if ( get_option( 'wp4toastmasters_agenda_timezone' ) ) {
		$time_format = $dateformat . ' ' . $rsvp_options['time_format'];
	} else {
		$time_format = $dateformat;
	}
	$date = rsvpmaker_date( $time_format, $event->ts_start );
echo '<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml">
<head><title>Email: '.$post->post_title.'</title>';
//
//'js/tinymce/plugins/compat3x/plugin.min.js?ver='.time()
if(empty($_POST) && empty($request_vars))
echo sprintf("<script src='%s' id='wp-tinymce-js'></script>",esc_url(includes_url('/js/tinymce/tinymce.min.js?ver='.time())));
echo '</head>
<body>
';
	$output   = '';
	if(isset($_GET['test'])) {
		$members = get_users('blog_id='.get_current_blog_id());
		foreach($members as $index => $member) 
			$output .= $index.': '.$member->display_name.'<br />';	
	}
	$openings = 0;
	if ( $open ) {
		if(isset($_GET['debug']))
			$output .= var_export($open, true);
		$output .= '<h3>' . esc_html__( 'Open Roles', 'rsvpmaker-for-toastmasters' ) . "</h3>\n<p>";
		foreach ( $open as $role => $count ) {
			$output .= wp4t_role($role);
			if ( $count > 1 ) {
				$output .= ' (' . $count . ')';
			}
			$output   .= "<br />\n";
			$openings += $count;
		}
		$output .= "</p>\n<p>" . esc_html__( 'Sign up at', 'rsvpmaker-for-toastmasters' ) . ' <a href="' . $permalink . '">' . $permalink . "</a></p>\n<p>" . esc_html__( 'Forgot your password?', 'rsvpmaker-for-toastmasters' ) . ' <a href="' . site_url( '/wp-login.php?action=lostpassword' ) . '">' . esc_html__( 'Reset your password here', 'rsvpmaker-for-toastmasters' ) . "</a></p>\n<h3>" . esc_html__( 'Roster', 'rsvpmaker-for-toastmasters' ) . "</h3>\n";
	}
	// print_r($open);
	$output .= $content;
	$output = preg_replace('/<p[^>]+wp-block-wp4toastmasters-signupnote.+<\/p>/','',$output);
	if('rsvpmaker' != $post->post_type)
		$output = '<h1>'.$post->post_title."</h1>\n".$output;
	$output = rsvpmail_filter_style( rsvpmailer_default_block_template_wrapper($output) );
	$output = "<div id=\"agenda-email\">\n".$output."\n</div>\n";
	$shortmessage = ('rsvpmaker' == $post->post_type) ? 'Sign up at '.get_permalink() : '';
	if ( isset($_POST) && wp_verify_nonce( isset( $_REQUEST[ RSVPMAKER_NONCE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ RSVPMAKER_NONCE_FIELD ] ) ) : '',RSVPMAKER_NONCE_ACTION) ) {
	$request_vars = $_POST;
	}
	if(!empty($request_vars)) {
	$send = $request_vars['send'];
		echo 'send: ' . esc_html( $send );
		if ( ('test' == $send ) && ! empty( $request_vars['testto'] ) ) {
			$mail['to'] = sanitize_text_field($request_vars['testto']);
			printf('<p>Sending to %s</p>', esc_html( $mail['to'] ));
		} elseif('members' == $send) {
			$blogusers = get_users( 'blog_id=' . get_current_blog_id() );
			printf('<p>Sending to %d members</p>', (int) sizeof($blogusers));
			foreach ( $blogusers as $user ) {
				// print_r($user);
				$emails[] = $user->user_email;
			}
		}
		elseif('members_without' == $send) {
			$emails = wpt_get_norole_email($post->ID);
			printf('<p>Sending to %d members <em>without a role</em></p>', (int) sizeof($emails));
		}
		elseif('officers' == $send) {
			$emails = wpt_get_officer_emails();
			printf('<p>Sending to %d officers</p>', (int) sizeof($emails));
		}
		else {
			echo 'no match for $send';
		}
		if ( isset( $request_vars['note'] ) && $request_vars['note']) {
			$output = '<div id="message">' . wp_kses(stripslashes( $request_vars['note'] ), dcarr_kses_form()) . "</div>\n<p>Sent by: " . $current_user->display_name . ' <a href="mailto:' . $current_user->user_email . '">' . $current_user->user_email . "</a>\n" . $output;
		}
		$mail['html']     = $header . $output . '</body></html>';
		$mail['from']     = $current_user->user_email;
		$mail['fromname'] = (!empty($_POST['fromname'])) ? $current_user->display_name. ' via ' .get_bloginfo( 'name' ) : get_bloginfo( 'name' ) . ' / ' . $current_user->display_name;
		$mail['subject']  = sanitize_text_field( stripslashes( $request_vars['subject'] ) );
		update_user_meta($current_user->ID,'agenda_fromname',intval($_POST['fromname']));
if ( isset( $emails ) && is_array( $emails ) ) {
		echo '<p>';
		foreach($emails as $email) {
			if($problem = rsvpmail_is_problem($email)) {
				echo ' Skipping <span style="color:red">'.esc_html($problem).'</span> ';
				continue;
			}
			$mail['to'] = $email;
			printf('Sending to %s ', esc_html($mail['to']));
			rsvpmailer($mail);
		}
		echo '</p>';		
		} else {
			echo esc_html( wp4t_awemailer( $mail ) );
		}
		// output without form
		$output = $output . '</body></html>';
	} elseif ( ! $scheduled ) {
		if('rsvpmaker' == $post->post_type) {
			$subject = esc_html__( 'Agenda for', 'rsvpmaker-for-toastmasters' ) . ' ' . $date;
			if ( $openings ) {
				$subject .= ' (' . $openings . ' ' . esc_html__( 'open roles', 'rsvpmaker-for-toastmasters' ) . ')';
			}
			$subject = get_bloginfo( 'name' ) . ' ' . $subject;	
		}
		else
			$subject = $post->post_title;
		$role_only = (isset($_REQUEST['role_only'])) ? '<input type="hidden" name="role_only" value="1" />' : '';
		$from_preference = get_user_meta($current_user->ID,'agenda_fromname',true);
		if($from_preference == '')
			$from_preference = 1;
		$mailform = '<script>
	tinymce.init({
		selector:"textarea",plugins: "link",
		block_formats: "Paragraph=p",
		menu: {
		format: { title: "Format", items: "bold italic | removeformat" },
		style_formats: [
		{ title: "Inline", items: [
			{ title: "Bold", format: "bold" },
			{ title: "Italic", format: "italic" },
		]},]},
		toolbar: "bold italic link",
		relative_urls: false,
		remove_script_host : false,
		document_base_url : "'.site_url().'/",
	});
	function checkTest() {
		document.getElementById("sendtest").checked = true;
	}	
	</script>
	<p>Use the form below to send the agenda as shown below with a note and the subject line of your choice. Alternatively, you can use the '.wp4t_club_member_mailto($subject, $shortmessage).' link to send to the members by BCC from your own email client.</p>
	<h3>' . esc_html__( 'Add a Note (optional)', 'rsvpmaker-for-toastmasters' ) . '</h3>
	<p>' . esc_html__( 'Your note will be emailed along with the details shown below.','rsvpmaker-for-toastmasters').'</p><p>'.__('You can also change the subject line. For example, when emailing the agenda you may want to emphasize the roles you need filled or special plans for a meeting (such as a contest).', 'rsvpmaker-for-toastmasters' ) . '</p>
	<form method="post" action="' . $permalink . 'email_agenda=1">
	From: <input type="radio" name="fromname" value="1" '.(($from_preference) ? 'checked="checked"' : '') .' /> '.$current_user->display_name. ' via ' .get_bloginfo( 'name' ) .'<input type="radio" name="fromname" value="0" '.(($from_preference) ? '': 'checked="checked"') .' /> '. get_bloginfo( 'name' ) . ' / ' . $current_user->display_name .'<br />
	Subject: <input type="text" name="subject" value="' . $subject . '" size="60"><br />
<textarea name="note" rows="5" cols="80"></textarea><br />
Send to <input type="radio" name="send" value="members" checked="checked" > ' . esc_html__( 'all members', 'rsvpmaker-for-toastmasters' ) . ' <input type="radio" name="send" value="members_without" > ' . esc_html__( 'members without a role', 'rsvpmaker-for-toastmasters' ) . ' <input type="radio" name="send" value="officers"  > ' . esc_html__( 'officers', 'rsvpmaker-for-toastmasters' ) . '  <input id="sendtest" type="radio" name="send" value="test" > ' . esc_html__( 'this address', 'rsvpmaker-for-toastmasters' ) . ': <input type="text" id+"testto" onkeypress="checkTest()" name="testto" /><br />
<input type="submit" value="Send" />
' . rsvpmaker_nonce('return'). $role_only. '
</form>';
		$output = $mailform . $output.'</body></html>';
	}
	echo wp_kses( $output, dcarr_kses_form() );
	exit();
}
function wp4t_backup_speaker_notify( $assigned, $post_id = null ) {
	global $post;
	global $wpdb;
	global $rsvp_options;
	if(!$post_id)
		$post_id = $post->ID;
	if ( ! is_rsvpmaker_future( $post_id ) ) {
		return;
	}
		$meetingdate = rsvpmaker_date( $rsvp_options['short_date'], get_rsvpmaker_timestamp( $post_id ) );
		$meeting_leader = get_post_meta( $post_id, 'meeting_leader', true );
	if ( empty( $meeting_leader ) ) {
		$meeting_leader = '_Toastmaster_of_the_Day_1';
	}
		$toastmaster = (int) get_post_meta( $post_id, $meeting_leader, true );
	if ( $toastmaster ) {
		$tmdata       = get_userdata( $toastmaster );
		$leader_email = $tmdata->user_email;
	} else {
		$leader_email = get_option( 'admin_email' );
	}
			$speakerdata     = get_userdata( $assigned );
			$subject         = $message = sprintf( '%s %s ', $speakerdata->first_name, $speakerdata->last_name ) . esc_html__( 'now scheduled to speak on', 'rsvpmaker-for-toastmasters' ) . ' ' . $meetingdate;
			$url             = rsvpmaker_permalink_query( $post_id );
			$mail['subject'] = substr( strip_tags( $subject ), 0, 100 );
			$message        .= "\n\n" . esc_html__( 'Backup speaker promoted to speaker following a cancellation.', 'rsvpmaker-for-toastmasters' );
			$footer = "\n\n" . esc_html__( 'This is an automated message. Replies will be sent to', 'rsvpmaker-for-toastmasters' ) . ' ' . $leader_email;
	if ( $toastmaster ) {
		$footer .= ' Toastmaster of the Day ' . $tmdata->display_name;
	}
			$p                = get_permalink( $post_id );
			$footer          .= "\n\nTo remove yourself from the agenda, visit " . sprintf( '<a href="%s">%s</a>', $p, $p );
			$mail['html']     = "<html>\n<body>\n" . wpautop( $message . $footer ) . "\n</body></html>";
			$mail['replyto']  = $leader_email;
			$mail['to']       = $speakerdata->user_email;
			$mail['from']     = $leader_email;
			$mail['fromname'] = get_bloginfo( 'name' );
			$result           = wp4t_awemailer( $mail ); // notify speaker
			$footer           = "\n\nThis is an automated message. Replies will be sent to " . $speakerdata->user_email;
			$mail['html']     = "<html>\n<body>\n" . wpautop( $message . $footer ) . "\n</body></html>";
			$mail['replyto']  = $speakerdata->user_email;
			$mail['to']       = $leader_email;
			$mail['from']     = $speakerdata->user_email;
			$mail['fromname'] = $speakerdata->display_name;
			$result           = wp4t_awemailer( $mail ); // notify leader
}
function wp4t_is_tm_privacy_pending($id_or_email, $return_not_set = false) {
	global $wpdb;
	if(is_numeric($id_or_email)) {
		$sql = $wpdb->prepare("SELECT meta_value FROM $wpdb->usermeta WHERE user_id=%d AND meta_key=%s", intval($id_or_email), 'wp4t_tm_privacy_prompt');
	}
	else { // by email
		$sql = $wpdb->prepare("SELECT meta_value FROM $wpdb->users JOIN $wpdb->usermeta ON $wpdb->users.ID = $wpdb->usermeta.user_id WHERE user_email LIKE %s AND meta_key=%s", $id_or_email, 'wp4t_tm_privacy_prompt');
	}
	//echo $sql;
	$status = $wpdb->get_var($sql);
	if(($status == '') && $return_not_set)
		return 'not set';
	else
		return $status;
}
function wp4t_tm_privacy_prompt() {
?>
<h1>User Privacy Preferences</h1>
<p>Use this screen to see which users have given permission for club email and for their information to be included in the member directory. You can send a prompt to their email address asking them to grant permission. If their status is set to "permission pending" or "permission DENIED," any other Toastmasters email will be blocked from being sent to their address. The goal of these functions is to improve compliance with privacy regulations such as the EU's GDPR.</p>
<p>A status of "not set" means the member was not asked to grant permission when their account was set up. New member accounts are now set to "permission pending" until the member grants permission.</p>
<?php
	$current_user;
	if(isset($_POST['prompt'])) {
		foreach($_POST['prompt'] as $id) {
			update_user_meta($id,'wp4t_tm_privacy_prompt',1);
			$user = get_userdata($id);
			$message = sprintf("Please log into the website at %s to grant permission for the Toastmasters club to send you email, including club news and email notifications. There is also an option for you to DENY permission, although this may hinder our ability to communicate with you.",admin_url());
			wp_mail($user->user_email,'Please set your preference for Toastmasters email privacy',$message);
		}
	}
	$members = wp4t_get_club_members();
	$permission_given = $permission_denied = array();
	printf('<form method="post" action="%s"><p><input type="checkbox" id="checkAll"> %s</p>', esc_url( admin_url('users.php?page=wp4t_tm_privacy_prompt') ), esc_html__('Check All','rsvpmaker-for-toastmasters'));
	foreach($members as $member) {
		$capsemail = strtoupper($member->user_email);
		/*
		if($code = rsvpmail_is_problem($capsemail))
		{
			echo $capsemail .':' .$code;
		}
		*/
		$pending = wp4t_is_tm_privacy_pending($member->ID, true);
		$checkbox = sprintf('<input type="checkbox" name="prompt[]" value="%d"> Request permission ',$member->ID);
		if($pending == '0') {
			$permission_given[] = $member->display_name;
			continue;
		}
		elseif($pending == '1')
			$pending = 'permission pending';
		elseif($pending == '2') {
			$checkbox = sprintf('<input type="checkbox" name="prompt[]" value="%d"> Reset ',$member->ID);
			$permission_denied[] = sprintf('<p>%s <strong>%s</strong></p>', wp_kses($checkbox, dcarr_kses_form()), esc_html($member->display_name));
			continue;
		}
		printf('<p>%s <strong>%s</strong>: %s</p>', wp_kses($checkbox, dcarr_kses_form()), esc_html($member->display_name), esc_html($pending));	
	}
	submit_button();
	echo '</form>';
	if(!empty($permission_given))
		printf('<p>%s %s</p>', esc_html__('Permission given','rsvpmaker-for-toastmasters'), esc_html( implode(', ',$permission_given) ));
	if(!empty($permission_denied)) {
		printf('<form method="post" action="%s">', esc_url( admin_url('users.php?page=wp4t_tm_privacy_prompt') ));
		printf('<p>%s %s</p>', esc_html__('Permission denied','rsvpmaker-for-toastmasters'), wp_kses( implode(', ',$permission_denied), dcarr_kses_form() ));
		submit_button();
		echo '</form>';
	}
?>
<script>
jQuery(document).ready(function($) {
$("#checkAll").click(function(){
    $('input:checkbox').not(this).prop('checked', this.checked);
});
});
</script>
<?php
}
add_action('admin_notices', 'wp4t_tm_grant_privacy_permission_ui',1);
function wp4t_tm_grant_privacy_permission_ui ($return = false, $profile_form = false, $userdata = NULL) {
	return;
if(!$return && (!empty($_GET['action']) || strpos($_SERVER['REQUEST_URI'],'post-new.php') ))
global $current_user;
if(!$userdata)
	$userdata = $current_user;
$output = '';
$pending = wp4t_is_tm_privacy_pending($userdata->ID);
if($pending == '')
	$pending = '1';
	if(isset($_POST['tm_privacy_permission'])) {
		$pending = sanitize_text_field($_POST['tm_privacy_permission']);
		$value = intval($pending);
		update_user_meta($userdata->ID,'wp4t_tm_privacy_prompt',$value);
		update_user_meta($userdata->ID,'tm_directory_blocked',intval($_POST['tm_directory_blocked']));
	}
	if($profile_form || ($pending == '1'))
	{
	$current = get_user_meta($userdata->ID,'wp4t_tm_privacy_prompt',true);
	if($return)
		ob_start();
	if(!$profile_form)
		printf('<form method="post" action="%s" style="margin-bottom: 20px;">', esc_url( admin_url('profile.php') ));
	$checked = checked( ( $current == '0' ), true, false );
	printf('<h1>%s</h1><p>%s</p>', esc_html__('Please set your club privacy preference.','rsvpmaker-for-toastmasters'), esc_html__('Allow club websites to send you email such as meeting notifications'));
	printf('<p><input type="radio" name="tm_privacy_permission" value="0" %s> %s</p> ', esc_attr($checked), esc_html__('Yes, give permission','rsvpmaker-for-toastmasters'));
	$checked = checked( ( $current == '2' ), true, false );
	printf('<p><input type="radio" name="tm_privacy_permission" value="2" %s> %s</p> ', esc_attr($checked), esc_html__('No, DENY permission','rsvpmaker-for-toastmasters'));
	printf('<p>%s <a href="%s">%s</a></p>', esc_html__("Allow contact information to be shared with other members in the private"), esc_url( admin_url('admin.php?page=contacts_list') ), esc_html__('Member Directory','rsvpmaker-for-toastmasters'));
	$current = get_user_meta($userdata->ID,'tm_directory_blocked',true);
	$checked = checked( ( $current == '0' ), true, false );
	printf('<p><input type="radio" name="tm_directory_blocked" value="0" %s> %s</p> ', esc_attr($checked), esc_html__('Yes, give permission','rsvpmaker-for-toastmasters'));
	$checked = checked( ( $current ), true, false );
	printf('<p><input type="radio" name="tm_directory_blocked" value="1" %s> %s</p> ', esc_attr($checked), esc_html__('No, DENY permission','rsvpmaker-for-toastmasters'));
	if(!$profile_form) {
		echo '<button>'.esc_html__('Save Changes').'</button></form>';	
	}
	if($return)
		return ob_get_clean();
	}
}
add_action('login_footer','wp4t_login_footer_tm_privacy',1);
function wp4t_login_footer_tm_privacy() {
	global $current_user;
	if(isset($_GET['action']) && ($_GET['action'] == 'resetpass') )
	{
		printf('<p style="text-align:center; border: thin solid red"><strong>%s</strong> %s</p>', esc_html__('IMPORTANT','rsvpmaker-for-toastmasters'), esc_html__('If you are a new member, please log in to set your email and privacy preference.','rsvpmaker-for-toastmasters'));
	}
}
function wp4t_club_member_mailto($subject = '', $body = '') {
	global $current_user;
	$emails = array();
	$members = wp4t_get_club_members();
	foreach($members as $member) {
		$emails[] = $member->user_email;
	}
	$querystring = (empty($subject)) ? 'subject='.get_bloginfo('name') : 'subject='.$subject;
	$querystring .= '&bcc='.implode(', ',$emails);
	if(!empty($body))
		$querystring .= '&body='.$body;
	return sprintf('<a target="_blank" href="mailto:%s?%s">Email All Members</a>', esc_attr($current_user->user_email), esc_attr($querystring));
}
function wpt_get_norole_email($post_id) {
	global $wpdb;
	$emails    = array();
	$absences  = wp4t_get_absences_array( $post_id );
	$members   = wp4t_get_club_members();
	foreach ( $members as $member ) {
		if(in_array( $member->ID, $absences ))
			continue;
		$sql                             = $wpdb->prepare("SELECT * FROM `$wpdb->postmeta` where post_id=%d AND meta_value=%d AND meta_key LIKE %s", $post_id, $member->ID, '_role%');
		$role_results                    = $wpdb->get_results( $sql );
		if ( $role_results ) {
			continue;
		}
		 else {
			$emails[] = $member->user_email;
		}
	}
	return $emails;
}
function wp4t_show_role_blocks_only($block_content, $block) {
	if(isset($_REQUEST['role_only']) && ('wp4toastmasters/role' != $block['blockName']))
		return '';
	return $block_content;
}
add_filter('render_block', 'wp4t_show_role_blocks_only', 10, 2);