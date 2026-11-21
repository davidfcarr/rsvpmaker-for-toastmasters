<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

//do_action('rsvpmaker_paypal_record_payment',$response,$_REQUEST);
add_action('rsvpmaker_paypal_record_payment',10,2);
function wp4t_paypal_application_payment($response,$get) {
	rsvpmaker_debug_log($response,'wp4t_paypal_application_payment');
	rsvpmaker_debug_log($get,'wp4t_paypal_application_payment http request');
	global $wpdb;
}
$formdefaults = [];

// Convert currency-like strings (for example "$60.00") to a float for math/formatting.
function wp4t_parse_amount( $amount ) {
	if ( is_numeric( $amount ) ) {
		return (float) $amount;
	}

	$clean = preg_replace( '/[^0-9.\-]/', '', (string) $amount );

	if ( $clean === '' || ! is_numeric( $clean ) ) {
		return 0.0;
	}

	return (float) $clean;
}

function wp4t_tm_member_application( $atts ) {
	global $rsvp_options, $formdefaults, $wpdb;
	$formdefaults = array(
		'club_name'   => get_option( 'club_name' ),
		'club_number' => get_option( 'club_number' ),
		'club_city'   => get_option( 'club_city' ),
		'date'        => rsvpmaker_date( 'F j, Y' ),
	);
	rsvpmaker_fix_timezone();
	if ( isset( $_GET['rsvpstripeconfirm'] ) ) {
		return; // let rsvpmaker show payment message
	}
	if ( isset( $_GET['paydues'] ) ) {
		return wp4t_paydues_later();
	}
	global $post;
	if ( empty( $_POST['user_email'] ) && empty($_GET['rsvp_id']) ) {
		return wp4t_tm_application_form_start( $atts );
	}
	if(!empty($_REQUEST['user_email']))
		{
		$user_email = sanitize_text_field($_REQUEST['user_email']);
		$sql = $wpdb->prepare("SELECT * FROM {$wpdb->prefix}rsvpmaker WHERE email = %s", $user_email);
		$rsvprow = $wpdb->get_row($sql,ARRAY_A);
		}
	if(!empty($rsvprow))
		{
			$fields = ['first_name','last_name','user_email','mobile_phone','home_phone','work_phone'];
			$rsvpdata = rsvp_row_to_profile( $rsvprow );
			$rsvpdata['user_email'] = $rsvprow['email'];
			if(isset($rsvprow['first'])) $rsvpdata['first_name'] = $rsvprow['first'];
			if(isset($rsvprow['last'])) $rsvpdata['last_name'] = $rsvprow['last'];
			if(isset($rsvpdata['phone_type']) && $rsvpdata['phone_type'] == 'Mobile Phone')
				$rsvpdata['mobile_phone'] = $rsvpdata['phone'];
			elseif(isset($rsvpdata['phone_type']) && $rsvpdata['phone_type'] == 'Home Phone')
				$rsvpdata['home_phone'] = $rsvpdata['phone'];
			if(isset($rsvpdata['first_name']) && !preg_match('/[A-Z]/',$rsvpdata['first_name']))
				$rsvpdata['first_name'] = ucwords($rsvpdata['first_name']);
			if(isset($rsvpdata['last_name']) && !preg_match('/[A-Z]/',$rsvpdata['last_name']))
				$rsvpdata['last_name'] = ucwords($rsvpdata['last_name']);
			foreach($rsvpdata as $key => $value)
				{
					if(in_array($key,$fields))
						$formdefaults[$key] = $value;
				}
		}
	$notifications = get_option( 'tm_application_notifications' );
	$titles = get_option('tm_application_titles');
	if(!empty($titles))
		{
			foreach($titles as $title)
			{
				$officer_email = toastmasters_officer_email_by_title($title);
				if(!empty($notifications) && !empty($officer_email))
					$notifications .= ", ";
				if(!empty($officer_email))
					$notifications .= $officer_email;
			}
		}
	if ( empty( $notifications ) ) {
		$notifications = get_option( 'admin_email' );
	}
	// add code to buffer output, write to file on post
	ob_start();
	if ( ! is_admin() ) {
		?>
<style>
label {
	display: inline-block;
	width: 150px;
}
</style>
		<?php
	}
	include 'application-form.php';
	$output    = ob_get_clean();
	$payprompt = '';
	if(isset( $_POST['applicant_signature'] ) && empty( $_POST['applicant_signature'] ))
		{
			echo '<h2>Missing signature error</h2>';
			return;//should have been caught with client side validation
		}
	if ( ! empty( $_POST['applicant_signature'] ) ) {
		if(!wp_verify_nonce($_POST[RSVPMAKER_NONCE_FIELD],RSVPMAKER_NONCE_ACTION) )
			wp_die('security error');
		$parts = explode('<script',$output);
		$output = $parts[0];
		$content                 = preg_replace( '/(<(style)\b[^>]*>).*?(<\/\2>)/is', '$1$3', $output );
		$newpost['post_type']    = 'tmminutes';
		$newpost['post_status']  = 'private';
		$newpost['post_content'] = wp_kses($content, dcarr_kses_form());
		$newpost['post_title']   = 'Membership Application: ' . sanitize_text_field($_POST['first_name'] . ' ' . $_POST['last_name']);
		$post_id                 = wp_insert_post( $newpost );
		foreach ( $_POST as $slug => $value ) {
			update_post_meta( $post_id, $slug, sanitize_text_field($value) );
		}
		$chosen_gateway = get_rsvpmaker_payment_gateway ();
		$payprompt = '';
		$vars['amount'] = get_post_meta( $post->ID, 'wp4t_tm_application_fee', true );// fetch from page for form
		if(empty($vars['amount']) && !empty($_POST['wp4t_tm_application_fee']))
			$vars['amount'] = sanitize_text_input($_POST['wp4t_tm_application_fee']);
		$vars['amount'] = wp4t_parse_amount( $vars['amount'] );
		if(empty($vars['amount']))
			$payprompt .= '<p style="color:red">Error recording dues amount.</p>';		
		update_post_meta( $post_id, 'wp4t_tm_application_fee', $vars['amount'] );// record to app document
		$until = get_post_meta( $post->ID, 'tm_application_until', true );// fetch from page for form
		update_post_meta( $post_id, 'tm_application_until', $until );// record to app document
		$vars['name']        = sanitize_text_field($_POST['first_name'] . ' ' . $_POST['last_name']);
		$vars['email']       = sanitize_text_field($_POST['user_email']);
		$vars['tracking']    = 'tmapplication' . $post_id;
		$vars['description'] = 'Toastmasters Application '.$post_id.' '.$vars['name'];
		$vars['name']        = sanitize_text_field($_POST['first_name'] . ' ' . $_POST['last_name']);
		$vars['email']       = sanitize_text_field($_POST['user_email']);
		$vars['tracking']    = 'tmapplication' . $post_id;
		if ( ('Stripe' == $chosen_gateway ) || strpos($chosen_gateway,'Stripe') !== false ) {
			$payprompt           .= rsvpmaker_stripe_form( $vars );
		}
		if ( ('PayPal' == $chosen_gateway ) || strpos($chosen_gateway,'PayPal') !== false ) {
			if(!empty($payprompt))
				$payprompt .= '<p>Or pay with PayPal</p>';
			$payprompt .= rsvpmaker_paypal_button( $vars['amount'], $rsvp_options['paypal_currency'], $vars['description'], array('tracking_key' => 'tm_application', 'tracking_value' => $post_id) );
		}
		$mail['subject']  = 'PENDING ' . $newpost['post_title'];
		$mail['html']     = '<p>Verify with officer signature <a href="';
		$mail['html']    .= admin_url( 'admin.php?page=wp4t_member_application_approval&app=' . $post_id );
		$mail['html']    .= '">' . admin_url( 'admin.php?page=wp4t_member_application_approval&app=' . $post_id ) . '</a></p>' . "\n\n";
		$mail['html']    .= $output;
		$mail['fromname'] = $vars['name'];
		$mail['from']     = $vars['email'];
		$duesmessage = get_option('tm_application_dues_message');
		$payprompt .= sprintf('<p>%s: %s</p>', esc_html__('Dues amount','rsvpmaker-for-toastmasters'),number_format($vars['amount'],2));
		$payprompt .= wp_kses($duesmessage, dcarr_kses_form());
		$n = explode( ',', $notifications );
		foreach ( $n as $to ) {
			$mail['to'] = $to;
			rsvpmailer( $mail );
			$payprompt .= sprintf( '<p>Pending application emailed to %s</p>', $to );
		}
	}
	return $payprompt . $output;
}
function wp4t_paydues_later() {
	$id                  = (int) $_GET['paydues'];
	$vars['amount']      = wp4t_parse_amount( get_post_meta( $id, 'wp4t_tm_application_fee', true ) );
	$vars['description'] = 'Toastmasters Dues Payment';
	$vars['name']        = get_post_meta( $id, 'first_name', true ) . ' ' . get_post_meta( $id, 'last_name', true );
	$vars['email']       = get_post_meta( $id, 'user_email', true );
	$vars['tracking']    = 'tmapplication' . $id;
	$payprompt           = rsvpmaker_stripe_form( $vars );
	return sprintf( '<h2>Pay dues for %s</h2>', $vars['name'] ) . $payprompt;
}
add_shortcode( 'club_fee_schedule', 'wp4t_club_fee_schedule' );
add_shortcode( 'wp4t_club_fee_schedule', 'wp4t_club_fee_schedule' );
function wp4t_club_fee_schedule() {
	$ti_dues             = get_option( 'ti_dues' );
	$club_dues           = get_option( 'club_dues' );
	if ( empty( $club_dues ) || ! is_array( $club_dues ) ) {
		$club_dues = array_fill( 0, 12, 0 );
	}
	$includes_renewal = get_option( 'includes_renewal' );
	if ( empty( $includes_renewal ) ) {
		$includes_renewal = array( '0', '0', '0', '0', '0', '0', '0', '0', '0', '0', '0', '0' );
		foreach($ti_dues as $i => $dues) {
			if($dues > 60)
				$includes_renewal[$i] = '1';
		}
	}

	$club_new_member_fee = (int) get_option( 'club_new_member_fee' );
	$new_member_fee      = 25 + $club_new_member_fee;
	$output              = '';
	$month_start_end = [['start' => 'January 1', 'end' => 'April 1'], ['start' => 'February 1', 'end' => 'April 1'], ['start' => 'March 1', 'end' => 'April 1'], ['start' => 'April 1', 'end' => 'October 1'], ['start' => 'May 1', 'end' => 'October 1'], ['start' => 'June 1', 'end' => 'October 1'], ['start' => 'July 1', 'end' => 'October 1'], ['start' => 'August 1', 'end' => 'October 1'], ['start' => 'September 1', 'end' => 'October 1'], ['start' => 'October 1','end'  => 'April 1' ],['start' => 'November 1','end'=> 'April 1' ],['start' => 'December 1', 'end' => 'April 1' ]];
foreach($month_start_end as $i => $start_end) {
	$endtime = (empty( $includes_renewal ) || empty( $includes_renewal[ $i ] ) ) ? strtotime($start_end['end']) : strtotime($start_end['end']) + 7 * MONTH_IN_SECONDS;
	$end = date('F 1, Y', $endtime);
	$datestext[$i] = $start_end['start'].' to<br />'.$end;
}
	$months              = array( 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' );
	if ( empty( $ti_dues ) ) {
		return 'not set';
	} else {
		$output .= '<style>.feeschedule th {text-align: center; font-size:11px} .feeschedule td {text-align: center; min-width: 100px; border: 1px solid #ccc;}</style>';
		$output .= sprintf( '<table class="feeschedule"><tr><th>%s</th><th>%s</th><th>%s</th><th>%s</th><th>%s</th><th>%s</th></tr>', esc_html__( 'Month', 'rsvpmaker-for-toastmasters' ), esc_html__( 'TI Dues', 'rsvpmaker-for-toastmasters' ), esc_html__( 'Club Dues', 'rsvpmaker-for-toastmasters' ), esc_html__( 'Club New Member', 'rsvpmaker-for-toastmasters' ), esc_html__( 'Total', 'rsvpmaker-for-toastmasters' ), esc_html__( '+ $25 New Member Fee', 'rsvpmaker-for-toastmasters' ) );
		foreach ( $datestext as $index => $month ) {
			$ti_due = isset( $ti_dues[ $index ] ) ? (float) $ti_dues[ $index ] : 0;
			$club_due = isset( $club_dues[ $index ] ) ? (float) $club_dues[ $index ] : 0;
			$total   = number_format( $ti_due + $club_due + $club_new_member_fee, 2 );
			$new     = number_format( $total + 25, 2 );
			$output .= sprintf( '<tr><th>%s</th><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>', $month, number_format( $ti_due, 2 ), number_format( $club_due, 2 ), $club_new_member_fee, $total, $new );
		}
		$output .= '</table>';
	}
	if(get_option('ti_show_extended_dues')) {
		$output .= sprintf('<p>%s: $%s USD</p>', esc_html__('Option: pay the next 6 month renewal for and additional ','rsvpmaker-for-toastmasters'),number_format($ti_dues[3] + $club_dues[3],2)).'</p>';
	}
	return $output;
}

function wp4t_get_ti_dues() {
		$ti_dues = get_option( 'ti_dues' );
		$standard_dues = array( '36.00', '24.00', '12.00', '72.00', '60.00', '48.00', '36.00', '24.00', '12.00', '72.00', '60.00', '48.00' );

		if ( empty( $ti_dues ) ) {
			$ti_dues = $standard_dues;
			update_option( 'ti_dues', $ti_dues );		
		}
		if ( !empty( $ti_dues ) && $ti_dues[3] == '60.00' ) {
		$old_dues = array( '30.00', '20.00', '10.00', '60.00', '50.00', '40.00', '30.00', '20.00', '10.00', '60.00', '50.00', '40.00' );
			foreach($ti_dues as $i => $dues) {
				$old_amount = $old_dues[$i];
				if(floatval($dues) != floatval($old_amount)) {
					$months = $dues / 10;
					$ti_dues[$i] = number_format($months * 12, 2);
					//printf('<p>Updated TI dues for month %d from %s to %s</p>',$i,number_format($dues,2),number_format($ti_dues[$i],2));
				}
				else {
					$ti_dues[$i] = $standard_dues[$i];
				}
			}
			update_option( 'ti_dues', $ti_dues );		
		}
		return $ti_dues;
}

function wp4t_tm_application_fee() {
	global $post;
	if ( isset( $_REQUEST['membership_type'] ))  {
		$new     = ( strtolower($_REQUEST['membership_type']) == 'new' ) ? 25 : 0;
		$ti_dues = wp4t_get_ti_dues();
		$club_dues = get_option( 'club_dues' );
		if ( empty( $club_dues ) ) {
			$club_dues = array( 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0 );
		}
		$duesperiod = (isset($_REQUEST['duesperiod'])) ? sanitize_text_field($_REQUEST['duesperiod']) : '';
		printf('<input type="hidden" name="duesperiod" value="%s">',esc_attr($duesperiod));
		$parts = explode(':',$duesperiod);
		$monthindex     = intval($parts[0]);
		$extended = sanitize_text_field($parts[1]);
		$end = (isset($parts[2])) ? sanitize_text_field($parts[2]) : '';
		$extended_dues = get_option( 'extended_dues' );
		$t = mktime(12,0,0,$monthindex + 1);
		
		$club_new       = (int) get_option( 'club_new_member_fee' );
		$ti_dues_calc   = ( $_REQUEST['membership_type'] == 'Transfer' ) ? 0 : $ti_dues[ $monthindex ];
		$club_dues_calc = $club_dues[ $monthindex ];
		$fee            = $ti_dues_calc + $club_dues_calc + $new + $club_new;
		if ( ! empty( $extended_dues ) && ! empty( $extended_dues[ $monthindex ] )) {
			$ti_dues_calc += $ti_dues[3];
			$club_dues_calc += $club_dues[3];
			$fee += $ti_dues[3] + $club_dues[3];
		}
		if ( ! empty( $extended ) ) {
			$ti_dues_calc += $ti_dues[3];
			$club_dues_calc += $club_dues[3];
			$fee += ($ti_dues[3] + $club_dues[3]);
		}
		$feetext        = sprintf( '<p>Membership Term: %s to %s</p>', rsvpmaker_date( 'F 1, Y',$t ),esc_html($end) );
		$feetext       .= sprintf(
			'<p>Toastmasters International Dues: <strong>%s</strong><br>
    <em>Toastmasters International dues are $60, paid twice a year (April and Octobder) by all members. New member dues are pro-rated from the member’s start month.</em></p>',
			number_format( $ti_dues_calc, 2 )
		);
		if ( $ti_dues_calc == 0 ) {
			$feetext .= '<p>(Paid member of another club requesting transfer.)</p>';
		}
		$feetext .= sprintf( '<p>New member fee (US$25): <strong>%s</strong><br /><em>Paid only by new members, this fee covers the cost of the first education path, online copy of The Navigator and processing</em></p>', number_format( $new, 2 ) );
		$renewal_dates = wpt_renewal_dates();
		if($ti_dues_calc > 60)
			array_shift($renewal_dates);
		$renew = array_shift($renewal_dates);
		//printf('<p>Pay Until: %s</p>',$renew);
		update_post_meta($post->ID,'tm_application_until',$renew);
		$feetext .= sprintf( '<p>Total Payment to Toastmasters International: %s</p>', number_format( $ti_dues_calc + $new, 2 ) );
		$feetext .= sprintf( '<p>Club Dues: <strong>%s</strong></p>', number_format( $club_dues_calc, 2 ) );
		$feetext .= sprintf( '<p>Club New Member Fee: <strong>%s</strong></p>', number_format( $club_new, 2 ) );
		$feetext .= sprintf( '<p>Total Payment to Club: <strong>%s</strong></p>', number_format( $club_dues_calc + $club_new, 2 ) );
		$feetext .= sprintf( '<p>Total: <strong>%s</strong></p>', number_format( $fee, 2 ) );
		echo wp_kses($feetext, dcarr_kses_form());
		echo '<input type="hidden" name="monthindex" value="'.esc_attr($monthindex).'">';
		echo '<input type="hidden" name="wp4t_tm_application_fee" value="'.esc_attr($fee).'">';
		update_post_meta( $post->ID, 'wp4t_tm_application_fee', $fee );
		update_post_meta( $post->ID, 'tm_application_feetext', $feetext );
	} else {
		echo wp_kses(get_post_meta( $post->ID, 'tm_application_feetext', true ) , dcarr_kses_form());
	}
}
function wp4t_tm_application_form_start( $atts ) {
	global $wpdb, $current_user;
	$pdf = ( isset( $atts['pdf'] ) ) ? $atts['pdf'] : 'https://toastmost.org/wp-content/uploads/2026/08/800-membership-application-ff-2026-08.pdf';
	ob_start();
	if ( isset( $_POST['user_email'] ) && empty( $_POST['user_email'] ) ) {
		echo '<p style="color:red">' . esc_html__('An email address is required', 'rsvpmaker-for-toastmasters') . '</p>';
	}

	if(isset($_POST['rsvp_link_emails']))
		{
			foreach($_POST['rsvp_link_emails'] as $email)
				{
				if(empty($email) || !is_email($email))
					continue;
				$email = sanitize_text_field($email);
				$rsvprow = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}rsvpmaker WHERE email = %s",$email));
				$link = add_query_arg(['rsvp_email' => $email], get_permalink());
				$link_to_send = sprintf('<p><a href="%s">Personalized signup link for %s</a></p>',$link,$rsvprow->first.' '.$rsvprow->last);
				if(isset($_POST['send']))
					{
						$mail['fromname'] = $current_user->display_name;
						$mail['from'] = $current_user->user_email;
						$mail['to'] = $email;
						if(isset($_POST['cc']))
							$mail['cc'] = $current_user->user_email;
						$mail['subject'] = sanitize_text_field(stripslashes($_POST['email_subject']));
						$message = sanitize_textarea_field(stripslashes($_POST['email_message']));
						$signature = sanitize_textarea_field(stripslashes($_POST['email_signature']));
						update_user_meta($current_user->ID,'tm_application_link_signature',$signature);
						$mail['html'] = '<p>'.$message.'</p>'.$link_to_send.'<p>'.$signature.'</p>';
						echo wp_kses($mail['html'] , dcarr_kses_form());
						rsvpmailer($mail);
						printf('<p>Email sent to %s</p>', esc_html( $email ) );
					}
					else
					{
						echo wp_kses($link_to_send , dcarr_kses_form());
					}
				}	
		}

if(empty($email))
	$email = '';
if(!empty($_COOKIE) && current_user_can('manage_options'))
	{
	foreach($_COOKIE as $key => $value) {
		if(strpos($key,'rsvp_for') === 0)
			{
				$email = $wpdb->get_var($wpdb->prepare("SELECT email FROM {$wpdb->prefix}rsvpmaker WHERE id = %d",$value));
			}
		}
	}

?>
<style>
label {
	display: inline-block;
	width: 150px;
}
</style>
<div id="toastmasters-application">
<p>By submitting this online membership application, you agree to treat it as the legally binding equivalent of the standard Toastmasters International membership application, and you will be prompted to agree to all the same terms and conditions. If you prefer, you can download and sign the <a href="<?php echo esc_url($pdf); ?>" target="_blank">PDF version</a>.</p>
<form method="post" action="<?php echo esc_url( get_permalink() ); ?>">
<p>Step 1: We need a little data to set up the application form and calculate the pro-rated dues (based on the month that you are joining). On the next screen, you will enter your personal data and electronically sign the application.</p>
<p>Email address <?php wp4t_tm_application_form_field( 'user_email', $email ); ?> (required)</p>
<p>Application Type <?php wp4t_tm_application_form_choice( 'membership_type', array( 'New', 'Dual', 'Transfer', 'Reinstated (break in membership)', 'Renewing (no break in membership)' ) ); ?></p>
<?php
	$ti_dues = wp4t_get_ti_dues();
	$club_dues = get_option( 'club_dues' );
	if ( empty( $club_dues ) ) {
		$club_dues = array( '0', '0', '0', '0', '0', '0', '0', '0', '0', '0', '0', '0' );
	}
	$includes_renewal = get_option( 'includes_renewal' );
	if ( empty( $includes_renewal ) ) {
		$includes_renewal = array( '0', '0', '0', '0', '0', '0', '0', '0', '0', '0', '0', '0' );
		foreach($ti_dues as $i => $dues) {
			if($dues > 60)
				$includes_renewal[$i] = '1';
		}
	}
$monthindex = (isset($_GET['monthindex'])) ? intval($_GET['monthindex']) : date('n') - 1;
$o = '';
$month_start_end = [['start' => 'January 1', 'end' => 'April 1'], ['start' => 'February 1', 'end' => 'April 1'], ['start' => 'March 1', 'end' => 'April 1'], ['start' => 'April 1', 'end' => 'October 1'], ['start' => 'May 1', 'end' => 'October 1'], ['start' => 'June 1', 'end' => 'October 1'], ['start' => 'July 1', 'end' => 'October 1'], ['start' => 'August 1', 'end' => 'October 1'], ['start' => 'September 1', 'end' => 'October 1'], ['start' => 'October 1','end'  => 'April 1' ],['start' => 'November 1','end'=> 'April 1' ],['start' => 'December 1', 'end' => 'April 1' ]];
foreach($month_start_end as $i => $start_end) {
	if(($i != $monthindex) && ($i != ($monthindex + 1)) )
		continue;
$endtime = (empty( $includes_renewal ) || empty( $includes_renewal[ $i ] ) ) ? strtotime($start_end['end']) : strtotime($start_end['end']) + 7 * MONTH_IN_SECONDS;
$end = date('F 1, Y', $endtime);
$datestext = $start_end['start'].' to '.$end;
$o .= '<option value="'.$i.':0:'.$end.'">'.$datestext.'</option>';
if(get_option('ti_show_extended_dues')) {
$endtime = (empty( $includes_renewal ) || empty( $includes_renewal[ $i ] ) ) ? strtotime($start_end['end']) + 7 * MONTH_IN_SECONDS : strtotime($start_end['end']) + 13 * MONTH_IN_SECONDS;
$end = date('F 1, Y', $endtime);
$datestext = $start_end['start'].' to '.$end.' (+ 6 months)';
$o .= '<option value="'.$i.':1:'.$end.'">'.$datestext.'</option>';
}
}

?>
<p>Membership Term: <select name="duesperiod"><?php echo wp_kses( $o, dcarr_kses_form() ); ?></select></p>
<p><em>&quot;New&quot; means the member is new to Toastmasters (not just new to this club).</em></p>
<p><em>"Transfer" means you are currently enrolled as a paying member of another club, which you wish to withdraw from and apply credit for your dues to our club.</em></p>
<p id="transferprompt">If you are transferring from another club, please provide as much information as possible so we can look up your records. The <a href="https://www.toastmasters.org/Find-a-Club">Find a Club</a> feature of the toastmasters.org website can help you look up club numbers.</p>
<p id="formerclubinfo"><label>Previous club name</label> <?php wp4t_tm_application_form_field( 'previous_club_name' ); ?><br ><label>Previous club number</label><?php wp4t_tm_application_form_field( 'previous_club_number' ); ?><br /> <label>Member number</label><?php wp4t_tm_application_form_field( 'toastmasters_id' ); ?><br ><em><a target="_blank" id="find-member-id" href="https://toastmost.org/your-member-id/">Where to find this</a></em></p>
<?php wp_nonce_field('application_email'); ?>
<input type="hidden" name="application_form_init" value="1">
<button>Next Screen</button>
<?php wp_nonce_field( RSVPMAKER_NONCE_ACTION, RSVPMAKER_NONCE_FIELD );?>
</div>
</form>
<?php 
echo '<h2>Membership Dues Schedule</h2>';
echo wp_kses(wp4t_club_fee_schedule() , dcarr_kses_form());

if(current_user_can('manage_options'))
{
	printf( '<p><a href="%s">%s</a></p>', esc_url(admin_url('options-general.php?page=wp4toastmasters_settings&tab=application')), esc_html__('Edit dues and membership application settings', 'rsvpmaker-for-toastmasters') );
}

$rsvps = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}rsvpmaker ORDER BY id DESC LIMIT 0, 50");
if(current_user_can('add_users') && !empty($rsvps))
	{
		$shown = [];
		$options = '<option value="">Select from recent RSVPs</option>';
		foreach($rsvps as $rsvp)
			{
				$email = $rsvp->email;
				if(in_array($email,$shown))
					continue;
				$shown[] = $email;
				$options .= sprintf('<option value="%s">%s (%s)</option>',$email,$rsvp->first.' '.$rsvp->last,$email);
			}
	if(empty($message))
		$message = 'Use this link for our club\'s application form with your information pre-filled based on your guest registration:';
	if(empty($signature)) {
		$signature = get_user_meta($current_user->ID,'tm_application_link_signature',true);
		if(empty($signature))
			$signature = 'Let me know if you have any questions!';
	}
	?>
	<h3>Create personalized signup links from existing RSVPs</h3>
	<p>As an officer, you can transform any guest RSVP record into a personalized signup link that will pre-fill the application form with the RSVP data.</p>
	<form method="post" action="<?php echo esc_url( get_permalink() ); ?>">
	<select name="rsvp_link_emails[]" >
	<?php echo wp_kses( $options, dcarr_kses_form() ); ?>
	</select>
	<select name="rsvp_link_emails[]" >
	<?php echo wp_kses( $options, dcarr_kses_form() ); ?>
	</select>
	<select name="rsvp_link_emails[]" >
	<?php echo wp_kses( $options, dcarr_kses_form() ); ?>
	</select>
	<select name="rsvp_link_emails[]" >
	<?php echo wp_kses( $options, dcarr_kses_form() ); ?>
	</select>
	<select name="rsvp_link_emails[]" >
	<?php echo wp_kses( $options, dcarr_kses_form() ); ?>
	</select>
	<p><input type="checkbox" name="send" value="1" checked> Email from Server <input type="checkbox" name="cc" value="1" > CC me</p>
	<p>Subject: <input type="text" name="email_subject" style="width:100%" value="Your personalized Toastmasters application link for <?php echo esc_attr( get_option('club_name') ); ?>"></p>
	<p>Message (displayed before link):<br /><textarea name="email_message" style="width:100%" rows="3"><?php echo esc_textarea( $message ); ?></textarea></p>
	<p>Signature (displayed after link):<br /><textarea name="email_signature" style="width:100%" rows="3"><?php echo esc_textarea( $signature ); ?></textarea></p>
	<button>Create Links</button>
	<?php wp_nonce_field( RSVPMAKER_NONCE_ACTION, RSVPMAKER_NONCE_FIELD ); ?>
	</form>
	<?php
	}
