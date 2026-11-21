<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wpt_dues_report () {
	global $wpdb;
	echo '<h1>Member Dues Status</h1>';
	
	if(isset($_POST['paid_until'])) {
		$until = $_POST['paid_until'];
		$member_id = $_POST['member_id'];
	}
	$members = wp4t_get_club_members ();
	foreach($members as $member) {
		$member = get_userdata($member->ID);
		echo wp_kses('<pre>' . print_r($member, true) . '</pre>' , dcarr_kses_form());
		echo '<br />';
		$log = rsvpmaker_stripe_log_by_email ($member->user_email);
		echo wp_kses($log , dcarr_kses_form());
	}
}