?>
<p>&nbsp;</p>
<script>
jQuery(document).ready(function($) {
$('#transferprompt').hide();
$('#formerclubinfo').hide();
var membership_type = 'New';
$('#membership_type').change(function(){
	membership_type = $( "select#membership_type option:selected" ).val();
	if(membership_type != 'New')
		$('#formerclubinfo').show();
	if(membership_type == 'Transfer')
		$('#transferprompt').show();
	else
		$('#transferprompt').hide();
}); 
});
</script>
	<?php
	return ob_get_clean();
}
function wp4t_tm_application_form_hidden( $slug ) {
	echo ' <strong>' . esc_html(stripslashes( $_REQUEST[ $slug ] )) . '</strong>';
	printf( '<input type="hidden" name="%s" id="%s" value="%s" />', esc_attr($slug), esc_attr($slug), esc_attr(sanitize_text_field(stripslashes( $_REQUEST[ $slug ]))) );
}
function wp4t_tm_application_form_field( $slug, $defaultvalue = '' ) {
	$value = $defaultvalue ? $defaultvalue : '';
	global $post, $formdefaults;
	if ( isset( $_REQUEST[ $slug ] ) ) {
		$value = stripslashes( sanitize_text_field($_REQUEST[ $slug ]) );
	}
	elseif ( ! empty( $formdefaults[ $slug ] ) ) {
			$value = $formdefaults[ $slug ];
	} elseif ( strpos( $slug, 'date' ) ) {
			$value = $formdefaults['date'];
	}
	if(isset($_GET['rsvp_email']) && $slug == 'user_email')
		{
			$value = sanitize_text_field($_GET['rsvp_email']);
		}
	if(empty($value) || !empty($defaultvalue) || isset($_POST['application_form_init']))
	{
		printf( ' <input type="text" name="%s" id="%s" value="%s" />', esc_attr($slug), esc_attr($slug), esc_attr($value) );
	}
	else {
		printf( ' <input type="hidden" name="%s" id="%s" value="%s" /> <strong>%s</strong>', esc_attr($slug), esc_attr($slug), esc_attr($value), esc_html($value) );
	}
}
function wp4t_tm_application_form_choice( $slug, $choices ) {
	global $post;
	if ( isset( $_POST['first_name'] ) ) {
		echo ' <strong>' . esc_html($_POST[ $slug ]) . '</strong>';
	} else {
		printf( '<select name="%s" id="%s">', esc_attr($slug), esc_attr($slug) );
		foreach ( $choices as $choice ) {
			printf( '<option value="%s">%s</option>', esc_attr($choice), esc_html($choice) );
		}
		echo '</select>';
	}
}
function wp4t_member_application_settings( $action = '', $embedded = false ) {
	if ( ! $embedded ) {
		rsvpmaker_admin_heading('Toastmasters Dues Schedule and Application Form',__FUNCTION__);
		wpt_dues_navigation();
	}
	global $wpdb;
	if ( empty( $action ) ) {
		if ( $embedded ) {
			$action = admin_url( 'options-general.php?page=wp4toastmasters_settings&tab=application' );
		} else {
			$action = admin_url( 'options-general.php?page=wp4toastmasters_settings&tab=application' );
		}
	}
	$sql     = "SELECT ID FROM $wpdb->posts WHERE post_content LIKE '%tm_member_application%' AND post_status='publish'";
	$apppage = $wpdb->get_var( $sql );
	if ( isset( $_POST['ti_dues'] ) && wp_verify_nonce( isset( $_REQUEST[ RSVPMAKER_NONCE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ RSVPMAKER_NONCE_FIELD ] ) ) : '',RSVPMAKER_NONCE_ACTION) ) {
		update_option( 'club_name', sanitize_text_field(stripslashes( $_POST['club_name'] ) ));
		update_option( 'club_number', sanitize_text_field($_POST['club_number']) );
		update_option( 'club_city', sanitize_text_field(stripslashes( $_POST['club_city'] ) ) );
		update_option( 'ti_dues', array_map('sanitize_text_field',$_POST['ti_dues']) );
		update_option( 'club_dues', array_map('sanitize_text_field',$_POST['club_dues']) );
		$includes_renewal = array_fill( 0, 12, '0' );
		if ( isset( $_POST['includes_renewal'] ) && is_array( $_POST['includes_renewal'] ) ) {
			foreach ( $_POST['includes_renewal'] as $month_index => $value ) {
				$month_index = (int) $month_index;
				if ( $month_index >= 0 && $month_index < 12 ) {
					$includes_renewal[ $month_index ] = sanitize_text_field( $value );
				}
			}
		}
		update_option( 'includes_renewal', $includes_renewal );
		update_option( 'club_new_member_fee', sanitize_text_field($_POST['club_new_member_fee']) );
		update_option( 'tm_application_notifications', sanitize_text_field($_POST['tm_application_notifications']) );
		if(isset($_POST['ti_show_extended_dues']))
			update_option( 'ti_show_extended_dues', '1' );
		else
			update_option( 'ti_show_extended_dues', '0' );
		if(isset($_POST['tm_application_dues_message']))
			update_option( 'tm_application_dues_message', wp_kses($_POST['tm_application_dues_message'], dcarr_kses_form()) );
		if(isset($_POST['tm_application_titles']))
			update_option( 'tm_application_titles', $_POST['tm_application_titles'] );
		if ( isset( $_POST['rsvpmaker_stripe_pk'] ) ) {
			update_option( 'rsvpmaker_stripe_pk', sanitize_text_field($_POST['rsvpmaker_stripe_pk']) );
			update_option( 'rsvpmaker_stripe_sk', sanitize_text_field($_POST['rsvpmaker_stripe_sk']) );
			update_option( 'rsvpmaker_stripe_notify', sanitize_text_field($_POST['tm_application_notifications']) );
		}
		if ( isset( $_POST['addpage'] ) ) {
			$page['post_title']   = 'Application';
			$page['post_content'] = '<!-- wp:shortcode -->
	[tm_member_application]
    <!-- /wp:shortcode -->';
			$page['post_status']  = 'publish';
			$page['post_type']    = 'page';
			$apppage              = wp_insert_post( $page );
		}
	}
	$ti_dues = wp4t_get_ti_dues();
	$club_dues = get_option( 'club_dues' );
	if ( empty( $club_dues ) ) {
		$club_dues = array( '0', '0', '0', '0', '0', '0', '0', '0', '0', '0', '0', '0' );
	}
	$includes_renewal = get_option( 'includes_renewal' );
	if ( empty( $includes_renewal ) ) {
		$includes_renewal = array( '0', '0', '0', '0', '0', '0', '0', '0', '0', '0', '0', '0' );
		foreach($ti_dues as $i => $dues) {
			if($dues > 60)
				$includes_renewal[$i] = '1';
		}
	}
	if ( isset( $_GET['reset_renewal_page'] ) ) {
		delete_option( 'ti_dues_renewal_page' );
	}
	if ( isset( $_POST['ti_dues_renewal_page'] ) && wp_verify_nonce( isset( $_REQUEST[ RSVPMAKER_NONCE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ RSVPMAKER_NONCE_FIELD ] ) ) : '',RSVPMAKER_NONCE_ACTION) ) {
		if ( is_numeric( $_POST['ti_dues_renewal_page'] ) ) {
			update_option( 'ti_dues_renewal_page', $_POST['ti_dues_renewal_page'] );
		} elseif ( $_POST['ti_dues_renewal_page'] == 'create' ) {
			$renew                = $ti_dues[3] + $club_dues[3];
			$page['post_title']   = 'Dues Renewal';
			$page['post_name']    = 'renew';
			$page['post_content'] = '<!-- wp:wp4toastmasters/duesrenewal /-->';
			$page['post_status']  = 'publish';
			$page['post_type']    = 'page';
			$stripepage           = wp_insert_post( $page );
			update_option( 'ti_dues_renewal_page', $stripepage );
			printf( '<div class="notice notice-success"><p>%s <a href="%s">%s</a></p></div>', esc_html__('Dues Renewal page added:', 'rsvpmaker-for-toastmasters'), esc_url(admin_url( 'post.php?post=' . $stripepage . '&action=edit' )), esc_html__('Edit', 'rsvpmaker-for-toastmasters') );
		}
	}
	$notifications = get_option( 'tm_application_notifications' );
	$titles = get_option( 'tm_application_titles' );
	$club_name = get_option( 'club_name' );
	if ( empty( $club_name ) ) {
		$club_name = get_bloginfo( 'name' );
	}
	if(empty($titles))
		$titles = array();
	if ( empty( $notifications ) ) {
		$notifications = get_option( 'admin_email' );
	}
	$months = array( 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' );
	?>
<form action="<?php echo esc_attr($action); ?>" method="post">
<input type="hidden" name="active" value="settings" />
<?php if ( $embedded ) { ?>
<input type="hidden" name="tab" value="application" />
<?php } ?>
<p><strong>Club Name:</strong><br /><input type="text" name="club_name" value="<?php echo esc_attr( $club_name ); ?>" /> </p>
<p><strong>Club Number:</strong><br /><input type="text" name="club_number" value="<?php echo esc_attr(get_option( 'club_number' )); ?>" /> </p>
<p><strong>Club City:</strong><br /><input type="text" name="club_city" value="<?php echo esc_attr(get_option( 'club_city' )); ?>" /> </p>
<table>
<tr><th>Month</th><th>TI Dues</th><th>Club Dues</th><th>Includes Renewal</th></tr>
	<?php
	foreach ( $months as $i => $month ) {
		if(empty($includes_renewal[$i])) {
		if($i < 3 || $i > 8)
			$renewal = 'April 1';
		else
			$renewal = 'October 1';

		}
		else {
			if($i < 3 || $i > 8)
				$renewal = 'October 1, '.date("Y", (strtotime('April 1') + 6 * MONTH_IN_SECONDS) );
			else
				$renewal = 'April 1, '.date("Y", (strtotime('October 1') + 6 * MONTH_IN_SECONDS) );
		}
		?>
<tr><td><?php echo esc_html($month); ?></td><td><input type="text" name="ti_dues[<?php echo intval($i); ?>]" id="ti_dues<?php echo intval($i); ?>" value="<?php echo esc_attr($ti_dues[ $i ]); ?>"  /></td><td><input type="text" name="club_dues[<?php echo intval($i); ?>]" id="club_dues<?php echo intval($i); ?>" value="<?php echo esc_attr($club_dues[ $i ]); ?>"  /></td><td><input type="checkbox" name="includes_renewal[<?php echo intval($i); ?>]" id="includes_renewal<?php echo intval($i); ?>" value="1" <?php if(!empty($includes_renewal[$i])) echo checked( true, true, false ); ?> /> <?php echo esc_html($renewal); ?></td></tr>
		<?php
	}
	?>
</table>
<p><input type="checkbox" name="ti_show_extended_dues" id="ti_show_extended_dues" value="1" <?php if(get_option('ti_show_extended_dues')) echo checked( true, true, false ); ?>> Show extended dues option on form</p>
<p><strong>Club New Member Fee:</strong><br /><input type="text" name="club_new_member_fee" value="<?php echo esc_attr(get_option( 'club_new_member_fee' )); ?>" /> </p>
<p><strong>Renewal Fee:</strong><br>
<?php
if(isset($_POST['tm_renew6_type'])) {
	$type = sanitize_text_field($_POST['tm_renew6_type']);
	if($type == 'auto')
		$tm_6momthfee = sanitize_text_field($_POST['tm_renew6_auto']);
	else
		$tm_6momthfee = sanitize_text_field($_POST['tm_6monthfee']);
	update_option('tm_renew6_type',$type);
	update_option('tm_6monthfee',$tm_6momthfee);
	update_option("tm_renew12",sanitize_text_field($_POST["tm_renew12"]));
}
$tm_renew6_type = get_option('tm_renew6_type') ?>
<input type="radio" name="tm_renew6_type" value="auto" <?php if(empty($tm_renew6_type) || ($tm_renew6_type == 'auto') ) echo checked( true, true, false ) ?> ><input type="hidden" name="tm_renew6_auto" id="tm_renew6_auto" value=""> <?php esc_html_e('Set the six month renewal fee to', 'rsvpmaker-for-toastmasters'); ?> <strong><span id="renew6"></span></strong>, <?php esc_html_e('based on the schedule above.', 'rsvpmaker-for-toastmasters'); ?><br>
<input type="radio" name="tm_renew6_type" value="manual" <?php if($tm_renew6_type == 'manual') echo checked( true, true, false ) ?>> <?php esc_html_e('Set the six month renewal fee to', 'rsvpmaker-for-toastmasters'); ?> <input type="text" name="tm_6monthfee" value="<?php echo esc_attr(get_option("tm_6monthfee")) ?>" ><br>
<?php esc_html_e('Optional: Offer a one-year renewal with a fee of', 'rsvpmaker-for-toastmasters'); ?> <input type="text" name="tm_renew12" value="<?php echo esc_attr(get_option("tm_renew12")); ?>" >
</p>
<p><strong>Email Approval Notifications To:</strong><br /><input style="width: 90%" type="text" name="tm_application_notifications" value="<?php echo esc_attr($notifications); ?>" /><br />
Multiple email addresses may be entered, separated by a comma.</p>
	<?php
$wp4toastmasters_officer_titles = get_option( 'wp4toastmasters_officer_titles' );
if($wp4toastmasters_officer_titles)
{
	echo '<p>' . esc_html__('Notification by Title','rsvpmaker-for-toastmasters') . '</p>';
	foreach($wp4toastmasters_officer_titles as $title) {
		if(empty($title))
			continue;
		$checked = '';
		$email = toastmasters_officer_email_by_title( $title );
		if(!empty($titles)) {
			if(in_array($title,$titles))
			$checked = checked( true, true, false );
		}
		elseif(('Treasurer' == $title) || strpos($title,'Membership') || (__('Treasurer','rsvpmaker-for-toastmasters') == $title)  || strpos($title, esc_html__('Membership','rsvpmaker-for-toastmasters')) )
			$checked = checked( true, true, false );//defaults if this has not been set
		printf('<div><input type="checkbox" name="tm_application_titles[]" value="%s" %s>%s (%s)</div>', esc_attr($title), wp_kses($checked, dcarr_kses_form()), esc_html($title), esc_html($email));
	}	
}
if(isset($_POST['tm_application_dues_message']))
	{
		$tm_application_dues_message = wp_kses(stripslashes($_POST['tm_application_dues_message']), dcarr_kses_form());
		update_option('tm_application_dues_message',$tm_application_dues_message);
	}
else
	$tm_application_dues_message = wp_kses(get_option('tm_application_dues_message'), dcarr_kses_form());
printf('<p>%s<br><textarea name="tm_application_dues_message" class="mce">%s</textarea></p>', esc_html__('Message to applicant about dues payment (for example, instructions for paying by check)','rsvpmaker-for-toastmasters'), esc_textarea($tm_application_dues_message));
printf('<h2>%s</h2>', esc_html__('Online Payments Services','rsvpmaker-for-toastmasters'));
$chosen_gateway = get_rsvpmaker_payment_gateway ();
if(empty($chosen_gateway) || ('Cash or Custom' == $chosen_gateway))
	printf('<p>%s</p>', esc_html__('Not configured'));
else
	printf('<p>%s %s</p>', esc_html__('Configured to use','rsvpmaker-for-toastmasters'), esc_html($chosen_gateway));
printf('<p><a href="%s">%s</a></p>', esc_url(admin_url('options-general.php?page=rsvpmaker_settings')), esc_html__('Configure online payment service (Stripe or PayPal)','rsvpmaker-for-toastmasters'));
	$renew_page = get_option( 'ti_dues_renewal_page' );
	if ( $renew_page ) {
		printf( '<p><a href="%s">%s</a> %s</p>', esc_url(admin_url( 'post.php?post=' . intval($renew_page) . '&action=edit' )), esc_html__('Edit page', 'rsvpmaker-for-toastmasters'), esc_html__('with dues renewal button.', 'rsvpmaker-for-toastmasters') );
	} else {
		$sql     = $wpdb->prepare( "SELECT * FROM $wpdb->posts WHERE post_status='publish' AND post_content LIKE %s ORDER BY ID DESC", '%wp:wp4toastmasters/duesrenewal%' );
		$pages   = $wpdb->get_results( $sql );
		$create  = '<p><input type="radio" name="ti_dues_renewal_page" value="create" ' . checked( empty( $pages ), true, false ) . ' >';
		echo wp_kses($create , dcarr_kses_form());
		echo ' Create dues renewal page</p>';
		echo '<p><input type="radio" name="ti_dues_renewal_page" value="" > No thanks</p>';
		if ( $pages ) {
			foreach ( $pages as $index => $page ) {
				$checked = checked( $index == 0, true, false );
				printf( '<p><input type="radio" name="ti_dues_renewal_page" value="%d" %s > Existing page: %s</p>', intval($page->ID), wp_kses($checked , dcarr_kses_form()), esc_html($page->post_title) );
			}
		}
	}
	if ( empty( $apppage ) ) {
		printf( '<p><input type="checkbox" name="addpage" value="1" %s> Create a page where the application will be displayed.</p>', wp_kses(checked( true, true, false ) , dcarr_kses_form()) );
	} else {
		printf( '<p>%s <a target="_blank" href="%s">%s</a> %s <a target="_blank" href="%s">%s</a></p>', esc_html__('Application page:', 'rsvpmaker-for-toastmasters'), esc_url(get_permalink( $apppage )), esc_html__('View', 'rsvpmaker-for-toastmasters'), esc_html__('or', 'rsvpmaker-for-toastmasters'), esc_url(admin_url( 'post.php?action=edit&post=' . intval($apppage) )), esc_html__('Edit', 'rsvpmaker-for-toastmasters') );
	}
	submit_button();
	wp_nonce_field( RSVPMAKER_NONCE_ACTION, RSVPMAKER_NONCE_FIELD );
	?>
</form>
	<?php echo wp_kses(wp4t_club_fee_schedule() , dcarr_kses_form()); ?>
<p>To display this table on the website, use the shortcode [club_fee_schedule] as a placeholder in the text of a page or blog post.</p>
<script>
jQuery( document ).ready(
	function($) {
		var formatter = new Intl.NumberFormat('en-US', {
  style: 'currency',
  currency: 'USD',
});
		var renew = parseFloat($('#ti_dues3').val()) + parseFloat($('#club_dues3').val());
		$('#renew6').html(formatter.format(renew));
		$('#tm_renew6_auto').val(renew);
	}
);	
</script>
	<?php
}
function wp4t_verification_by_officer() {
	rsvpmaker_fix_timezone();
	ob_start();
	?>
<p><strong>Verification of Club Officer</strong></p>
<p>I confirm that a complete membership application, including the signatures of the new member and a club officer, is on file with the club and will be retained by the club.</p>
<p>By my signature below, I certify that this individual has joined the Toastmasters club identified. As a club, we will ensure that this member receives proper orientation and mentoring.</p>
<p>I acknowledge that my electronic signature on this document is legally equivalent to my handwritten signature.</p>
<p><label>Club officer’s signature</label> <?php wp4t_tm_application_form_field( 'officer_signature' ); ?> <br >
<label>Date</label> <?php wp4t_tm_application_form_field( 'officer_signature_date' ); ?>
</p>
<!-- /wp:paragraph -->
	<?php
	wp_nonce_field('officer_signature');
	return ob_get_clean();
}
function wp4t_check_application_payment( $app_id ) {
	global $wpdb;
	$money = $wpdb->prefix.'rsvpmaker_money';
	$row = $wpdb->get_row($wpdb->prepare("select * from {$wpdb->prefix}rsvpmaker_money WHERE description LIKE %s", 'Toastmasters Application ' . $app_id . '%' ));
	if($row)
	{
		if(empty($row->name)) {
			$name = get_post_meta( $app_id, 'first_name', true ) . ' ' . get_post_meta( $app_id, 'last_name', true );
			$sql = $wpdb->prepare("UPDATE $money SET name=%s WHERE id=%d", $name, $row->id);
			$wpdb->query($sql);
		}
		if($row->fee)
			return sprintf('<span style="color: green; font-weight: bold;">Paid: %s Fee: %s (%s)</span>',$row->amount,$row->fee,$row->status);
		else
			return sprintf('<span style="color: green; font-weight: bold;">Paid: %s (%s)</span>',$row->amount,$row->status);
	}
	$key      = 'tmapplication' . $app_id;
	$sql      = $wpdb->prepare("SELECT meta_value FROM %i WHERE meta_key=%s", $wpdb->postmeta, $key);
	$paid     = $wpdb->get_row( $sql );
	$sql      = $wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_content LIKE %s AND post_status=%s", '%tm_member_application%', 'publish');
	$app_page = $wpdb->get_var( $sql );
	$paylink  = '';
	if ( $app_page ) {
		$paylink = add_query_arg( 'paydues', $app_id, get_permalink( $app_page ) );
		$paylink = sprintf( ' Payment link: <a href="%s">%s</a>', $paylink, $paylink );
	}
	if ( $paid ) {
		return sprintf( '<strong>Paid online: %s</strong>', number_format( $paid->meta_value, 2 ) );
	} else {
			$email = strtolower( get_post_meta( $app_id, 'user_email', true ) );
		if ( ! empty( $email ) ) {
			$log = rsvpmaker_stripe_log_by_email( $email );
		}
		if ( empty( $log ) ) {
			return '<span style="color: red;">No online payment recorded.</span>' . $paylink;
		} else {
			return '<span style="color: red;">Possible payment matches:</span></p>' . $log . '<p>' . $paylink;
		}
	}
}
function wp4t_tm_note_format() {
	global $current_user;
	return '<p>Note: ' . stripslashes( $_POST['notes'] ) . ' <br /><small>(' . $current_user->user_email . ' ' . rsvpmaker_date( 'r' ) . ')</small></p>';
}
function wp4t_member_application_approval() {
rsvpmaker_admin_heading('Member Application Approval',__FUNCTION__);
	echo '<style>
label {
display: inline-block;
width: 150px;
}
</style>
';
printf( '<p>%s <a href="%s">%s</a> %s</p>', esc_html__('See also', 'rsvpmaker-for-toastmasters'), esc_url(admin_url('edit.php?post_type=tmminutes&page=toastmasters_member_votes')), esc_html__('Member Votes', 'rsvpmaker-for-toastmasters'), esc_html__('for voting in members.', 'rsvpmaker-for-toastmasters') );
	global $wpdb, $current_user;
	if ( isset( $_POST['officer_signature'] ) ) {
		if(!wp_verify_nonce( isset( $_REQUEST[ RSVPMAKER_NONCE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ RSVPMAKER_NONCE_FIELD ] ) ) : '',RSVPMAKER_NONCE_ACTION))
			wp_die('nonce error');
		$app_id                 = (int) $_POST['app'];
		$application            = get_post( $app_id );
		$verification           = wp4t_verification_by_officer();
		$notes                  = ( empty( $_POST['notes'] ) ) ? '' : wp4t_tm_note_format();
		$update['ID']           = $app_id;
		$update['post_content'] = $application->post_content . $verification . $notes;
		$return                 = wp_update_post( $update );
		update_post_meta( $app_id, 'officer_signature', $_POST['officer_signature'] );
		update_post_meta( $app_id, 'officer_signature_date', $_POST['officer_signature_date'] );
		$mail['subject']  = 'COMPLETED ' . $application->post_title;
		$mail['html']     = $update['post_content'];
		$mail['fromname'] = $current_user->display_name;
		$mail['from']     = $current_user->user_email;
		$notifications    = get_option( 'tm_application_notifications' );
		$titles = get_option('tm_application_titles');
		if(empty($titles))
			$titles = array();
		$n                = explode( ',', $notifications );
		foreach ( $n as $to ) {
			$mail['to'] = trim( $to );
			rsvpmailer( $mail );
			printf( '<p>%s %s</p>', esc_html__('Completed application emailed to', 'rsvpmaker-for-toastmasters'), esc_html($to) );
		}
		$mail['to'] = get_post_meta( $app_id, 'user_email', true );
		rsvpmailer( $mail );
		printf( '<p>%s %s</p>', esc_html__('Completed application emailed to', 'rsvpmaker-for-toastmasters'), esc_html($mail['to']) );
		$member_factory          = new Toastmasters_Member();
		$user['first_name']      = get_post_meta( $app_id, 'first_name', true );
		$user['last_name']       = get_post_meta( $app_id, 'last_name', true );
		$user['user_email']      = get_post_meta( $app_id, 'user_email', true );
		$user['home_phone']      = get_post_meta( $app_id, 'home_phone', true );
		$user['mobile_phone']    = get_post_meta( $app_id, 'mobile_phone', true );
		$user['toastmasters_id'] = get_post_meta( $app_id, 'toastmasters_id', true );
		$user['application_id'] = $app_id;
		$email_choice = get_post_meta($app_id,'club_email_choice',true);
		$member_factory->check( $user );
		$member_factory->show_prompts();
	} elseif ( ! empty( $_POST['notes'] ) ) {
		$app_id                 = (int) $_POST['app'];
		$application            = get_post( $app_id );
		$notes                  = wp4t_tm_note_format();
		$update['ID']           = $app_id;
		$update['post_content'] = $application->post_content . $notes;
		wp_update_post( $update );
	}
	if(isset($_POST['deletechecked'])) {
		if (!isset($_POST['delete_checked_nonce']) || !check_admin_referer('delete_checked_action', 'delete_checked_nonce')) { wp_die('Nonce verification failed'); }
		
		$delete = $_POST['deletechecked'];
		if(!empty($delete)) {
			foreach($delete as $id) {
				$application = get_post($id);
				if($application) {
					$result = $wpdb->delete($wpdb->posts, array('ID' => $id));
					printf('<p>%s: %s, %d, %s</p>', esc_html__('Application deleted', 'rsvpmaker-for-toastmasters'), esc_html($application->post_title), intval($id), esc_html( var_export($result,true) ) );
				}
			}
		}
	}
	if ( isset( $_POST['add_account'] ) ) {
		$app_id                  = (int) $_POST['add_account'];
		$member_factory          = new Toastmasters_Member();
		$user['first_name']      = get_post_meta( $app_id, 'first_name', true );
		$user['last_name']       = get_post_meta( $app_id, 'last_name', true );
		$user['user_email']      = get_post_meta( $app_id, 'user_email', true );
		$user['home_phone']      = get_post_meta( $app_id, 'home_phone', true );
		$user['mobile_phone']    = get_post_meta( $app_id, 'mobile_phone', true );
		$user['toastmasters_id'] = get_post_meta( $app_id, 'toastmasters_id', true );
		$user['application_id'] = $app_id;
		$member_factory->check( $user );
		$member_factory->show_prompts();
	}
	if ( isset( $_GET['app'] ) ) {
		$app_id = (int) $_GET['app'];
		echo '<div style="background-color: #fff; padding: 10px; margin: 10px; border: thin solid #000;">';
		printf( '<form action="%s" method="post"><input type="hidden" name="app" value="%d" />', esc_url(admin_url( 'admin.php?page=wp4t_member_application_approval' )), intval($_GET['app']) );
		// $vars['tracking'] = 'tmapplication'.$post_id;
		$approval = get_post_meta( $app_id, 'officer_signature', true );
		if ( $approval ) {
			printf( '<p>%s %s %s %s</p>', esc_html__('Approved by', 'rsvpmaker-for-toastmasters'), esc_html($approval), esc_html__('on', 'rsvpmaker-for-toastmasters'), esc_html(get_post_meta( $app_id, 'officer_signature_date', true )) );
			echo '<p>' . esc_html__('Notes', 'rsvpmaker-for-toastmasters') . '<br><textarea style="width: 100%;" name="notes"></textarea></p>';
			echo wp_kses(submit_button(), dcarr_kses_form());
		} else {
			printf( '<p>%s</p>', wp_kses(wp4t_check_application_payment( $app_id ) , dcarr_kses_form()) );
			echo wp_kses(wp4t_verification_by_officer() , dcarr_kses_form());
			echo '<p>' . esc_html__('Notes', 'rsvpmaker-for-toastmasters') . '<br><textarea style="width: 100%;" name="notes"></textarea></p>';
			echo wp_kses_post(submit_button( esc_html__('Approve', 'rsvpmaker-for-toastmasters') ));
		}
		wp_nonce_field( RSVPMAKER_NONCE_ACTION, RSVPMAKER_NONCE_FIELD );
		echo '</form>';
		echo '</div>';
		$application = get_post( $app_id );
		echo '<h2>' . esc_html($application->post_title) . '</h2>';
		echo wp_kses($application->post_content, dcarr_kses_form());
	}
	$emailopt = '';
	$emails   = array();
	$results  = $wpdb->get_results( 'SELECT * FROM ' . $wpdb->posts . ' JOIN ' . $wpdb->postmeta . ' on ' . $wpdb->posts . '.ID = ' . $wpdb->postmeta . '.post_id WHERE post_status="private" AND (post_type="tmapplication" OR post_type="tmminutes") AND post_modified > DATE_SUB(NOW(), INTERVAL 3 MONTH) AND meta_key="user_email" ORDER BY ID DESC ' );
	if ( $results ) {
		foreach ( $results as $row ) {
			$p = explode( ': ', $row->post_title );
			if ( empty( $p[1] ) ) {
				continue;
			}
			$name  = $p[1];
			$email = $row->meta_value;
			if ( in_array( $email, $emails ) ) {
				continue;
			}
			$emails[] = $email;
			$user     = get_user_by( 'email', $email );
			if ( $user ) {
				continue;
			}
			$emailopt .= sprintf( '<option value="%d">%s %s</option>', absint( $row->ID ), esc_html( $name ), esc_html( $email ) );
		}
	}
	$last    = '';
	//$results = $wpdb->get_results( 'SELECT ID, post_title, post_modified FROM ' . $wpdb->posts . ' WHERE post_status="private" AND (post_type="tmapplication" OR post_type="tmminutes") ORDER BY ID DESC' );
	if ( $results ) {
		if ( ! empty( $emailopt ) ) {
			printf( '<form method="post" action="%s"><p>%s <select name="add_account">%s</select> <button>%s</button></p>%s</form>', esc_url( admin_url( 'admin.php?page=wp4t_member_application_approval' ) ), esc_html__( 'Create user account for', 'rsvpmaker-for-toastmasters' ), wp_kses( $emailopt, dcarr_kses_form() ), esc_html__( 'Add', 'rsvpmaker-for-toastmasters' ), wp_kses(rsvpmaker_nonce('return') , dcarr_kses_form()) );
		}
		echo '<form action="' . esc_url(admin_url( 'admin.php?page=wp4t_member_application_approval' )) . '" method="post" style="border: thin solid #333; padding: 10px;">';
		foreach ( $results as $post ) {
			if ( $post->post_title == $last ) {
				continue;
			}
			$last     = $post->post_title;
			$verified = '';
			$approval = get_post_meta( $post->ID, 'officer_signature', true );
			$email = strtolower( get_post_meta( $post->ID, 'user_email', true ) );
			if ( $approval ) {
				$user_created = get_user_by('email', $email) ? esc_html__('User account created','rsvpmaker-for-toastmasters') : '<span style="color:red">' . esc_html__('No user account match for email','rsvpmaker-for-toastmasters') . '</span>';
				$verified = sprintf( '(%s %s, %s)', esc_html__('Approved', 'rsvpmaker-for-toastmasters'), esc_html(get_post_meta( $post->ID, 'officer_signature_date', true )), $user_created );
			} else {
				$verified = wp4t_check_application_payment( $post->ID );
			}
			//echo esc_html($log);
			printf( '<p><input type="checkbox" name="deletechecked[]" value="%d" /><a href="%s">%s</a> %s %s</p>', absint( $post->ID ), esc_url( admin_url( 'admin.php?page=wp4t_member_application_approval&app=' . $post->ID ) ), esc_html( $post->post_title ), esc_html( $post->post_modified ), wp_kses($verified , dcarr_kses_form()) );
		}
		wp_nonce_field('delete_checked_action', 'delete_checked_nonce');
		echo '<button>' . esc_html__( 'Delete Checked', 'rsvpmaker-for-toastmasters' ) . '</button></form>';
	}
}
function wp4t_member_application_upload() {
	if ( ! empty( $_POST ) && wp_verify_nonce( isset( $_REQUEST[ RSVPMAKER_NONCE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ RSVPMAKER_NONCE_FIELD ] ) ) : '',RSVPMAKER_NONCE_ACTION) ) {
		$upload_overrides = array(
			'test_form' => false,
		);
		$content          = '';
		foreach ( $_FILES as $file ) {
			if ( ! empty( $file[ tmp_name ] ) ) {
				$result = wp_handle_upload( $file, $upload_overrides );
				if ( $result['url'] ) {
					if ( strpos( $result['type'], 'png' ) || strpos( $result['type'], 'jpg' ) || strpos( $result['type'], 'gif' ) ) {
						$content .= sprintf( '<p><img src="%s" style="max-width: %s" /></p>', esc_url( $result['url'] ), '95%' );
					} else {
						$content .= sprintf( '<p><a target="_blank" href="%s">Application file</a></p>', esc_url( $result['url'] ) );
					}
				} else {
					echo '<p>' . esc_html__( 'Upload error', 'rsvpmaker-for-toastmasters' ) . '</p>';
				}
			}
		}
		if ( ! empty( $_POST['application3'] ) ) {
			$content .= sprintf( '<p><a target="_blank" href="%s">Application file (external link)</a></p>', esc_url( wp_unslash( $_POST['application3'] ) ) );
		}
		if ( ! empty( $content ) ) {
			$newpost['post_type']    = 'tmminutes';
			$newpost['post_status']  = 'private';
			$newpost['post_content'] = $content;
			$newpost['post_title']   = 'Membership Application: ' . sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) . ' ' . sanitize_text_field( wp_unslash( $_POST['last_name'] ) );
			$post_id                 = wp_insert_post( $newpost );
			add_post_meta( $post_id, 'first_name', sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) );
			add_post_meta( $post_id, 'last_name', sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) );
			add_post_meta( $post_id, 'user_email', sanitize_email( wp_unslash( $_POST['user_email'] ) ) );
			add_post_meta( $post_id, 'toastmasters_id', sanitize_text_field( wp_unslash( $_POST['toastmasters_id'] ) ) );
			printf( '<p><a href="%s">Application posted</a></p>', esc_url( admin_url( 'admin.php?page=wp4t_member_application_approval&app=' . $post_id ) ) );
			if ( ! empty( $_POST['approved'] ) ) {
				echo '<p>Marking approved</p>';
				global $current_user;
				update_post_meta( $post_id, 'officer_signature', get_user_meta( $current_user->ID, 'first_name', false ) . ' ' . get_user_meta( $current_user->ID, 'last_name', false ) );
				update_post_meta( $post_id, 'officer_signature_date', rsvpmaker_date( 'F j, Y' ) );
				$member_factory          = new Toastmasters_Member();
				$user['first_name']      = get_post_meta( $post_id, 'first_name', true );
				$user['last_name']       = get_post_meta( $post_id, 'last_name', true );
				$user['user_email']      = get_post_meta( $post_id, 'user_email', true );
				$user['toastmasters_id'] = get_post_meta( $post_id, 'toastmasters_id', true );
				$member_factory->check( $user );
				$member_factory->show_prompts();
			}
		}
	}
	?>
<style>
label {
	display: inline-block;
	width: 125px;
}
</style>
<h1>Member Application Manual Upload</h1>
<p>When you receive an application as a PDF or image file, you can upload it to be tracked along with applications submitted as HTML. Alternatively, you can provide a link to a file sharing service like Dropbox or Google Drive.</p>
<form action="<?php echo esc_url(admin_url( 'admin.php?page=wp4t_member_application_upload' )); ?>" method="post" enctype="multipart/form-data">
<p><label>First name:</label> <input type="text" name="first_name"></p>
<p><label>Last name:</label> <input type="text" name="last_name"></p>
<p><label>Email:</label> <input type="text" name="user_email"></p>
<p><label>Toastmasters ID:</label> <input type="text" name="toastmasters_id"> <br />(optional, if available)</p>
<p>File: <input type="file" name="application" id="application"></p>
<p>File: <input type="file" name="application2" id="application2"> <br />(2nd page, if captured separately)</p>
<p><label>Link:</label> <input type="text" name="application3" id="application3"></p>
<p><input type="checkbox" name="approved"> Mark approved (signed by current user, today's date)</p>
<p><input type="submit" value="Submit" name="submit"></p>
<?php wp_nonce_field( RSVPMAKER_NONCE_ACTION, RSVPMAKER_NONCE_FIELD ); ?>
</form>
	<?php
}
function wp4t_tm_application_menus() {
	add_menu_page( 'Review/Approve Applications', 'Review/Approve Applications', 'edit_users', 'wp4t_member_application_approval', 'wp4t_member_application_approval' );
}
add_action( 'admin_menu', 'wp4t_tm_application_menus' );
add_shortcode('wp4t_dues_renewal','wp4t_dues_renewal');
function wp4t_dues_renewal($atts) {
	global $current_user;
	$payprompt = '';
	$user_id = 0;
	$renew6 = get_option('tm_6monthfee');
	$renew12 = get_option("tm_renew12");
	if(empty($renew6))
	{
		$ti_dues             = get_option( 'ti_dues' );
		$club_dues           = get_option( 'club_dues' );
		$renew6 = $ti_dues[3] + $club_dues[3];
	}
	if(isset($atts['amount']) && !empty($atts['amount']))
		$vars['amount'] = wp4t_parse_amount( $atts['amount'] );
	elseif(isset($_GET['renew12']) && $renew12)
		$vars['amount'] = wp4t_parse_amount( $renew12 );
	elseif($renew6) {
		$vars['amount'] = wp4t_parse_amount( $renew6 );
	}
	else 
		return '<p>Dues not set</p>';
	if((is_user_logged_in() && wp4t_is_club_member()) || isset($_GET['user_id'])) {
		$user_id = 0;
		if(isset($_GET['user_id']))
		{
			$user_id = intval($_GET['user_id']);
			if(!$user_id)
				return '<p>Invalid user ID</p>';
		}
		else
			$user_id = $current_user->ID;
		$user = get_userdata($user_id);
		$vars['name']        = wp4t_get_member_name($user_id);
		$vars['email']       = $user->user_email;
		$vars['description']    = $vars['name'].' Dues Renewal ('.$user_id.')';
		$chosen_gateway = get_rsvpmaker_payment_gateway ();
		if ( ('Stripe' == $chosen_gateway ) || strpos($chosen_gateway,'Stripe') ) {
			$payprompt           = rsvpmaker_stripe_form( $vars );
		}
		if ( ('PayPal' == $chosen_gateway ) || strpos($chosen_gateway,'PayPal') ) {
			if(!empty($payprompt))
				$payprompt .= '<p>Or pay with PayPal</p>';
			$payprompt .= rsvpmaker_paypal_button( $vars['amount'], $rsvp_options['paypal_currency'], $vars['description'], array('tracking_key' => 'tm_application', 'tracking_value' => $post_id) );
		}
		$rdates = wpt_renewal_dates();
		$paid_until = wpt_member_paid_until($user_id);
		$month = rsvpmaker_date('m');
		$renewal_months = array('1','2','3','7','8','9');
		if(empty($paid_until) && in_array($month,$renewal_months))
			array_shift($rdates);
		elseif($paid_until == $rdates[0])
			array_shift($rdates);
		if(isset($_GET['renew12']))
			array_shift($rdates);
		update_user_meta($user_id,'tm_renew_until_'.get_current_blog_id(),array_shift($rdates));
	}
	$output = $payprompt;
	$output .= sprintf('<h3>%s: %s</h3>', esc_html__('Dues','rsvpmaker-for-toastmasters'),number_format($vars['amount'],2));
	if($user_id)
		$output .= sprintf('<h3>%s: %s</h3>', esc_html__('Selected Member','rsvpmaker-for-toastmasters'),$vars['name']);
	else {
		$login = wp_login_url( get_permalink() );
		$output .= '<p>'.__('<a href="'.$login.'">Login</a> or select your name from the member list','rsvpmaker-for-toastmasters').'</p>';
	}
	$r12 = ( $renew12 ) ? '<div><input type="checkbox" name="renew12" value="1" ' . checked( isset( $_GET['renew12'] ), true, false ) . '> ' . esc_html__( 'Option: renew for 12 months, not 6. Fee:', 'rsvpmaker-for-toastmasters' ) . ' $' . esc_html( $renew12 ) . '</div>' : '';
	$output .= sprintf('<form method="get" action="%s" >%s %s %s <button>%s</button></form>',get_permalink(), esc_html__('Paying Dues For','rsvpmaker-for-toastmasters'),wp4t_awe_user_dropdown('user_id',$user_id,true),$r12, esc_html__('Submit','rsvpmaker-for-toastmasters'));
	return $output;
}
function wp4t_tm_application_form_radio( $slug, $choices ) {
	global $post;
	$default = true;
	if ( isset( $_POST['first_name'] ) ) {
		$posted = sanitize_text_field($_POST[$slug]);
		foreach ( $choices as $value => $choice ) {
			$checked = wp4t_tm_application_checked_display($value == $posted);
			echo ' ' . wp_kses($checked , dcarr_kses_form()) . ' ' . esc_html($choice) . ' ';
		}	
	}
	else {
		foreach ( $choices as $value => $choice ) {
			$ch = checked( $default, true, false );
			$default = false;
			printf( ' <input type="radio" name="%s" value="%s" %s>	%s ', esc_attr($slug), esc_attr($value), wp_kses($ch , dcarr_kses_form()), esc_html($choice) );
		}	
	}
}
function wp4t_tm_application_checked_display($is_checked) {
	if($is_checked)
		return '&#11044;';
	else
		return '&#9675;';
}