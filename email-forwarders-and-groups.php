<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action('rsvpmaker_autoreply','wpt_email_handler_automation',15,7);
add_action('admin_menu','wpt_email_menu');
function wpt_email_menu () {
    add_menu_page( esc_html__('Toastmasters Email Tools', 'rsvpmaker-for-toastmasters' ), esc_html__( 'TM Email', 'rsvpmaker-for-toastmasters' ), 'read', 'wpt_email_handler_page', 'wpt_email_handler_page', 'https://toastmost.org/click16.png', '2.03' );
    //submenus were edit_users
    add_submenu_page('wpt_email_handler_page', esc_html__('Email Lists', 'rsvpmaker-for-toastmasters'), esc_html__('Email Lists', 'rsvpmaker-for-toastmasters'), 'manage_options', 'wpt_email_handler_club_email_list', 'wpt_email_handler_club_email_list');  
    add_submenu_page('wpt_email_handler_page', esc_html__('Email Forwarding', 'rsvpmaker-for-toastmasters'), esc_html__('Email Forwarding', 'rsvpmaker-for-toastmasters'), 'manage_options', 'wpt_email_handler_forwarders', 'wpt_email_handler_forwarders');
    add_submenu_page('wpt_email_handler_page', esc_html__('Find a Club Autoresponder / Notifications Forwarding', 'rsvpmaker-for-toastmasters'), esc_html__('Find a Club Autoresponder / Notifications Forwarding', 'rsvpmaker-for-toastmasters'), 'manage_options', 'wpt_findaclub', 'wpt_findaclub');    
    add_submenu_page('wpt_email_handler_page', esc_html__('Member Email Check', 'rsvpmaker-for-toastmasters'), esc_html__('Member Email Check', 'rsvpmaker-for-toastmasters'), 'manage_options', 'wpt_member_email_check', 'wpt_member_email_check');
}
function wpt_email_handler_page () {
    echo '<h1>' . esc_html__('Toastmasters Email Forwarders, Groups & Tools', 'rsvpmaker-for-toastmasters') . '</h1>';
    if(function_exists('rsvpmaker_process_forwarders_update')) {
        echo '<div class="notice notice-info"><p>' . esc_html__('Forwarder processing is delegated to RSVPMaker core logic on this site.', 'rsvpmaker-for-toastmasters') . '</p></div>';
    }
    else {
        echo '<div class="notice notice-warning"><p>' . esc_html__('Forwarder processing is running in Toastmasters fallback mode because this site\'s RSVPMaker version does not yet include the shared core forwarder module.', 'rsvpmaker-for-toastmasters') . '</p></div>';
    }
    $status = wp4t_rsvpmaker_relay_bot_check();
    printf('<div style="float: right; width: 250px; margin-left: 25px; margin-right: 25px; padding: 5px; border: thin solid gray"><h3>%s</h3>%s</div>', esc_html__('Service Status', 'rsvpmaker-for-toastmasters'), wp_kses($status, dcarr_kses_form()));
    $slug_ids = wp4t_get_officer_slug_ids();
    $forwarder_info = '';
    if(!empty($slug_ids)) {
        $forwarder_info = '<p>' . esc_html__('Configured officer forwarding addresses include:', 'rsvpmaker-for-toastmasters');
        foreach($slug_ids as $slug => $id) {
            $f = wpt_format_email_forwarder($slug);
            $forwarder_info .= sprintf('<br /><a href="mailto:%s" target="_blank">%s</a>', esc_attr($f), esc_html($f));
        }
        $forwarder_info .= '</p>';
    }
    if(current_user_can('manage_options')) {
        printf('<p>You can configure a variety of forwarding addresses such as <strong>%s</strong> to foward to the club president and mailing lists such as <strong>%s</strong> for discussion between club members and <strong>%s</strong> for discussions between officers.</p>', esc_html(wpt_format_email_forwarder('president')), esc_html(wpt_format_email_forwarder('')), esc_html(wpt_format_email_forwarder('officers')));
        printf('<p>Use <strong>%s</strong> as a general address that forwards to one or more officers, with specific forwarding rules for Base Camp notifications. Optionally, you can also set up an auto-reply that will go to prospective members who have filled out the contact form on the toastmasters.org Find a Club page. (<a href="%s">configure</a>)</p>', esc_html(wpt_format_email_forwarder('info')), esc_url(admin_url('admin.php?page=wpt_findaclub')));
        echo '<h2>' . esc_html__('Forwarding Addresses', 'rsvpmaker-for-toastmasters') . '</h2>';
        if(empty($slug_ids)) {
            printf('<p>Set your officers list on the <a href="%s">Toastmasters settings page</a> to enable forwarding by officer title/abbreviation.</p>', esc_url(admin_url('options-general.php?page=wp4toastmasters_settings')));
        }
        else {
            echo wp_kses($forwarder_info, dcarr_kses_form());
            printf('<p>See the <a href="%s">Toastmasters settings page</a> to edit this list.</p>', esc_url(admin_url('options-general.php?page=wp4toastmasters_settings')));
        }
        printf('<p>You can configure <a href="%s">custom forwarding addresses</a> for other club purposes.</p>', esc_url(admin_url('admin.php?page=wpt_email_handler_forwarders')));
        echo '<h2>' . esc_html__('Mailing Lists', 'rsvpmaker-for-toastmasters') . '</h2>';
        printf('<p>Member and officer email lists can be set to distribute messages from any member of the list to every other member of the list (<a href="%s">configure</a>).</p>', esc_url(admin_url('wpt_email_handler_club_email_list')));
        $member_status = empty(get_option('member_distribution_list')) ? 'OFF' : 'ON';
        $officer_status = empty(get_option('officer_distribution_list')) ? 'OFF' : 'ON';
        printf('<p>Status: member list %s officer list %s</p>', esc_html($member_status), esc_html($officer_status));
        echo '<h2>' . esc_html__('Using your own domain', 'rsvpmaker-for-toastmasters') . '</h2>';
        if(wpt_is_own_domain()) {
            echo '<p>' . wp_kses(__('If this site is <strong>not</strong> hosted as part of the Toastmost service, the site administrator must configure a default email forwarder to send messages not associated with any other mailbox to an account the server is configured to check. Contact david@toastmost.org for assistance as this feature is not completely documented yet.', 'rsvpmaker-for-toastmasters'), dcarr_kses_form()) . '</p>';
        }
        else {
            echo '<p>' . esc_html__('If you register your own domain to use with this website, you can use email addresses such as members@clubawesome.org (without the prefix).', 'rsvpmaker-for-toastmasters') . '</p>';
        }
    
        if(!is_multisite() || 1 == get_current_blog_id())
        {
            printf('<h2>%s</h2><p>To make this work, you must create an email account on the web server that will act as the "bot" for these automated functions. Record the username, password, and other parameters in the bot section of the <a href="%s">Group Email tab of RSVPMaker Settings</a>.</p>', esc_html__('Configuration', 'rsvpmaker-for-toastmasters'), esc_url(admin_url('options-general.php?page=rsvpmaker-admin.php')));
            echo "<p>" . esc_html__("Configure the default email forwarder on the server to send all messages that don't match another account or alias on the server to the bot email account. By default, many web hosts have the default set to discard any message that does not match a hard-coded email address or alias.", 'rsvpmaker-for-toastmasters') . "</p>";
        }    
    }
    else { // viewable by all members
        $active = get_option( 'rsvpmaker_discussion_active' );
        if($active) {
            $m = wpt_format_email_forwarder('members');
            printf('<p>You can send a message for distribution to all other members by writing to <a href="mailto:%s">%s</a>.</p>', esc_attr($m), esc_html($m));
            echo '<p>' . esc_html__('Please limit use of this list to club business.', 'rsvpmaker-for-toastmasters') . '</p>';    
        }
        else {
            echo '<p><strong>' . esc_html__('Member email list currently not active on this site.', 'rsvpmaker-for-toastmasters') . '</strong></p>';
        }
        echo wp_kses($forwarder_info, dcarr_kses_form());
    }
}

add_action('rsvpmaker_postmark_autoreply','wpt_postmark_autoreply',10,3);

function wpt_postmark_autoreply($emailObj, $blog_id, $from) {
    if(strpos($emailObj->Subject,'prospective member'))
    {
        $parts = preg_split("/<img[^>]*>/", $emailObj->HtmlBody);
        $pattern = '/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}(?:\.[a-zA-Z]{2,})?/';
        if(preg_match($pattern,$parts[1],$match))
        {
            $contact = $match[0];
        }
    }
}

function wpt_email_handler_automation($qpost, $to, $from, $toaddress, $fromname, $toarray, $ccarray) {
    update_blog_option(1,'wpt_email_handler', $to);
    echo '<h1>' . esc_html__('wpt_email_handler_automation triggered', 'rsvpmaker-for-toastmasters') . '</h1>';
    $toline = 'Forwarded message, originally <strong>To:</strong> ';
    foreach($toarray as $address)
        $toline .= esc_html($address->mailbox . '@' . $address->host . ' ');
    if(!empty($ccarray))
    {
        $toline .= '<strong>CC:</strong> ';
        foreach($ccarray as $address)
            $toline .= esc_html($address->mailbox . '@' . $address->host . ' ');    
    }
    preg_match_all('/[a-zA-Z_\-\.]+@[a-zA-Z_\-]+?\.[a-zA-Z_\-]{2,3}/',$qpost["post_content"],$fcmatches);
    $qpost['post_content'] .= "\n<p>$toline</p>";
    $output = sprintf("<p>%s %s %s %s</p>", esc_html($to), esc_html($from), esc_html($fromname), esc_html($qpost['post_title']));
    $hosts = wpt_get_hosts();
    $subdomains = wpt_get_subdomains();
    if(empty($ccarray))
        $addresses = $toarray;
    else
        $addresses = array_merge($toarray, $ccarray);
    $noreply = (is_multisite()) ? 'noreply@'.$hosts[0] : 'noreply@'.$hosts[1];
    $mail['from'] = $noreply;
    $output .= "<p>addresses: " . esc_html(var_export($addresses, true)) . "</p>";
    $ffemails = (is_multisite()) ? get_blog_option(1,'findclub_emails') : get_option('findclub_emails');
    foreach($addresses as $address) {
        if($address->mailbox == 'noreply')
            continue;
        $forwarder = strtolower($address->mailbox.'@'.$address->host);
        $qpost['forwarded_from'] = $forwarder;
        $subdomain = '';
        if(!in_array($address->host,$hosts)) {
            $output .= sprintf('<p>%s not in hosts list</p>', esc_html($forwarder));
            continue;
        }
        if(is_multisite()) {
            $blog_id = array_search($address->host,$hosts);
            if($blog_id) {
                $slug = $address->mailbox;
            } else {
                $parts = explode('-',$address->mailbox);
                $subdomain = $parts[0];
                if(sizeof($parts) > 1)
                    $slug = $parts[1];
                elseif(in_array($subdomain,$subdomains))
                    $slug = 'members';
                else
                    $slug = $address->mailbox;
                $blog_id = array_search($subdomain,$subdomains);
                if(!$blog_id && $address->host == $hosts[0])
                    $blog_id = 1;
            }
        }
        else {
            $blog_id = 1;
            $slug = $address->mailbox;
        }
        if(!$blog_id)
            continue;
        $sent = false;
        $output .= sprintf('<p>%s@%s blog_id %d router %s </p>', esc_html($address->mailbox), esc_html($address->host), (int)$blog_id, esc_html($slug));
        if($ffemails && is_array($ffemails))
            $finda_id = array_search($forwarder,$ffemails);
        else
            $finda_id = 0;
        if(!empty($finda_id)) {
            if($finda_id && strpos($from,'google.com') && strpos($qpost['post_title'],'Forward'))
            {
                foreach($fcmatches[0] as $email) {
                    if(strpos($email,'google') || strpos($email,'findaclub'))
                        continue;
                    $contact = $email;
                }
                $hosts = wpt_get_hosts();
                $mail['fromname'] = (is_multisite()) ? get_option('blogname',true) : get_blog_option($blog_id,'blogname',true);
                $mail['html'] = '<p>Your website\'s Find-a-Club bot is forwarding this Google confirmation message back to you, allowing you to approve it yourself.</p>'."\n".$qpost['post_content'].'<p>forwarder:'.$forwarder.' blog id '.$blog_id.'</p>';
                $mail['to'] = $contact;
                $mail['subject'] = 'Verify gmail forwarding for '.$to;
                rsvpmailer($mail);
                $output .= sprintf("<p>Forward %s gmail forwarding confirmation</p>", esc_html($forwarder));
                continue;
            }
            if(strpos($qpost['post_title'],'prospective member'))
            {
                $blog_id = $finda_id;
                foreach($fcmatches[0] as $email) {
                    if(strpos($email,'toastmasters.org') || strpos($email,'@toastmost.org') || (strcasecmp($email, $forwarder) == 0))
                        continue;
                    $contact = $email;
                }
                wpt_email_handler_autoresponder ($contact, $from, $blog_id,'line 616');
                $output .= sprintf('<p>autoresponder %s for %s, contact %s</p>', esc_html($finda_id), esc_html($forwarder), esc_html($contact));
                $sent = true;
            }
    
            $blog_id = $finda_id;
            $forward_by_id = ($blog_id == 1)  ? get_option('wpt_forward_general') : get_blog_option($blog_id,'wpt_forward_general');
            $basecamp = ($blog_id == 1) ? get_option('wpt_forward_basecamp') : get_blog_option($blog_id,'wpt_forward_basecamp');
           
            if(is_array($basecamp) && (strcasecmp($from,'BaseCamp@toastmasters.org') == 0) ) {
                $mail['html'] = $qpost['post_content'];
                $mail['subject'] = $qpost['post_title'];
                $mail['from'] = $from;
                $mail['fromname'] = (empty($fromname)) ? $from : $fromname;
                foreach($basecamp as $fto) {
                    $mail['to'] = $fto;
                    rsvpmailer($mail);
                }
                $output .= sprintf('<p>forarded %s basecamp message to %s</p>', esc_html($forwarder), esc_html(var_export($fto,true)));
                continue;
            }
            if(is_array($forward_by_id)) {
                $output .= sprintf('<p><strong>forward by id %s %s</strong></p>', esc_html($forwarder), esc_html(var_export($forward_by_id,true)));
                wpt_email_handler_qemail($qpost, $forward_by_id, $from, $fromname, $blog_id);
                $sent = true;
            }
            continue;
        }
        $unsubscribed = get_option('rsvpmail_unsubscribed');
        if(empty($unsubscribed))
            $unsubscribed = array();
        if($blog_id && is_multisite()){
            $club_unsub = get_blog_option($blog_id,'rsvpmail_unsubscribed');
            if($club_unsub && is_array($club_unsub))
            {
                $unsubscribed = array_unique(array_merge($unsubscribed,$club_unsub));
            }
        }
        if($slug == 'members') {
            $on = (int) (is_multisite() && $blog_id) ? get_blog_option($blog_id,'member_distribution_list', true) : get_option('member_distribution_list', true);
            if(!$on)
                continue;
            $listvars = (is_multisite() && $blog_id) ? get_blog_option($blog_id,'member_distribution_list_vars') : get_option('member_distribution_list_vars');
            $recipients = wp4t_get_club_member_emails($blog_id);
            $recipients = wpt_remove_unsubscribed($recipients, $unsubscribed);
            if(!empty($listvars['additional']))
            foreach($listvars['additional'] as $email) {
                if(!in_array($email,$unsubscribed))
                    $recipients[] = $email;
            }
            if((!in_array($from,$recipients) && !in_array($from,$listvars['whitelist'])) || in_array($from,$listvars['blocked']) ) {
                $output .= sprintf('<p>Blocked: %s</p>', esc_html($from));
                wpt_email_handler_qemail_blocked($qpost, $from, $forwarder, $blog_id);
                continue;
            }
            $qpost['post_title'] = '['.$slug.'] '.$qpost['post_title'];
            $output .= sprintf('<p><strong>members list %s</strong> to %s</p>', esc_html($forwarder), esc_html(var_export($recipients,true)));
            wpt_email_handler_qemail($qpost, $recipients, $from, $fromname, $blog_id);
            $recipients = array();
            $sent = true;
        }
        if('officers' == $slug) {
            $on = (int) (is_multisite()) ? get_blog_option($blog_id,'officer_distribution_list') : get_option('officer_distribution_list');
            if(!$on)
                continue;
            $listvars = (is_multisite() && $blog_id) ? get_blog_option($blog_id,'officer_distribution_list_vars') : get_option('officer_distribution_list_vars');
            $officers = (is_multisite() && $blog_id) ? get_blog_option($blog_id,'wp4toastmasters_officer_ids') : get_option('wp4toastmasters_officer_ids');
            if($officers && is_array($officers)) {
                foreach($officers as $id) {
                    $member = get_userdata($id);
                    if($member) {
                        $email = strtolower($member->user_email);
                        if(!in_array($email,$unsubscribed))
                            $recipients[] = $email;
                    }
                }
            if(!empty($listvars['additional']))
            foreach($listvars['additional'] as $email) {
                if(!in_array($email,$unsubscribed))
                    $recipients[] = $email;
            }
            if((!in_array($from,$recipients) && !in_array($from,$listvars['whitelist'])) || in_array($from,$listvars['blocked']) ) {
                wpt_email_handler_qemail_blocked($qpost, $from, $forwarder);
                $output .= sprintf('<p>Blocked: %s</p>', esc_html($from));
                continue;
            }
            $slug = str_replace('@toastmost.org','',$forwarder);
            $qpost['post_title'] = '['.$slug.'] '.$qpost['post_title'];
            $recipients = wpt_remove_unsubscribed($recipients, $unsubscribed);
            $output .= sprintf('<p><strong>officers list %s</strong> to %s</p>', esc_html($forwarder), esc_html(var_export($recipients,true)));
            $output .= wpt_email_handler_bcc($qpost, $recipients, $from, $fromname, $blog_id, $forwarder.' email list', $noreply);
            $recipients = array();
            $sent = true;
            }
            continue;
        }
        $slug_ids = wp4t_get_officer_slug_ids($blog_id);
        if(!empty($slug_ids[$slug]))
        {
            foreach($slug_ids[$slug] as $user_id) {
                if($user_id) {
                    $officer = get_userdata($user_id);
                    $recipients[] = $officer->user_email;
                }
            }
            $output .= sprintf("<p>Officer recipients for %s %s</p>", esc_html($forwarder), esc_html(var_export($recipients,true)));
        }
        if(!empty($recipients)) {
            $recipients = array_unique($recipients);
            $output .= sprintf('<p><strong>forward by title %s %s</strong></p>', esc_html($forwarder), esc_html(var_export($recipients,true)));
            $recipients = wpt_remove_unsubscribed($recipients, $unsubscribed);
            wpt_email_handler_qemail($qpost, $recipients, $from, $fromname, $blog_id);
            $recipients = array();
            $sent = true;
        }
        $custom_forwarders = (is_multisite()) ? get_blog_option($blog_id,'custom_forwarders') : get_option('custom_forwarders');
        if(!empty($custom_forwarders[$forwarder]))
        {
            $qpost['post_content'] = "<p>Forwarded from $forwarder</p>\n".$qpost['post_content'];
            $recipients = $custom_forwarders[$forwarder];
            $output .= sprintf('<p><strong>custom forwarder for %s</strong> %s</p>', esc_html($forwarder), esc_html(var_export($recipients,true)));
            wpt_email_handler_qemail($qpost, $recipients, $from, $fromname, $blog_id);
            $recipients = array();
            $sent = true;
        }
        if(!$sent) {
            $output .= 'do action hook';
            ob_start();
            do_action('wpt_email_handler_automation_default',$qpost, $forwarder, $from, $fromname, $slug);
            $output .= ob_get_clean();
            $forwarder = wpt_format_email_forwarder('default',$blog_id);
            $output .= "<p>Check for default mailbox</p>";
            if(!empty($custom_forwarders[$forwarder]))
            {
                $qpost['post_content'] = "<p>Forwarded from $forwarder</p>\n".$qpost['post_content'];
                $recipients = $custom_forwarders[$forwarder];
                $output .= sprintf('<p><strong>default forwarder for %s</strong> %s</p>', esc_html($forwarder), esc_html(var_export($recipients,true)));
                wpt_email_handler_qemail($qpost, $recipients, $from, $fromname, $blog_id);
                $recipients = array();
                $sent = true;
            }
        }
    }
    echo wp_kses($output, dcarr_kses_form());
    do_action('wpt_email_handler_automation_debug',$output);
}

function wpt_email_handler_qemail_blocked ($qpost, $from, $forwarder) {
    $rmail['subject'] = 'BLOCKED '.$qpost['post_title'];
    $rmail['to'] = $from;
    $rmail['html'] = '<p>'.$from .' is not authorized to send to the '.$forwarder." email list.</p>\n<p>Authorized senders include email addresses associated with member accounts, as well as addresses whitelisted by a club website administrator on the TM Administration -> wpt_email_handler Club Email screen.</p>";
    $rmail['from'] = get_option('admin_email');
    $rmail['fromname'] = get_option('blogname');
    rsvpmailer($rmail);    
}

function wpt_email_handler_qemail ($qpost, $recipients, $from, $fromname = '', $blog_id = 0) {
    $mail['from'] = $from;
    $mail['fromname'] = $fromname;
    $mail['subject'] = $qpost['post_title'];
    $mail['html'] = $qpost['post_content'];
    return rsvpmaker_qemail ($mail, $recipients);
}

function wpt_email_handler_bcc ($qpost, $recipients, $from, $fromname = '', $blog_id = 0, $forwarder_label = '', $noreply = '') {
    if (($key = array_search($from, $recipients)) !== false) {
        unset($recipients[$key]);
    }
    if(!empty($qpost['forwarded_from']))
        $qpost['post_content'] .= sprintf("\n<p>Forwarded from %s <a href=\"mailto:%s?subject=Re: %s\">reply to list</a></p>", esc_html($qpost['forwarded_from']), esc_attr($qpost['forwarded_from']), esc_attr($qpost['post_title']));
    $mail['from'] = $from;
    $mail['fromname'] = $fromname;
    $mail['bcc'] = $recipients;
    $mail['to'] = $noreply;
    $mail['subject'] = $qpost['post_title'];
    $mail['html'] = $qpost['post_content'];
    $mail['result'] = rsvpmailer($mail);
    return var_export($mail, true);
}

function wpt_email_handler_autoresponder ($email, $from, $blog_id = 1,$function = '') {
    global $wpdb, $autoreplyto;
    if(empty($email))
        return;
    if(!empty($autoreplyto) && is_array($autoreplyto) && in_array($email,$autoreplyto))
        return;
    $ffpage = ($blog_id == 1) ? get_option('findafriend_page') : get_blog_option($blog_id,'findafriend_page');
    if($ffpage)
        $messagepost = ($blog_id == 1) ? get_post($ffpage) : get_blog_post($blog_id, $ffpage);
    if(empty($messagepost)) {
        return;
    }
    $mail['subject'] = $messagepost->post_title;
    $mail['html'] = $messagepost->post_content;
    if($function)
        $mail['html'] .= '<p>Function '.esc_html($function).'</p>';
    $mail['from'] = ($blog_id == 1) ? get_option('findafriend_email') : get_blog_option($blog_id,'findafriend_email');
    $mail['to'] = $email;
    rsvpmailer($mail);
    $autoreplyto[] = $email;
    $mail2 = $mail;
    $mail2['to'] = (is_multisite()) ? get_blog_option($blog_id,'admin_email') : get_option('admin_email');
    $mail2['subject'] = "autoreply sent to $email: ".$mail['subject'];
    $mail2['html'] .= "<p>Email: $email</p>";
    rsvpmailer($mail2);
    add_post_meta($messagepost->ID,'club_leads',$email.' '.date('r'));
    return $mail;
}

function wpt_findaclub () {
    rsvpmaker_admin_heading(__('Find a Club / General Notifications Setup','rsvpmaker-for-toastmasters'),__FUNCTION__);
    global $wpdb, $current_user;
    $blog_id = get_current_blog_id();
    $server_name = isset($_SERVER['SERVER_NAME']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_NAME'])) : '';
    $parts = explode('.', $server_name);
    $botemail = $parts[0].'-info@toastmost.org';
    $ordomain = (strpos($server_name,'toastmost.org')) ? '' : ' or info@'.$server_name;
    $ffemails = ($blog_id == 1) ? get_option('findclub_emails') : get_blog_option(1,'findclub_emails');
    if(!is_array($ffemails))
        $ffemails = array();
    $forward = get_option('wpt_forward_general');
    $basecamp = get_option('wpt_forward_basecamp');
    $o = '<option value="0">Not Set</option><option value="new">Create Message</option>';
    if(isset($_POST['ffemail'])) {
        $ffemail = sanitize_text_field(wp_unslash($_POST['ffemail']));
        if(!empty($_POST['bot']))
            $ffemail = $botemail;
        if(empty($ffemail))
            unset($ffemails[$blog_id]);
        else{
            printf('<div class="notice notice-success"><p>%s</p></div>', sprintf(esc_html__('Added %s', 'rsvpmaker-for-toastmasters'), esc_html($ffemail)));
            $ffemails[$blog_id] = $ffemail;
        }
        if(is_multisite())
            update_blog_option(1,'findclub_emails',$ffemails);
        else
            update_option('findclub_emails',$ffemails);
        if(empty($_POST['forward'])) {
            delete_option('wpt_forward_general');
            $forward = array();
        } 
        else {
            $emails = wpt_email_list_to_array(sanitize_textarea_field(wp_unslash($_POST['forward'])));
            $forward = array_splice($emails,0,5);
            update_option('wpt_forward_general',$forward);
        }
        if(empty($_POST['basecamp'])) {
            delete_option('wpt_forward_basecamp');
            $basecamp = array();
        }
        else {
            $emails = wpt_email_list_to_array(sanitize_textarea_field(wp_unslash($_POST['basecamp'])));
            $basecamp = array_splice($emails,0,5);
            update_option('wpt_forward_basecamp',$basecamp);
        }
        update_option('findafriend_email',$ffemail);
        $ffpage = isset($_POST['ffpage']) ? sanitize_text_field(wp_unslash($_POST['ffpage'])) : 0;
        if(!is_numeric($ffpage))
            $ffpage = 0;
        if(isset($_POST['ffpage']) && $_POST['ffpage'] == 'new') {
            $ffpage = 0;
            $content = sprintf('<!-- wp:paragraph -->
            <p>Learn more about our club at <a href="https://%s">%s</a></p>
            <!-- /wp:paragraph -->', $server_name, $server_name);
            $content = rsvpmailer_default_block_template_wrapper($content);
            $ffpage = wp_insert_post( array('post_author' => $current_user->ID, 'post_status' => 'publish','post_type' => 'rsvpemail','post_title' => 'Thank you for your interest in '.get_option('blogname'), 'post_content' => $content) );
        }
        if($ffpage)
            update_option('findafriend_page',$ffpage);
        else
            delete_option('findafriend_page');
        printf('<p>%s %d</p>', esc_html__('forwarding page', 'rsvpmaker-for-toastmasters'), (int)$ffpage);
    }
    else {
        $ffemail = get_option('findafriend_email');
        $ffpage = get_option('findafriend_page');
    }
    $results = $wpdb->get_results("SELECT * FROM $wpdb->posts WHERE post_type='rsvpemail' AND post_status='publish' ORDER BY post_title");
    foreach($results as $row)
    {
        $s = selected( $row->ID == $ffpage, true, false );
        $o .= sprintf('<option value="%d" %s>%s</option>', (int)$row->ID, $s, esc_html($row->post_title));
    }
    $botchecked = ($ffemail == $botemail); 
?>
<form action="<?php echo esc_url(admin_url('admin.php?page=wpt_findaclub')); ?>" method="post">
<p><input type="radio" name="bot" value="1" <?php checked($botchecked, true); ?> >  I will register <?php echo esc_html($botemail . $ordomain); ?> as the club's email address in Club Central</p>
<p><input type="radio" name="bot" value="0" <?php checked($botchecked, false); ?> > I have set up forwarding to findaclub@toastmost.org from this address:<br />
<input type="text" name="ffemail" value="<?php if(!$botchecked) echo esc_attr($ffemail); ?>" />
<br /><em>Example: myclub@gmail.com (<a href="https://www.wp4toastmasters.com/2021/01/05/use-the-toastmost-find-a-club-email-bot-with-gmail/" target="_blank">GMail setup example</a>)</em></p>
<p>Automatic response content:<br /><select name="ffpage"><?php echo wp_kses($o, dcarr_kses_form()); ?></select>
<?php
if($ffpage) {
    $post = get_post($ffpage);
    if(isset($post->post_title))
        printf('<p>Edit Message: <a href="%s&post=%d">%s</a></p>', esc_url(admin_url('post.php?&action=edit')), (int)$ffpage, esc_html($post->post_title));
}
?>
</p>
<p>
General forwarding (limit 5 email addresses) <br />
<textarea name="forward" rows="2" cols="60"><?php if(is_array($forward)) echo esc_textarea(implode(', ',$forward)); ?></textarea>
<br /><em>Intended for use with <?php echo esc_html($botemail); ?>. Separate emails with commas or line breaks.</em>
</p>
<p>
BaseCamp forwarding (limit 5 email addresses) <br />
<textarea name="basecamp" rows="2" cols="60"><?php if(is_array($basecamp)) echo esc_textarea(implode(', ',$basecamp)); ?></textarea>
<br /><em>Intended for use with <?php echo esc_html($botemail); ?>. Separate emails with commas or line breaks.</em>
</p>
<?php submit_button();
if(isset($post->post_title)) {
    printf('<p><a href="%s&post=%d">%s</a></p>', esc_url(admin_url('post.php?&action=edit')), (int)$ffpage, esc_html__('Edit Message', 'rsvpmaker-for-toastmasters'));
    $post = get_post($ffpage);
    if(empty($post->post_title))
        echo '<p>' . esc_html__('Error with welcome message setup', 'rsvpmaker-for-toastmasters') . '</p>';
    else {
        echo '<div style="background-color:#fff; padding: 10px;">';
        printf('<h2>%s</h2>', esc_html($post->post_title));
        echo (empty($post->post_content)) ? '<p>' . esc_html__('(no content)', 'rsvpmaker-for-toastmasters') . '</p>' : wp_kses($post->post_content, dcarr_kses_form());    
        echo '</div>';
        $leads = get_post_meta($post->ID,'club_leads');
        if($leads) {
            echo '<h3>' . esc_html__('Leads processed', 'rsvpmaker-for-toastmasters') . '</h3>';
            foreach($leads as $lead)
                printf('<div>%s</div>', esc_html($lead));
        }
    }
}
?>
</form>
<h2>How This Works</h2>
<p>Toastmasters International sends a variety of different notifications, including "Contact Club" emails from the "Find a Club" page, all to the same email address that you've registered in Club Central.</p>
<p>Sending an automated response is one way of responding faster and more consistently &mdash; which is not to say you shouldn't also follow up personally. The automated response is only sent to messages from clubleads@toastmasters.org.</p>
<p>To use <?php echo esc_html($botemail); ?>, you must register <?php echo esc_html($botemail); ?> as the club's official email address in Club Central. In that case, you should specify one or more forwarding email addresses for club officers who should also get those messages.</p>
<h2>Handle Messages Forwarded from Another Email Address</h2>
<p>To use this feature with your own club email account, you need to have those contact email messages from clubleads@toastmasters.org forwarded to findaclub@toastmost.org.</p>
<p>One relatively easy way is to create a GMail account specifically for purposes of club correspondence and have it forward selected emails to findaclub@toastmost.org. See this <a target="_blank" href="https://www.wp4toastmasters.com/2021/01/05/use-the-toastmost-find-a-club-email-bot-with-gmail/#stepbystep">step-by-step illustrated tutorial</a>.</p>
<p>The process is:</p>
<ol>
<li>Record your club's main email address here on the Find-a-Club Autoresponder screen under Toastmasters Administration.</li>
<li>Edit the message that will be sent in response to prospective member inquiries. For example, if you answer most of the questions people typically have on your website, you can send them a link to your website, along with contact information for your officers. The title of the document you create in WordPress will become the subject line of the automated emails, and the body of the document will become the body of the autoreply messages.</li>
<li>Set up forwarding from your club's email account to findaclub@toastmost.org</li>
<li>Before establishing a forwarding address, GMail sends a nofification to the target address asking for confirmation. Our findaclub email bot sends you a copy, allowing you to approve the forwarding yourself by clicking a link in the notification.</li>
<li>Create a forwarding rule in GMail to forward any message from clubleads@toastmasters.org to findaclub@toastmost.org</li>
</ol>
<p>When findaclub@toastmost.org receives a notification from clubleads@toastmasters.org, it parses that message, finds the address of the person requesting information, and sends them the autoresponder message you have defined.</p>
<?php
wpt_delete_forwarding_transient();
}

add_action('wpt_wizard_post','wpt_email_handler_mailing_lists_wizard_post');
function wpt_email_handler_mailing_lists_wizard_post() {
    if(isset($_POST['wpt_email_handler_mailing_lists'])) {
        $blog_id = get_current_blog_id();
        if(is_multisite())
            switch_to_blog(1);
        $clubemails = get_option('wpt_email_handler_club_email_list');
        $officeremails = get_option('wpt_email_handler_officer_email_list');
        if(empty($clubemails))
            $clubemails = array();
        if(empty($officeremails))
            $officeremails = array();
        $server_name = isset($_SERVER['SERVER_NAME']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_NAME'])) : '';
        $parts = explode('.', $server_name);
        $clubemails[$blog_id] = $parts[0].'@toastmost.org';
        $officeremails[$blog_id] = $parts[0].'-officers@toastmost.org';
        update_option('wpt_email_handler_club_email_list',$clubemails);
        update_option('wpt_email_handler_officer_email_list',$officeremails);
        printf('<div class="notice notice-success"><p>%s</p></div>', sprintf(esc_html__('Added %s and %s email lists', 'rsvpmaker-for-toastmasters'), esc_html($clubemails[$blog_id]), esc_html($officeremails[$blog_id])));
        if(is_multisite())
            restore_current_blog();    
    }
}

add_action('wpt_wizard_screen_2','wpt_email_handler_mailing_lists_wizard');
function wpt_email_handler_mailing_lists_wizard() {
    $blog_id = get_current_blog_id();
    $server_name = isset($_SERVER['SERVER_NAME']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_NAME'])) : '';
    $parts = explode('.', $server_name);
    $clubemail = $parts[0].'@toastmost.org';
    $officeremail = $parts[0].'-officers@toastmost.org';
    printf('<p>Activate member and officer email distribution lists <input type="radio" name="toastmost_mailing_lists" value="1" checked="checked" /> Yes <input type="radio" name="wpt_email_handler_mailing_lists" value="0" /> No <br />%s to write to all members %s for officers to write to all officers.</p>', esc_html($clubemail), esc_html($officeremail));
}

add_action('wpt_wizard_screen_3','wpt_email_handler_mailing_lists_wizard_next_steps');
function wpt_email_handler_mailing_lists_wizard_next_steps() {
    $blog_id = get_current_blog_id();
    if(is_multisite())
        switch_to_blog(1);
    $clubemails = get_option('wpt_email_handler_club_email_list');
    $officeremails = get_option('wpt_email_handler_officer_email_list');
    if(!is_array($clubemails))
        $clubemails = array();
    if(!is_array($officeremails))
        $officeremails = array();
    $server_name = isset($_SERVER['SERVER_NAME']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_NAME'])) : '';
    $output = sprintf('<li><a href="%s">Configure</a> Find a Club Autoresponder / Administrative Message Forwarding. Handle routine notifications from toastmasters.org.</li>', esc_url('https://'.$server_name.'/wp-admin/admin.php?page=findaclub'));
    if(!empty($clubemails[$blog_id]))
        $output .= sprintf('<li>Test member email list <a target="_blank" href="mailto:%s">%s</a></li>', esc_attr($clubemails[$blog_id]), esc_html($clubemails[$blog_id]));
    if(!empty($officeremails[$blog_id]))
        $output .= sprintf('<li>Test officer email list <a target="_blank" href="mailto:%s">%s</a></li>', esc_attr($officeremails[$blog_id]), esc_html($officeremails[$blog_id]));
    if(empty($clubemails[$blog_id]))
        $output .= sprintf('<li><a href="%s">Turn on</a> email discussion lists for members and/or officers.</li>', esc_url('https://'.$server_name.'/wp-admin/admin.php?page=wpt_email_handler_club_email_list'));
    if($output)
        echo '<ul>' . wp_kses($output, dcarr_kses_form()) . '</ul>';
    if(is_multisite())
        restore_current_blog();
}

add_action('group_email_admin_notice','wpt_email_handler_group_email_notice');
function wpt_email_handler_group_email_notice() {
    printf('<div style="padding: 10px; border: thin solid red;"><p>Toastmasters use the <a href="%s">Club Email</a> screen instead.</p></div>', esc_url(admin_url('admin.php?page=wpt_email_handler_club_email_list')));
}

function wpt_email_handler_club_email_list() {
    global $wpdb, $current_user;
    $member_on = (int) get_option('member_distribution_list');
    $officer_on = (int) get_option('officer_distribution_list');
    if(isset($_POST['clubchecked'])) {
        $member_on = (int) $_POST['clubchecked'];
        update_option('member_distribution_list',$member_on);
        $vars = array();
        if(isset($_POST['wpt_email_handler_member_list_vars']) && is_array($_POST['wpt_email_handler_member_list_vars'])) {
            foreach($_POST['wpt_email_handler_member_list_vars'] as $index => $text) {
                $vars[$index] = wpt_email_list_to_array(sanitize_textarea_field(wp_unslash($text)));
            }
        }
        update_option('member_distribution_list_vars',$vars);
    }
    if(isset($_POST['officerchecked'])) {
        $officer_on = (int) $_POST['officerchecked'];
        update_option('officer_distribution_list',$officer_on);
        $vars = array();
        if(isset($_POST['wpt_email_handler_officer_list_vars']) && is_array($_POST['wpt_email_handler_officer_list_vars'])) {
            foreach($_POST['wpt_email_handler_officer_list_vars'] as $index => $text) {
                $vars[$index] = wpt_email_list_to_array(sanitize_textarea_field(wp_unslash($text)));
            }
        }
        update_option('officer_distribution_list_vars',$vars);
    }
    $clubemail = wpt_format_email_forwarder('members');
    $officeremail = wpt_format_email_forwarder('officers');
    $wpt_email_handler_member_list_vars = get_option('member_distribution_list_vars');
    $wpt_email_handler_officer_list_vars = get_option('officer_distribution_list_vars');
    if(empty($wpt_email_handler_member_list_vars))
        $wpt_email_handler_member_list_vars = array('whitelist' => [], 'blocked' =>  [], 'additional' =>  []);
    if(empty($wpt_email_handler_officer_list_vars))
        $wpt_email_handler_officer_list_vars = array('whitelist' =>  [], 'blocked' =>  [], 'additional' =>  []);
    wpt_rsvpmaker_admin_heading(__('Email List Setup','rsvpmaker-for-toastmasters'),__FUNCTION__);
?>
<form action="<?php echo esc_url(admin_url('admin.php?page=wpt_email_handler_club_email_list')); ?>" method="post">
<p>These are private distribution lists, meaning that by default only messages from members will be accepted for distribution to the members list, and only officers may write to the officers list. You can whitelist additional senders (for example, an alternate email address for a club officer), block senders, or add additional recipients (for example, an area director who isn't a member but you want to include).</p>
<h3>List for Members</h3>
<p>Member List: <input type="hidden" name="clubemail" value="<?php echo esc_attr($clubemail); ?>" /> <?php echo esc_html($clubemail); ?><br />
<input type="radio" name="clubchecked" value="1" <?php checked($member_on, 1); ?> > On
<input type="radio" name="clubchecked" value="0" <?php checked($member_on, 0); ?> > Off  
</p>
<p>Members whitelist (additional allowed senders)<br />
<textarea rows="2" cols="100" name="wpt_email_handler_member_list_vars[whitelist]"><?php echo esc_textarea(implode(', ',$wpt_email_handler_member_list_vars["whitelist"])); ?></textarea></p>
<p>Members emails blocked<br />
<textarea rows="2" cols="100" name="wpt_email_handler_member_list_vars[blocked]"><?php echo esc_textarea(implode(', ',$wpt_email_handler_member_list_vars["blocked"])); ?></textarea></p>
<p>Additional recipients (also allowed to send)<br />
<textarea rows="2" cols="100" name="wpt_email_handler_member_list_vars[additional]"><?php echo esc_textarea(implode(', ',$wpt_email_handler_member_list_vars["additional"])); ?></textarea></p>
<h3>List for Officers</h3>
<p>Officer List: <input type="hidden" name="officeremail" value="<?php echo esc_attr($officeremail); ?>"> <?php echo esc_html($officeremail); ?><br />
<input type="radio" name="officerchecked" value="1" <?php checked($officer_on, 1); ?> > On
<input type="radio" name="officerchecked" value="0" <?php checked($officer_on, 0); ?> > Off  
</p>
<p>Officer whitelist (additional allowed senders)<br />
<textarea rows="2" cols="100" name="wpt_email_handler_officer_list_vars[whitelist]"><?php echo esc_textarea(implode(', ',$wpt_email_handler_officer_list_vars["whitelist"])); ?></textarea></p>
<p>Officer emails blocked<br />
<textarea rows="2" cols="100" name="wpt_email_handler_officer_list_vars[blocked]"><?php echo esc_textarea(implode(', ',$wpt_email_handler_officer_list_vars["blocked"])); ?></textarea></p>
<p>Additional recipients (also allowed to send)<br />
<textarea rows="2" cols="100" name="wpt_email_handler_officer_list_vars[additional]"><?php echo esc_textarea(implode(', ',$wpt_email_handler_officer_list_vars["additional"])); ?></textarea></p>
<?php submit_button(); ?>
</form>
<?php    
wpt_delete_forwarding_transient();
}

function wpt_email_preferences () {
?>
<style>
label {display: inline-block; width: 175px;}
</style>
<?php
    global $current_user;
    if(isset($_POST['rule']) && is_array($_POST['rule'])) {
        foreach($_POST['rule'] as $index => $rule)
        {
            update_user_meta($current_user->ID, sanitize_key($index), sanitize_text_field(wp_unslash($rule)));
        }
        printf('<div class="notice updated"><p>%s</p></div>', esc_html__('Preferences Updated', 'rsvpmaker-for-toastmasters'));
    }
    $isset = get_user_meta($current_user->ID,'email_rule_group_email',true);
    if($isset == '')
        printf('<div class="notice"><p>%s</p></div>', esc_html__('No Preferences Set (defaults shown below)', 'rsvpmaker-for-toastmasters'));
    if(isset($_GET['test'])) {
        echo esc_html(rsvpmailer(array('to' => 'david@carrcommunications.com','from' => 'test@toastmost.org', 'fromname' => 'Test', 'subject' => 'Test', 'message_type' => 'test', 'html' => '<p>Test</p>' )));
    }
    printf('<h1>%s</h1><form method="post" action="%s">', esc_html__('Email Preferences', 'rsvpmaker-for-toastmasters'), esc_url(admin_url('edit.php?post_type=rsvpemail&page=wpt_email_preferences')));
    wpt_toast_permit_deny ($current_user->ID,'email_rule_group_email','Group Email');
    wpt_toast_permit_deny ($current_user->ID,'email_rule_reminder','Scheduled Reminders');
    wpt_toast_permit_deny ($current_user->ID,'email_rule_test','Test');
    submit_button();
    echo '</form>';
    $unsubscribed = get_option('rsvpmail_unsubscribed');
    if(empty($unsubscribed))
        $unsubscribed = array();
    $email = strtolower($current_user->user_email);
    $status = (in_array($email,$unsubscribed)) ? 'YES' : 'NO';
    printf('<p>%s on unsubscribed list? %s</p>', esc_html($email), esc_html($status));
    echo '<p>' . esc_html__('Setting "permit" for one of the message categories shown above will override a broader "unsubscribe."', 'rsvpmaker-for-toastmasters') . '</p>';
}

function wpt_toast_permit_deny ($user_id,$tag,$label) {
    $value = get_user_meta($user_id,$tag,true);
    $permit = '<option value="permit">permit</option>';
    $isdeny = selected( $value == 'deny', true, false );   
    $deny = '<option value="deny" '.$isdeny.'>deny</option>';   
    $options_html = wp_kses($permit . $deny, dcarr_kses_form());
    printf('<p><label>%s</label> <select name="rule[%s]">%s</select></p>', esc_html($label), esc_attr($tag), wp_kses($options_html, dcarr_kses_form()) );
}

function wpt_email_list_to_array($text) {
    if ( function_exists( 'rsvpmaker_email_list_to_array' ) ) {
        return rsvpmaker_email_list_to_array( $text );
    }
    $emails = [];
    $mess = preg_split('/[,\n\s]/',strtolower($text));
    foreach($mess as $item) {
        $item = trim($item);
        if(rsvpmail_contains_email($item) && !in_array($item,$emails))
            $emails[] = $item;
    }
    return $emails;
}

function wpt_consolidated_forwarders($recipients, $blog_id) {
    $root_domain = wpt_get_site_domain(1);
    foreach($recipients as $forwarder => $target) {
        if(empty($forwarder))
        {
            unset($recipients[$forwarder]);
            continue;
        }
        if(!strpos($forwarder,$root_domain)) {
            $parts = explode('@',$forwarder);
            $root_forwarder = wpt_format_email_forwarder($parts[0],$blog_id,'root');
            $recipients['problem'] = $forwarder;
            $recipients['root_forwarder'] = $root_forwarder;
            if(strpos($forwarder,'_whitelist'))
                $recipients[$root_forwarder.'_whitelist'] = $target;
            elseif(strpos($forwarder,'_blacklist'))
                $recipients[$root_forwarder.'_blacklist'] = $target;
            else
                $recipients[$root_forwarder] = $target;
        }
    }
    $recipients['root_domain'] = $root_domain;
    return $recipients;
}
add_filter('rsvpmaker_consolidated_forwarders','wpt_consolidated_forwarders',10,2);

function wpt_forwarder_recipients_test($email, $flattened, $depth = 0, &$seen = []) {
    if ( function_exists( 'rsvpmaker_forwarder_recipients_test' ) )
        return rsvpmaker_forwarder_recipients_test($email, $flattened, $depth, $seen);
    if($depth > 10)
        return [];
    $email = strtolower(trim($email));
    if(empty($email))
        return [];
    if(isset($seen[$email]))
        return [];
    $seen[$email] = true;
    $dp = wpt_domain_prefix(0);
    $check = empty($dp['prefix']) ? $dp['domain'] : $dp['prefix'];
    $recipients = [];
    if(!empty($flattened[$email]) && is_array($flattened[$email])) {
        foreach($flattened[$email] as $to) {
            $to = strtolower(trim($to));
            if(empty($to))
                continue;
            if(!empty($flattened[$to])) {
                $more = wpt_forwarder_recipients_test($to, $flattened, $depth + 1, $seen);
                if(!empty($more)) {
                    foreach($more as $m) {
                        if(!in_array($m,$recipients))
                            $recipients[] = $m;
                    }
                }
            }
            elseif(strpos($to,$check) === false && !in_array($to,$recipients))
                $recipients[] = $to;
        }
    }
    unset($seen[$email]);
    return $recipients;
}

function wpt_email_handler_forwarders() {
    rsvpmaker_admin_heading('Email Forwarders',__FUNCTION__,'','<img style="max-width: 300px;" src="https://www.wp4toastmasters.com/wp-content/uploads/2022/05/forwarders.jpg" /><br><em>Example</em>');
    $blog_id = get_current_blog_id();
    rsvpmail_clear_allforwarders($blog_id);
    rsvpmaker_reset_forwarder_cache();
    $server_name = isset($_SERVER['SERVER_NAME']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_NAME'])) : '';
    $parts = explode('.', $server_name);
    $prefix = '';
    if(sizeof($parts) > 2) {
        $prefix = array_shift($parts).'-';
        $domain = implode('.',$parts);
        if('www-' == $prefix)
            $prefix = '';
    }
    else {
        $prefix = '';
        $domain = $server_name;
    }
    $base_domain = wpt_get_site_domain(1);
    $site_domain = wpt_get_site_domain($blog_id);
    $forwarder_sync_enabled = wpt_forwarder_sync_manifest_enabled();
    if(!empty($_POST['slug']) && !wp_verify_nonce( isset( $_REQUEST[ RSVPMAKER_NONCE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ RSVPMAKER_NONCE_FIELD ] ) ) : '',RSVPMAKER_NONCE_ACTION) )
        die('security error');
    $wpt_email_handler_custom_forwarders = get_option('custom_forwarders');
    if(empty($wpt_email_handler_custom_forwarders))
        $wpt_email_handler_custom_forwarders = array();
    if(function_exists('rsvpmaker_process_forwarders_update')) {
        $wpt_email_handler_custom_forwarders = rsvpmaker_process_forwarders_update(array(
            'domain' => $domain,
            'prefix' => $prefix,
            'custom_forwarders' => $wpt_email_handler_custom_forwarders,
            'disallowed_slugs' => array('info','officer','officers','member','members'),
            'allow_legacy_fix' => true,
        ));
    }
    else {
        $fix = false;
        foreach($wpt_email_handler_custom_forwarders as $forwarder => $target) {
            if(strpos($forwarder,'@toastmost.org@')) {
                unset($wpt_email_handler_custom_forwarders[$forwarder]);
                $forwarder = str_replace('@toastmost.org@','@',$forwarder);
                $fix = true;
                $wpt_email_handler_custom_forwarders[$forwarder] = $target;
            }
        }
        if($fix)
            update_option('custom_forwarders',$wpt_email_handler_custom_forwarders);
        if(isset($_POST['forward_update']) && is_array($_POST['forward_update'])) {
            foreach($_POST['forward_update'] as $forward_from => $forward_to_text) {
                $femail = strtolower(sanitize_text_field(wp_unslash($forward_from)));
                if(empty($femail))
                    continue;
                $forward_to_text = sanitize_textarea_field(wp_unslash($forward_to_text));
                if(!strpos($femail,$domain)) {
                    unset($wpt_email_handler_custom_forwarders[$femail]);
                    $femail = $prefix.$femail.'@'.$domain;
                    $wpt_email_handler_custom_forwarders[$femail] = wpt_email_list_to_array($forward_to_text);
                }
                if(empty($forward_to_text))
                    unset($wpt_email_handler_custom_forwarders[$femail]);
                else
                    $wpt_email_handler_custom_forwarders[$femail] = wpt_email_list_to_array($forward_to_text);
            }
        }
        if(isset($_POST['slug']) && is_array($_POST['slug'])) {
            foreach($_POST['slug'] as $index => $slug) {
                if(!empty($slug)){
                    $slug = strtolower(preg_replace('/[^a-z0-9]/','',sanitize_text_field(wp_unslash($slug))));
                    if(($slug == 'info') || ($slug == 'officer') || ($slug == 'officers')  || ($slug == 'member')   || ($slug == 'members'))
                        continue;
                    $ffemail = $prefix.$slug.'@'.$domain;
                    $target_to = isset($_POST['forwardto'][$index]) ? sanitize_textarea_field(wp_unslash($_POST['forwardto'][$index])) : '';
                    $wpt_email_handler_custom_forwarders[$ffemail] = wpt_email_list_to_array($target_to);
                }
            }
        }
        if(!empty($wpt_email_handler_custom_forwarders)) {
            $clean = [];
            $delete = (empty($_POST['delete_forwarder']) || !is_array($_POST['delete_forwarder'])) ? [] : array_map('sanitize_text_field', wp_unslash($_POST['delete_forwarder']));
            foreach($wpt_email_handler_custom_forwarders as $ffemail => $targets) {
                $ffemail = strtolower($ffemail);
                if(!in_array($ffemail,$delete))
                    $clean[$ffemail] = $targets;
            }
            $wpt_email_handler_custom_forwarders = $clean;
        }
    }
    if(!empty($_POST)) {
        $forwarder_sync_enabled = ! empty( $_POST['wpt_forwarder_sync_manifest_enabled'] );
        wpt_set_forwarder_sync_manifest_enabled( $forwarder_sync_enabled );
        echo '<div class="notice notice-success"><p>' . esc_html__('Updating wpt_email_handler_custom_forwarders', 'rsvpmaker-for-toastmasters') . '</p></div>';  
        update_option('custom_forwarders',$wpt_email_handler_custom_forwarders);
        if ( $forwarder_sync_enabled ) {
            $manifest_path = wpt_export_forwarder_sync_manifest();
            printf('<div class="notice notice-info"><p>%s</p></div>', sprintf(esc_html__('Forwarder sync manifest exported to %s', 'rsvpmaker-for-toastmasters'), esc_html($manifest_path)));
        }
    }
    if(isset($_POST['rsvpmail_blacklist'])) {
        if(empty($_POST['rsvpmail_blacklist']))
            delete_option('rsvpmail_blacklist');
        else {
            $blacklist = wpt_email_list_to_array(sanitize_textarea_field(wp_unslash($_POST['rsvpmail_blacklist'])));
            update_option('rsvpmail_blacklist',$blacklist);
        }
    }
    else
        $blacklist = get_option('rsvpmail_blacklist');
    
    $info_address = wpt_format_email_forwarder('info');
    $prefix = (strpos($info_address,'-')) ? preg_replace('/-.+/','-',$info_address) : '';
    if(isset($_GET['test'])) {
        $testrecipients = ['testy@gmail.com'];
        foreach($wpt_email_handler_custom_forwarders as $femail => $earray) {
            $testrecipients[] = $femail;
        }
        $slug_ids = wp4t_get_officer_slug_ids();
        if(is_array($slug_ids)) {
            foreach($slug_ids as $slug => $ids) {
                if(!empty($ids)) {
                    $officers_fwd = wpt_format_email_forwarder($slug);
                    if(!empty($officers_fwd)) {
                        $testrecipients[] = $officers_fwd;
                    }
                }
            }
        }
        $message = sprintf('<p>Test %s</p>', esc_html(var_export($testrecipients,true)));
        echo wp_kses($message, dcarr_kses_form());
        $filtered = rsvpmaker_recipients_no_problems($testrecipients);
        printf('<p>Filtered %s</p>', esc_html(var_export($filtered,true)));
    }
    //refresh list
    $local_forwarders = wpt_flattened_forwarders();
    $flattened_forwarders = wpt_all_flattened_forwarders();
    if(isset($_GET['showflattened']))
        printf('<p>Flattened forwarders %s</p>', esc_html(var_export($flattened_forwarders,true)));
?>
<p>Use the form below to specify custom email forwarding addresses, or aliases.</p>
<p>By default, <strong><?php echo esc_html(wpt_format_email_forwarder('members')); ?></strong> is used for a members email list and <strong><?php echo esc_html(wpt_format_email_forwarder('officers')); ?></strong> is for an officers email lists. Forwarding addresses in the format <?php echo esc_html(wpt_format_email_forwarder('vpe')); ?> are enabled based on the officers list from the <a href="<?php echo esc_url(admin_url('options-general.php?page=wp4toastmasters_settings')); ?>">Toastmasters Settings</a> screen.</p>
<?php 
    if($site_domain != $base_domain) {
        printf('<div style="margin: 20px;background-color:#000;color:#fff; padding: 10px;"><p>For a site with a custom domain (other than %s), email addresses in the format %s / %s or %s / %s will work the same.</p><p>However, the @%s version requires proper email formatting setup for the domain.</p></div>', esc_html($base_domain), esc_html(wpt_format_email_forwarder('members')), esc_html(wpt_format_email_forwarder('members',0,'root')), esc_html(wpt_format_email_forwarder('mentors')), esc_html(wpt_format_email_forwarder('mentors',0,'root')), esc_html($site_domain));
    }

printf('<p><strong>%s</strong> forwards to the current website administrator email registered in WordPress.<p>', esc_html(wpt_format_email_forwarder('admin')));
if(function_exists('toastmost_billing_email')) {
    $billing = toastmost_billing_email();
    printf('<p><strong>%s</strong> is used for Toastmost subscription status emails.</p>', esc_html($billing));
}
?>
<p>Custom forwarding addresses can be added in the format <?php echo esc_html(wpt_format_email_forwarder('mycustomlabel')); ?> (example: <?php echo esc_html(wpt_format_email_forwarder('mentors')); ?>).</p><p>For a default address that should be used if no other is a match, use <strong><?php echo esc_html(wpt_format_email_forwarder('default')); ?></strong>.</p> <p>Recipient email addresses may be entered on separate lines or separated by commas.</p>
<form action="<?php echo esc_url(admin_url('admin.php?page=wpt_email_handler_forwarders')); ?>" method="post">
<?php
printf('<p><label><input type="checkbox" name="wpt_forwarder_sync_manifest_enabled" value="1" %s /> Export custom forwarders to a server sync manifest every hour for optional shell-based alias reconciliation. Catch-all forwarding rules should remain managed separately.</label></p>', checked($forwarder_sync_enabled, true, false));

if(!empty($wpt_email_handler_custom_forwarders)) {
    $index = 0;
    foreach($wpt_email_handler_custom_forwarders as $forward_from => $forward_to) {
        $forward_from = trim($forward_from);
        if(empty($forward_from))
            continue;
        printf('<p><strong>Forwarder</strong>: %s <input type="checkbox" name="delete_forwarder[]" value="%s" /> Delete</p>', esc_html($forward_from), esc_attr($forward_from));
        printf('<p><strong>Forwards to</strong>: <br /><textarea name="forward_update[%s]" cols="120">%s</textarea></p>', esc_attr($forward_from), esc_textarea(implode(', ',$forward_to)));
        $test = wpt_forwarder_recipients_test($forward_from, $flattened_forwarders);
        if(!empty($test)) {
            printf('<p><em>Final recipients for %s: %s</em></p>', esc_html($forward_from), esc_html(implode(', ',$test)));
        }
    }
}
for($i = 0; $i < 3; $i++)
{
    printf('<p><strong>Forwarder</strong>: %s<input type="text" name="slug[%d]" />@%s</p>', esc_html($prefix), (int)$i, esc_html($domain));
    printf('<p><strong>Forwards to</strong>: <br /><textarea name="forwardto[%d]" cols="120"></textarea></p>', (int)$i);
}
if(rsvpmaker_postmark_is_active()) {
    $blacklist_text = (is_array($blacklist)) ? implode(',',$blacklist) : '';
    printf('<h3>%s</h3><p>%s<br><textarea name="rsvpmail_blacklist" cols="120">%s</textarea></p>', esc_html__('Blacklist (blocked senders)', 'rsvpmaker-for-toastmasters'), esc_html__('You can prevent messages from being delivered from spammers or other unwanted senders by adding them to this list.', 'rsvpmaker-for-toastmasters'), esc_textarea($blacklist_text));
}
wp_nonce_field( RSVPMAKER_NONCE_ACTION, RSVPMAKER_NONCE_FIELD );
submit_button();
echo '</form>';

echo '<h2>' . esc_html__('Current Forwarders', 'rsvpmaker-for-toastmasters') . '</h2>';
foreach($local_forwarders as $forwarder => $targets) {
    printf('<p>%s forwards to %s</p>', esc_html($forwarder), esc_html(implode(', ',$targets)));
}

if(current_user_can('manage_network') && isset($_GET['debug'])) {

    $all_forwarders = wpt_all_flattened_forwarders();
    echo '<pre> all forwarders:';
    echo esc_html(print_r($all_forwarders, true));
    echo 'end all forwarders</pre>';

    $clubemails = get_blog_option(1,'toastmost_club_email_list');
    if(!$clubemails)
        $clubemails = array();
    $officeremails = get_blog_option(1,'toastmost_officer_email_list');
    if(!$officeremails)
        $officeremails = array();
    $custom_forwarders = get_blog_option(1,'toastmost_custom_forwarders_service');
    global $wpdb;
    $forwarders = array_merge($clubemails,$officeremails);
    foreach($forwarders as $forwarder) {
        $fparts = preg_split('/[@-]/',$forwarder);
        $domain = array_pop($fparts);
        if($domain == 'toastmost.org')
        {
            $site_lookup = $fparts[0].'.toastmost.org';
            $list_lookup = (isset($fparts[1])) ? $fparts[1] : 'members';
        }
        else {
            $site_lookup = $domain;
            $list_lookup = $fparts[0];
        }
        $lsql = $wpdb->prepare("SELECT blog_id FROM wpt_blogs WHERE domain=%s", $site_lookup);
        $list_blog_id = $wpdb->get_var($lsql);
        printf("<p>forwarder to blog id %s lookup: %s list: %s id: %s </p>\n", esc_html($forwarder), esc_html($site_lookup), esc_html($list_lookup), esc_html($list_blog_id));
        if($list_blog_id) {
            if('members' == $list_lookup) {
                echo '<p>' . esc_html__('Members list', 'rsvpmaker-for-toastmasters') . '</p>';
                if(get_blog_option($list_blog_id,'member_distribution_list'))
                    echo '<p>' . esc_html__('list active', 'rsvpmaker-for-toastmasters') . '</p>';
            } 
            elseif('officers' == $list_lookup) {
                echo '<p>' . esc_html__('Officers list', 'rsvpmaker-for-toastmasters') . '</p>';
                if(get_blog_option($list_blog_id,'officer_distribution_list'))
                    echo '<p>' . esc_html__('list active', 'rsvpmaker-for-toastmasters') . '</p>';
            }
            else 
                printf('<p>Check for forwarder %s</p>', esc_html($list_lookup)); 
        }
    }
}
}

function wpt_format_email_forwarder($lookup = '', $blog_id = 0, $format = '') {
    if ( function_exists( 'rsvpmaker_format_email_forwarder' ) ) {
        return rsvpmaker_format_email_forwarder( $lookup, $blog_id, $format );
    }
    if(!$blog_id)
        $blog_id = get_current_blog_id();
    $lookup = strtolower($lookup);
    $root_domain = wpt_get_site_domain(1);
    $domain = wpt_get_site_domain($blog_id);
    $username = '';
    if(strpos($domain,$root_domain) || ('root' == $format))
    {
        $username = str_replace('.'.$root_domain,'',$domain);
        if(strpos($username,'.'))
            $username = preg_replace('/\..+/','',$username);
        $domain = $root_domain;
    }
    if(($lookup == 'members') && !empty($username))
        $lookup = '';
    elseif(!empty($username)  && !empty($lookup))
        $username .= '-';
    elseif((empty($lookup)) && empty($username))
        $username = 'members';
    $username .= $lookup;
    return $username .'@' .$domain;
}

function wpt_get_site_domain($blog_id = 0) {
    if(is_multisite()) {
        if(!$blog_id)
            $blog_id = get_current_blog_id();
        $url = get_site_url($blog_id); 
        $url = str_replace('www.','',$url);
        $parts = explode('/',$url);
        return $parts[2];
    }
    else {
        $basedomain = parse_url( get_site_url(), PHP_URL_HOST );
        return str_replace('www.','',$basedomain);
    }
}

function wpt_get_hosts() {
    global $wpdb;
    if(is_multisite())
        switch_to_blog(1);
    $basedomain = parse_url( get_site_url(), PHP_URL_HOST );
    $basedomain = str_replace('www.','',$basedomain);
    if(!is_multisite())
        return array(1 => $basedomain);
    $hosts = array($basedomain);
    if(is_multisite()) {
        $sql = $wpdb->prepare("SELECT * FROM $wpdb->blogs WHERE `domain` NOT LIKE %s", '%'.$wpdb->esc_like($basedomain).'%');
        $results = $wpdb->get_results($sql);
        foreach($results as $site) {
            $hosts[$site->blog_id] = $site->domain;
        }
    }
    if(is_multisite())
        restore_current_blog();
    return $hosts;
}

function wpt_get_subdomains() {
    global $wpdb;
    if(is_multisite())
        switch_to_blog(1);
    else
        return array();
    $basedomain = parse_url( get_site_url(), PHP_URL_HOST );
    $subdomains = array();
    if(is_multisite()) {
        $sql = $wpdb->prepare("SELECT * FROM $wpdb->blogs WHERE `domain` LIKE %s", '%'.$wpdb->esc_like($basedomain).'%');
        $results = $wpdb->get_results($sql);
        foreach($results as $site) {
            $subdomains[$site->blog_id] = str_replace('.'.$basedomain,'',$site->domain);
        }
    }
    if(is_multisite())
        restore_current_blog();
    return $subdomains;
}

function wpt_is_own_domain() {
    $hosts = wpt_get_hosts();
    $server_name = isset($_SERVER['SERVER_NAME']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_NAME'])) : '';
    if(!is_multisite() || $hosts[0] == $server_name)
        return true;
    return array_search($server_name,$hosts);
}

function wpt_subdomain_blog_id($subdomain, $basedomain) {
    global $wpdb;
    $domain = $subdomain.'.'.$basedomain;
    $sql = $wpdb->prepare("SELECT blog_id FROM $wpdb->blogs WHERE `domain` LIKE %s", '%'.$wpdb->esc_like($domain));
    return $wpdb->get_var($sql);
}

function wpt_officer_title_to_slug ($title) {
    if(empty($title))
        return 'empty';
    $title = strtolower($title);
    if(strpos($title,'education'))
        $title = 'vpe';
    elseif(strpos($title,'membership'))
        $title = 'vpm';
    elseif(strpos($title,'public'))
        $title = 'vppr';
    elseif(strpos($title,'of pr'))
        $title = 'vppr';
    elseif(strpos($title,'arms'))
        $title = 'saa';
    elseif($title == 'district director')
        $title = 'dd';
    elseif($title == 'program quality director')
        $title = 'pqd';
    elseif($title == 'club growth director')
        $title = 'cgd';
    elseif($title == 'public relations manager')
        $title = 'prm';
    elseif($title == 'immediate past president')
        $title = 'ipp';
    elseif($title == 'logistics manager')
        $title = 'logistics';
    elseif(strpos($title,'ivision'))
        $title = str_replace('director','',str_replace('division','div',$title));
    elseif(strpos($title,'rea'))
        $title = str_replace('director','',str_replace('area','area',$title));
    $title = preg_replace('/[^a-z0-9]/','',$title);
    return $title;
}

function wp4t_get_officer_slug_ids($blog_id = 0) {
    if($blog_id && is_multisite())
        switch_to_blog($blog_id);
    $wp4toastmasters_officer_ids    = get_option( 'wp4toastmasters_officer_ids' );
	$wp4toastmasters_officer_titles = get_option( 'wp4toastmasters_officer_titles' );
	$wp4toastmasters_officer_slugs = get_option( 'wp4toastmasters_officer_slugs' );
    if(isset($_GET['debug']))
        printf("<pre>ids %s \ntitles %s \nslugs %s</pre>", esc_html(var_export($wp4toastmasters_officer_ids,true)), esc_html(var_export($wp4toastmasters_officer_titles,true)), esc_html(var_export($wp4toastmasters_officer_slugs,true)));
    if(empty($wp4toastmasters_officer_ids))
        return array();
    if(empty($wp4toastmasters_officer_slugs)) {
        $wp4toastmasters_officer_slugs = array();
        foreach($wp4toastmasters_officer_titles as $index => $title)
            if(!empty($title))
                $wp4toastmasters_officer_slugs[$index] = wpt_officer_title_to_slug($title);
        update_option('wp4toastmasters_officer_slugs',$wp4toastmasters_officer_slugs);
    }
    $slug_ids = array();
    foreach($wp4toastmasters_officer_ids as $index => $id) {
        if(!isset($wp4toastmasters_officer_slugs[$index])) {
            if(!empty($wp4toastmasters_officer_titles[$index]))
            {
                $slug = wpt_officer_title_to_slug($wp4toastmasters_officer_titles[$index]);
                $wp4toastmasters_officer_slugs[$index] = $slug;
                update_option('wp4toastmasters_officer_slugs',$wp4toastmasters_officer_slugs);
            }
            else
                continue;
        }
        else
            $slug = $wp4toastmasters_officer_slugs[$index];
        $slug_ids[$slug][] = $id;
    }
    if($blog_id && is_multisite())
        restore_current_blog();
    return $slug_ids;
}

add_shortcode('wp4t_title_abbrev_tester','wp4t_title_abbrev_tester');
function wp4t_title_abbrev_tester() {
    $output = '';
    $titles = array('President','VP of Education','VPE','VP of Public Relations','Vice President of Public Relations','VP of PR','Division B Director','Area 21 Director','Director Area 21','Logistics Manager','Chief Cook & Bottle Washer','District Director','Program Quality Director');
    foreach($titles as $title) {
        $output .= sprintf('<p>%s demo-%s@toastmost.org</p>', esc_html($title), esc_html(wpt_officer_title_to_slug($title)));
    }
    return $output;
}

function wp4t_rsvpmaker_relay_bot_check( ) {
    global $wpdb;
    if(is_multisite())
        switch_to_blog(1);
    ob_start();
	$active = get_option( 'rsvpmaker_discussion_active' );
    $output = '';
    if($active)
        $output .= '<p>Email processing bot is active</p>';
	rsvpmaker_relay_queue();
    if(rsvpmaker_postmark_is_live()) {
        $output .= 'Postmark email delivery is active';
    }
    elseif($active) {
        $output .= '<p>'.rsvpmaker_relay_get_pop( 'bot', true ).'</p>';
        $sql = $wpdb->prepare( "SELECT count(*) FROM $wpdb->postmeta WHERE meta_key=%s", 'rsvprelay_to' );
        $in_q = $wpdb->get_var($sql);
        if($in_q)   
            $output .= sprintf("<p>%d messages queued for delivery</p>", (int)$in_q);    
    }
    if(is_multisite())
        restore_current_blog();
    return $output;
}

function wpt_get_officer_emails() {
    $recipients = array();
    $blog_id = get_current_blog_id();
    $unsubscribed = get_option('rsvpmail_unsubscribed');
    if(!is_array($unsubscribed))
        $unsubscribed = array();
    $listvars = (is_multisite() && $blog_id) ? get_blog_option($blog_id,'officer_distribution_list_vars') : get_option('officer_distribution_list_vars');
    $officers = (is_multisite() && $blog_id) ? get_blog_option($blog_id,'wp4toastmasters_officer_ids') : get_option('wp4toastmasters_officer_ids');
    if($officers && is_array($officers)) {
        foreach($officers as $id) {
            $member = get_userdata($id);
            if($member) {
                $email = strtolower($member->user_email);
                if(!in_array($email,$unsubscribed))
                    $recipients[] = $email;
            }
        }
        if(!empty($listvars['additional']))
        foreach($listvars['additional'] as $email) {
            if(!in_array($email,$unsubscribed))
                $recipients[] = $email;
        }
    }
    return $recipients;
}

function wpt_member_email_check() {
    rsvpmaker_admin_heading('Member Email Check',__FUNCTION__);
    echo '<p>' . esc_html__('This screen allows you to see whether any members have unsubscribed from email notifications, indicated a preference against receiving group email messages and event notifications, or have bad email addresses associated with their member profiles.', 'rsvpmaker-for-toastmasters') . '</p>';
    
    $member_emails = [];
    $suppressions = [];

    $members = wp4t_get_club_members();
    $postmark = rsvpmaker_postmark_is_active();
    $output = '';
    foreach($members as $member) {
        if(empty($member->user_email)) {
            printf('<p>User %d %s %s <span style="color:red; font-weight: bold;">no email address</span></p>', (int)$member->ID, esc_html($member->user_login), esc_html($member->display_name));
            continue;
        }
        $member_emails[] = strtolower($member->user_email);
        $problem = rsvpmail_is_problem($member->user_email);
        if(strpos($problem,'ManualSuppression')) {
            $suppressions[] = strtolower($member->user_email);
        }
        $rsvpmailer_rule = apply_filters('rsvpmailer_rule','permit',$member->user_email, 'group_email');
        if($rsvpmailer_rule == 'deny') {
            $problem .= ' blocks group email and forwarding';
        }
        $status = (empty($problem)) ? '<span style="color:green; font-weight: bold;">OK</span>' : '<span style="color:red; font-weight: bold;">'.esc_html($problem).'</span>';
        if($postmark) {
            $status .= ' <a href="'.esc_url(admin_url('edit.php?post_type=rsvpemail&page=rsvpmaker_postmark_show_sent_log&pm_subject=&pm_status=all&pm_recipient='.$member->user_email)).'">Delivery log</a>';
        }
        $output .= sprintf('<p>%s %s %s</p>', esc_html($member->display_name), esc_html($member->user_email), $status);
    }

    $wpt_email_handler_custom_forwarders = get_option('custom_forwarders');
    if(is_array($wpt_email_handler_custom_forwarders)) {
        foreach($wpt_email_handler_custom_forwarders as $forwarder => $targets) {
            foreach($targets as $target) {
                if(empty($target))
                    continue; 
                $target = strtolower($target);

                $problem = rsvpmail_is_problem($target);
                if(strpos($problem,'ManualSuppression')) {
                    $suppressions[] = strtolower($target);
                }
                $rsvpmailer_rule = apply_filters('rsvpmailer_rule','permit',$target, 'group_email');
                if($rsvpmailer_rule == 'deny') {
                    $problem .= ' blocks group email and forwarding';
                }
                $status = (empty($problem)) ? '<span style="color:green; font-weight: bold;">OK</span>' : '<span style="color:red; font-weight: bold;">'.esc_html($problem).'</span>';
                $output .= sprintf('<p>Forward %s to %s %s</p>', esc_html($forwarder), esc_html($target), $status);

                $inner_targets = wpt_email_forwarder_recipients($target);
                if(!empty($inner_targets)) {
                    foreach($inner_targets as $itarget) {
                        if(empty($itarget))
                            continue;
                        $itarget = strtolower($itarget);
                        $problem = rsvpmail_is_problem($itarget);
                        if(strpos($problem,'ManualSuppression')) {
                            $suppressions[] = strtolower($itarget);
                        }
                        $rsvpmailer_rule = apply_filters('rsvpmailer_rule','permit',$itarget, 'group_email');
                        if($rsvpmailer_rule == 'deny') {
                            $problem .= ' blocks group email and forwarding';
                        }
                        $status = (empty($problem)) ? '<span style="color:green; font-weight: bold;">OK</span>' : '<span style="color:red; font-weight: bold;">'.esc_html($problem).'</span>';
                        $output .= sprintf('<p>Forward %s to %s %s</p>', esc_html($forwarder), esc_html($itarget), $status);
                    }
                }
            }
        }
    }

    if(!empty($suppressions))
        do_action('rsvpmaker_postmark_suppressions',$suppressions);
    if(empty($_POST))
        echo wp_kses($output, dcarr_kses_form());
}

function wpt_email_forwarder_recipients($forwarder, $depth = 0, &$seen = []) {
    $debug = isset($_GET['debug']) && $_GET['debug'];
    if($depth > 10)
        return [];
    $forwarder = strtolower(trim($forwarder));
    if(empty($forwarder) || strpos($forwarder,'@') === false)
        return [];
    if(isset($seen[$forwarder]))
        return [];
    $seen[$forwarder] = true;
    $address = explode('@',$forwarder,2);
    $mailbox = $address[0];
    $host = $address[1];
    $recipients = array();
    $unsubscribed = get_option('rsvpmail_unsubscribed');
    if(!is_array($unsubscribed))
        $unsubscribed = array();
    $hosts_and_subdomains = rsvpmaker_get_hosts_and_subdomains();
    if(!in_array($host,$hosts_and_subdomains['hosts']) && ($host != $hosts_and_subdomains['basedomain'])) {
        unset($seen[$forwarder]);
        return [];
    }
    $hosts = wpt_get_hosts();
    $subdomains = wpt_get_subdomains();
    $ffemails = (is_multisite()) ? get_blog_option(1,'findclub_emails') : get_option('findclub_emails');
    if(is_multisite()) {
        $blog_id = array_search($mailbox,$hosts);
        if($blog_id) {
            $slug = $mailbox;
        } else {
            $parts = explode('-',$mailbox);
            $subdomain = $parts[0];
            if(sizeof($parts) > 1)
                $slug = $parts[1];
            elseif(in_array($subdomain,$subdomains))
                $slug = 'members';
            else
                $slug = $mailbox;
            $blog_id = array_search($subdomain,$subdomains);
            if(!$blog_id && $mailbox == $hosts[0])
                $blog_id = 1;
        }
    }
    else {
        $blog_id = 1;
        $slug = $mailbox;
    }
    if($ffemails && is_array($ffemails))
        $finda_id = array_search($forwarder,$ffemails);
    else
        $finda_id = 0;
    if(!empty($finda_id)) {
        $blog_id = $finda_id;
        $forward_by_id = ($blog_id == 1)  ? get_option('wpt_forward_general') : get_blog_option($blog_id,'wpt_forward_general');
        if(is_array($forward_by_id)) {
            $recipients = $forward_by_id;
        }
    }
    if($slug == 'members') {
        $on = is_multisite() ? get_blog_option($blog_id,'member_distribution_list') : get_option('member_distribution_list');
        if($on) {
            $recipients = array_merge($recipients,wp4t_get_club_member_emails($blog_id));
            $listvars = (is_multisite() && $blog_id) ? get_blog_option($blog_id,'member_distribution_list_vars') : get_option('member_distribution_list_vars');
            if(!empty($listvars['additional']))
            foreach($listvars['additional'] as $email) {
                if(!in_array($email,$unsubscribed))
                    $recipients[] = $email;
            }    
        }
    }
    if('officers' == $slug) {
        $listvars = (is_multisite() && $blog_id) ? get_blog_option($blog_id,'officer_distribution_list_vars') : get_option('officer_distribution_list_vars');
        $officers = (is_multisite() && $blog_id) ? get_blog_option($blog_id,'wp4toastmasters_officer_ids') : get_option('wp4toastmasters_officer_ids');
        $on = is_multisite() ? get_blog_option($blog_id,'officer_distribution_list') : get_option('officer_distribution_list');
        if($on && $officers && is_array($officers)) {
            foreach($officers as $id) {
                $member = get_userdata($id);
                if($member && !empty($member->user_email)) {
                    $email = strtolower($member->user_email);
                    if(!in_array($email,$unsubscribed))
                        $recipients[] = $email;
                }
            }
            if(!empty($listvars['additional']))
            foreach($listvars['additional'] as $email) {
                if(!in_array($email,$unsubscribed))
                    $recipients[] = $email;
            }
        }
    }
    $slug_ids = wp4t_get_officer_slug_ids($blog_id);
    if(!empty($slug_ids[$slug]))
    {
        foreach($slug_ids[$slug] as $user_id) {
            if($user_id) {
                $officer = get_userdata($user_id);
                $recipients[] = $officer->user_email;
            }
        }
    }
    $custom_forwarders = (is_multisite()) ? get_blog_option($blog_id,'custom_forwarders') : get_option('custom_forwarders');
    if(!empty($custom_forwarders[$forwarder]))
    {
        $recipients = array_merge($custom_forwarders[$forwarder],$recipients);
    }
    $recipients = array_unique($recipients);
    $expanded = array();
    foreach($recipients as $recipient) {
        $recipient = strtolower(trim($recipient));
        if(empty($recipient))
            continue;
        $more = wpt_email_forwarder_recipients($recipient, $depth + 1, $seen);
        if(!empty($more)) {
            foreach($more as $m) {
                if(!in_array($m,$expanded))
                    $expanded[] = $m;
            }
        }
        elseif(!in_array($recipient,$expanded))
            $expanded[] = $recipient;
    }
    unset($seen[$forwarder]);
    return $expanded;
}

add_filter('rsvpmailer_mail','wpt_mail_forwarders');
function wpt_mail_forwarders($mail) {
    if(empty($mail['from']))
    {
        $mail['from'] = get_option('admin_email');
        do_action('rsvpmailer_missing_from_address',$mail);
    }
    $recipients = wpt_email_forwarder_recipients($mail['to']);
    if(empty($recipients))
        return $mail;
    else {
        $returnto = array_pop($recipients);
        foreach($recipients as $to) {
            $mail['to'] = $to;
            rsvpmailer($mail);
        }
        $mail['to'] = $returnto;
        return $mail;
    }
}

add_filter('rsvpmail_recipients_from_forwarders','wpt_slugs_to_recipients',10,4);
function wpt_slugs_to_recipients($recipients,$slug_and_id,$from,$addresses) {
    $slug = $slug_and_id['slug'];
    $blog_id = $slug_and_id['blog_id'];
    $eparts = rsvpmail_email_to_parts($slug_and_id['forwarder']);
    $custom_forwarders = (is_multisite()) ? get_blog_option($blog_id,'custom_forwarders') : get_option('custom_forwarders');
    foreach($addresses as $forwarder) {
        if(!empty($from) && ('members' == $slug)) {
            $on = (int) (is_multisite() && $blog_id) ? get_blog_option($blog_id,'member_distribution_list', true) : get_option('member_distribution_list', true);
            if(!$on)
                return;
            $listvars = (is_multisite() && $blog_id) ? get_blog_option($blog_id,'member_distribution_list_vars') : get_option('member_distribution_list_vars');
            $mrecipients = wp4t_get_club_member_emails($blog_id);
            $recipients = array_merge($mrecipients,$recipients);
            if(!empty($listvars['additional']))
            foreach($listvars['additional'] as $email) {
                $recipients[] = $email;
            }
            if((!in_array($from,$recipients) && !in_array($from,$listvars['whitelist'])) || in_array($from,$listvars['blocked']) ) {
                return 'BLOCKED';
            }
        }
        if(!empty($from) && ('officers' == $slug)) {
            $on = (int) (is_multisite()) ? get_blog_option($blog_id,'officer_distribution_list') : get_option('officer_distribution_list');
            if(!$on)
                return;
            $listvars = (is_multisite() && $blog_id) ? get_blog_option($blog_id,'officer_distribution_list_vars') : get_option('officer_distribution_list_vars');
            $officers = (is_multisite() && $blog_id) ? get_blog_option($blog_id,'wp4toastmasters_officer_ids') : get_option('wp4toastmasters_officer_ids');
            if($officers && is_array($officers)) {
                foreach($officers as $id) {
                    $member = get_userdata($id);
                    if($member) {
                        $email = strtolower($member->user_email);
                        $off[] = $email;
                    }
                }
                if(!empty($off))
                    $recipients = array_merge($off,$recipients);
            if(!empty($listvars['additional']))
            foreach($listvars['additional'] as $email) {
                $recipients[] = $email;
            }
    
            if((!in_array($from,$recipients) && !in_array($from,$listvars['whitelist'])) || in_array($from,$listvars['blocked']) ) {
                return 'BLOCKED';
            }
            }
        }
        if(('info' == $slug)) {
            if((strcasecmp($from,'BaseCamp@toastmasters.org') == 0) ) {
                $basecamp = ($blog_id == 1) ? get_option('wpt_forward_basecamp') : get_blog_option($blog_id,'wpt_forward_basecamp');    
            }
            if(isset($basecamp) && is_array($basecamp))
                return $basecamp;
            $forward_by_id = ($blog_id == 1)  ? get_option('wpt_forward_general') : get_blog_option($blog_id,'wpt_forward_general');
        
            if(is_array($forward_by_id))
                $recipients = array_merge($forward_by_id,$recipients);
        }
        $slug_ids = wp4t_get_officer_slug_ids($blog_id);
        if(!empty($slug_ids[$slug]))
        {
            foreach($slug_ids[$slug] as $user_id) {
                if($user_id) {
                    $officer = get_userdata($user_id);
                    $orecipients[] = $officer->user_email;
                }
            }
            if(!empty($orecipients))
                $recipients = array_merge($orecipients,$recipients);
        }
        if(!empty($forwarder) && !empty($custom_forwarders[$forwarder]))
        {
            if('admins@toastmost.org'==$forwarder && 'david@carrcommunications.com' != $emailobj->From)
                return array();
            $recipients = array_merge($recipients,$custom_forwarders[$forwarder]);
        }
    }
    $unsubscribed = get_option('rsvpmail_unsubscribed');
    if(!empty($recipients)) {
        if(is_array($unsubscribed))
            $recipients = wpt_remove_unsubscribed($recipients, $unsubscribed);
        $recipients = array_unique($recipients);
    }
    return $recipients;
}

add_filter('rsvpmail_slug_and_id','wpt_find_club_emails',10,2);
function wpt_find_club_emails($slug_and_id, $forwarder) {
    global $ffemails, $message_blog_id;
    $blog_id = 0;
    if(empty($ffemails))
        $ffemails = (is_multisite()) ? get_blog_option(1,'findclub_emails') : get_option('findclub_emails');
    if($ffemails && is_array($ffemails))
        $blog_id = array_search(trim($forwarder),$ffemails);
    if($blog_id) {
        $message_blog_id = $blog_id;
        $slug_and_id = array('slug' => 'info','blog_id' => $blog_id);
    }
    return $slug_and_id;
}

add_action('rsvpmail_relay_slug_and_id','wpt_handle_autoresponder',10,3);
function wpt_handle_autoresponder($slug_and_id,$forwarder,$emailobj) {
    global $ffemails;
    $slug = is_array($slug_and_id) ? $slug_and_id['slug'] : '';
    $finda_id = $blog_id = is_array($slug_and_id) ? $slug_and_id['blog_id'] : 0;
    $output = '';
    if($slug != 'info') {
        if(empty($ffemails))
            $ffemails = (is_multisite()) ? get_blog_option(1,'findclub_emails') : get_option('findclub_emails');
        if($ffemails && is_array($ffemails))
            $finda_id = array_search($forwarder,$ffemails);
        else
            $finda_id = 0;
        if($finda_id)
            $blog_id = $finda_id;
        if(!is_array($ffemails) || !in_array(strtolower($forwarder),$ffemails))
            return;
    }
    $from = $emailobj->From;
    $to = $emailobj->ToFull[0]->Email;
    preg_match_all('/[a-zA-Z_\-\.]+@[a-zA-Z_\-]+?\.[a-zA-Z_\-]{2,3}/',$emailobj->HtmlBody,$fcmatches);
    preg_match('/Email address:\s*([a-zA-Z_\-\.]+@[a-zA-Z_\-]+?\.[a-zA-Z_\-]{2,3})/',$emailobj->TextBody,$email_match);
    $findacontact = (empty($email_match[1])) ? '' : $email_match[1];
    if(strpos($from,'google.com') && strpos($emailobj->Subject,'Forward'))
    {
        foreach($fcmatches[0] as $email) {
            if(strpos($email,'google') || strpos($email,'findaclub'))
                continue;
            $contact = $email;
        }
        $hosts = wpt_get_hosts();
        $mail['fromname'] = (is_multisite()) ? get_option('blogname',true) : get_blog_option($blog_id,'blogname',true);
        $mail['html'] = '<p>Your website\'s Find-a-Club bot is forwarding this Google confirmation message back to you, allowing you to approve it yourself.</p>'."\n".$emailobj->HtmlBody.'<p>forwarder:'.$forwarder.' blog id '.$blog_id.'</p>';
        $mail['to'] = $contact;
        $mail['subject'] = 'Verify gmail forwarding for '.$to;
        rsvpmailer($mail);
        $output .= sprintf("<p>Forward %s gmail forwarding confirmation</p>", esc_html($forwarder));
        return $output;
    }
    if($findacontact)
    {
        $blog_id = $finda_id;
        wpt_email_handler_autoresponder ($findacontact, $from, $blog_id);
        $output .= sprintf('<p>autoresponder %s for %s, contact %s</p>', esc_html($finda_id), esc_html($forwarder), esc_html($contact));
    }
    
    $forward_by_id = ($blog_id == 1)  ? get_option('wpt_forward_general') : get_blog_option($blog_id,'wpt_forward_general');
    $basecamp = ($blog_id == 1) ? get_option('wpt_forward_basecamp') : get_blog_option($blog_id,'wpt_forward_basecamp');
    if(empty($basecamp))
        $basecamp = $forward_by_id;
    if(is_array($basecamp) && (strcasecmp($from,'BaseCamp@toastmasters.org') == 0) ) {
        $mail['html'] = $emailobj->HtmlBody;
        $mail['subject'] = $emailobj->Subject;
        $mail['from'] = $emailobj->From;
        $mail['fromname'] = (empty($emailobj->FromName)) ? $emailobj->From : $emailobj->FromName;
        foreach($basecamp as $fto) {
            $mail['to'] = $fto;
            rsvpmailer($mail);
        }
        $output .= sprintf('<p>forarded %s basecamp message to %s</p>', esc_html($forwarder), esc_html(var_export($fto,true)));
    }
    
    if(is_array($forward_by_id)) {
        $output .= sprintf('<p><strong>forward by id %s %s</strong></p>', esc_html($forwarder), esc_html(var_export($forward_by_id,true)));
        wpt_email_handler_qemail($qpost, $forward_by_id, $from, $fromname, $blog_id);
    }
    return $output;   
}

function wpt_get_consolidated_forwarders($blog_id, $subdomain, $domain) {
    $join = ($subdomain) ? '-' : '';
    $recipients = [];
    $slug_ids = wp4t_get_officer_slug_ids($blog_id);
    if($slug_ids) {
        foreach($slug_ids as $slug => $slug_id) {
            foreach($slug_id as $user_id) {
                if($user_id) {
                    $officer = get_userdata($user_id);
                    $recipients[$subdomain.$join.$slug.'@'.$domain][] = $officer->user_email;
                }
            }
        }
    }
    $forward_by_id = (is_multisite()) ? get_blog_option($blog_id,'wpt_forward_general') : get_option('wpt_forward_general');
    $basecamp = (is_multisite()) ? get_blog_option($blog_id,'wpt_forward_basecamp') : get_option('wpt_forward_basecamp');
    if($forward_by_id) {
        $ffemail = (is_multisite()) ? get_blog_option($blog_id,'findafriend_email') : get_option('findafriend_email');
        mail('david@carrcommunications.com','fwd options',"forward by id\n".var_export($forward_by_id,true),"\nbasecamp\n".var_export($basecamp,true)."\n\n".$ffemail);
        $recipients[$ffemail] = [];
        foreach($forward_by_id as $forwarder => $email) {
            if(empty($recipients[$email]))
                $recipients[$ffemail][] = $email;
            else
                foreach($recipients[$email] as $f)
                    $recipients[$ffemail][] = $f;
        }
    }
    if($basecamp) {
        $recipients[$subdomain.$join.'basecamp@'.$domain] = [];
        foreach($basecamp as $forwarder => $email) {
            if(empty($recipients[$email]))
                $recipients[$subdomain.$join.'basecamp@'.$domain][] = $email;
            else
                foreach($recipients[$email] as $f)
                    $recipients[$subdomain.$join.'basecamp@'.$domain][] = $f;
        }
    }
    $custom_forwarders = (is_multisite()) ? get_blog_option($blog_id,'custom_forwarders') : get_option('custom_forwarders');
    if(!empty($custom_forwarders))
    {
        foreach($custom_forwarders as $forwarder => $emails) {
            $recipients[$forwarder] = [];
            foreach($emails as $email) {
                if(!empty($recipients[$email])) {
                    $recipients[$forwarder] = array_merge($recipients[$forwarder], $recipients[$email]);
                }
                else {
                    $recipients[$forwarder][] = $email;
                }
            }
        }
    }
    $members_on = (is_multisite() && $blog_id) ? get_blog_option($blog_id,'member_distribution_list', true) : get_option('member_distribution_list', true);
    $officers_on = (is_multisite()) ? get_blog_option($blog_id,'officer_distribution_list') : get_option('officer_distribution_list');
    if($members_on) {
        $listvars = (is_multisite() && $blog_id) ? get_blog_option($blog_id,'member_distribution_list_vars') : get_option('member_distribution_list_vars');
        $list_email = ($subdomain) ? $subdomain.'@'.$domain : "members@".$domain;
        $recipients[$list_email] = wp4t_get_club_member_emails($blog_id);
        if(!empty($listvars['additional']))
        foreach($listvars['additional'] as $email) {
            $recipients[$list_email][] = $email;
        }
        $listvars[$list_email.'_whitelist'] = $listvars['whitelist'];
    }
    if($officers_on) {
        $listvars = (is_multisite() && $blog_id) ? get_blog_option($blog_id,'officer_distribution_list_vars') : get_option('officer_distribution_list_vars');
        $list_email = ($subdomain) ? $subdomain.'-officers@'.$domain : "officers@".$domain;
        $officers = (is_multisite() && $blog_id) ? get_blog_option($blog_id,'wp4toastmasters_officer_ids') : get_option('wp4toastmasters_officer_ids');
        if($officers && is_array($officers)) {
            foreach($officers as $id) {
                $member = get_userdata($id);
                if($member) {
                    $email = strtolower($member->user_email);
                    $recipients[$list_email][] = $email;
                }
            }
            if(!empty($listvars['additional']))
            foreach($listvars['additional'] as $email) {
                $recipients[$list_email][] = $email;
            }
            $recipients[$list_email.'_whitelist'] = $listvars['whitelist'];
        }
    }
    return $recipients;
}

add_shortcode('wp4t_consolidated_forwarders_test','wp4t_consolidated_forwarders_test');
function wp4t_consolidated_forwarders_test() {
    $forwarders = wpt_get_consolidated_forwarders(109,'op','toastmost.org');
    return '<pre>'.esc_html(var_export($forwarders,true)).'</pre>';   
}

add_filter('rsvpmail_email_match','wp4t_rsvpemail_match_findaclub',10,4);
function wp4t_rsvpemail_match_findaclub($to,$from,$breakdown,$emailobj) {
    rsvpmaker_testlog('findaclub_to',$to);
    rsvpmaker_testlog('findaclub_breakdown',$breakdown);
    preg_match('/[a-zA-Z0-9_\-\.]+@[a-zA-Z0-9_\-\.]+/',$emailobj->HtmlBody,$fcmatch);
    rsvpmaker_testlog('findaclub_matches',$fcmatch);
    rsvpmaker_testlog('findaclub_contact',$fcmatch[0]); 
    rsvpmaker_testlog('findaclub_email',$emailobj); 
    rsvpmaker_testlog('findaclub_subject',$emailobj->Subject); 
    rsvpmaker_testlog('findaclub_from',$from); 
    $ffemail = (is_multisite()) ? get_blog_option($breakdown['blog_id'],'findafriend_email') : get_option('findafriend_email');
    if($to == $ffemail) {
        $prefix = $breakdown['subdomain'] ? $breakdown['subdomain'].'-' : '';
        if(strpos($from,'asecamp@toastmasters.org'))
            $to = $prefix.'basecamp@'.$breakdown['domain'];
    }
    if(strpos($emailobj->Subject,'prospective member')) {
        rsvpmaker_testlog('clubleads-message-to',$fcmatch[0]);
        if(!empty($fcmatch[0])) {
            rsvpmaker_testlog('clubleads-message-triggered',$fcmatch[0]);
            wpt_email_handler_autoresponder ($fcmatch[0], $from, $breakdown['blog_id']);
        }
    }
    return $to;
}

add_action('profile_update','wpt_delete_forwarding_transient');
add_action('add_user_to_blog','wpt_delete_forwarding_transient');
function wpt_delete_forwarding_transient() {
    if(is_multisite())
        switch_to_blog(1);
    delete_transient('allforwarders_'.get_current_blog_id());
    if(is_multisite())
        restore_current_blog();
}

add_filter('rsvpmail_post_for_email','wpt_post_for_email');
function wpt_post_for_email($epost) {
    global $email_context,$post;
    $backup = $post;
    $email_context = true;
    if(strpos($epost->post_content,'wp:wp4toastmasters/role'))
    {
        $post = $epost;
        $epost->post_content = "\n\n".do_blocks($epost->post_content)."\n\n";
        $epost->post_content = preg_replace('/ - <a href="[^"]+">One-Click Signup<\/a>/','',$epost->post_content);
        $epost->post_content = str_replace('<div','<p',str_replace('</div>','</p>',$epost->post_content));
        $epost->post_content = preg_replace('/<p[^>]*>/',"<!-- wp:paragraph -->\n<p>",str_replace('</p>',"</p>\n<!-- /wp:paragraph -->\n\n",$epost->post_content));
        $epost->post_content = preg_replace('/<h3[^>]*>/',"<!-- wp:heading {\"level\":3} -->\n<h3>",str_replace('</h3>',"</h3>\n<!-- /wp:heading -->\n\n",$epost->post_content));
        $epost->post_content = preg_replace('/<span[^>]*>/','',str_replace('</span>','',$epost->post_content));
        $epost->post_content = preg_replace('/\n{3,}>/',"\n\n",$epost->post_content);
    }
    $post = $backup;
    return $epost;
}

function toastmasters_officer_single( $atts ) {
	$title                          = ( isset( $atts['title'] ) ) ? sanitize_text_field($atts['title']) : 'VP of Education';
	$wp4toastmasters_officer_ids    = get_option( 'wp4toastmasters_officer_ids' );
	$wp4toastmasters_officer_titles = get_option( 'wp4toastmasters_officer_titles' );
	$index                          = array_search( $title, $wp4toastmasters_officer_titles );
	if ( $index === false ) {
		return;
	}
	$officer_id = $wp4toastmasters_officer_ids[ $index ];
	$contact = '';
	if ( $officer_id ) {
		$userdata                       = get_userdata( $officer_id );
		$contactmethods['home_phone']   = esc_html__( 'Home Phone', 'rsvpmaker-for-toastmasters' );
		$contactmethods['work_phone']   = esc_html__( 'Work Phone', 'rsvpmaker-for-toastmasters' );
		$contactmethods['mobile_phone'] = esc_html__( 'Mobile Phone', 'rsvpmaker-for-toastmasters' );
		$contactmethods['user_email']   = esc_html__( 'Email', 'rsvpmaker-for-toastmasters' );
		$contact                        = '<div><strong>' . esc_html($title) . ': ' . esc_html($userdata->first_name) . ' ' . esc_html($userdata->last_name) . '</strong></div>';
		foreach ( $contactmethods as $name => $value ) {
			if ( strpos( $name, 'phone' ) && ! empty( $userdata->$name ) ) {
				$contact .= sprintf( "<div>%s: %s</div>\n", esc_html($value), esc_html($userdata->$name) );
			}
		}
		$contact .= sprintf( '<div>' . esc_html__( 'Email', 'rsvpmaker-for-toastmasters' ) . ': <a href="mailto:%s">%s</a></div>' . "\n", esc_attr($userdata->user_email), esc_html($userdata->user_email) );
	}
	return $contact;
}

function toastmasters_officer_email_by_title( $title, $site_id = 0 ) {
	$wp4toastmasters_officer_ids    = ($site_id) ? get_blog_option( $site_id, 'wp4toastmasters_officer_ids' ) : get_option( 'wp4toastmasters_officer_ids' );
	$wp4toastmasters_officer_titles = ($site_id) ? get_blog_option( $site_id,'wp4toastmasters_officer_titles' ) : get_option( 'wp4toastmasters_officer_titles' );
	$wp4toastmasters_officer_slugs = ($site_id) ? get_blog_option( $site_id,'wp4toastmasters_officer_titles' ) : get_option( 'wp4toastmasters_officer_slugs' );
	$index                          = array_search( $title, $wp4toastmasters_officer_titles );
	$slug_index                    = array_search( $title, $wp4toastmasters_officer_slugs );
	if ( $slug_index !== false ) {
		$officer_id = $wp4toastmasters_officer_ids[ $slug_index ];
	}
	elseif ( $index !== false ) {
		$officer_id = $wp4toastmasters_officer_ids[ $index ];
	}
	if(empty($officer_id))
		return;
	$userdata                       = get_userdata( $officer_id );
	if ( !empty($userdata->user_email) ) {
		return $userdata->user_email;
	}
}

function toastmasters_officer_email_array( $site_id = 0 ) {
	$wp4toastmasters_officer_ids    = ($site_id) ? get_blog_option( $site_id, 'wp4toastmasters_officer_ids' ) : get_option( 'wp4toastmasters_officer_ids' );
	$wp4toastmasters_officer_titles = ($site_id) ? get_blog_option( $site_id,'wp4toastmasters_officer_titles' ) : get_option( 'wp4toastmasters_officer_titles' );
	$wp4toastmasters_officer_slugs = ($site_id) ? get_blog_option( $site_id,'wp4toastmasters_officer_slugs' ) : get_option( 'wp4toastmasters_officer_slugs' );
	$dp = wpt_domain_prefix($site_id);
    $officer_emails = array();
    if(is_array($wp4toastmasters_officer_ids))
	foreach($wp4toastmasters_officer_ids as $index => $id) {
		if(!$id)
			continue;
		$userdata = get_userdata( $id );
		if ( !empty($userdata->user_email) && !strpos($userdata->user_email,'example.com') ) {
			$slug = strtolower($wp4toastmasters_officer_slugs[$index]);
			$officer_emails[$dp['prefix'].$slug.'@'.$dp['domain']] = $userdata->user_email;
		}
	}
	$officer_emails[$dp['prefix'].'admin@'.$dp['domain']] = ($site_id) ? get_blog_option( $site_id,'admin_email' ) : get_option( 'admin_email' );
	$officer_emails[$dp['prefix'].'info@'.$dp['domain']] = $officer_emails[$dp['prefix'].'admin@'.$dp['domain']];
	return $officer_emails;
}

add_filter('rsvpmailer_mail','wpt_check_local_forwarders',10,1);
function wpt_check_local_forwarders($mail) {
    if(empty($mail['to']) || empty($mail['blog_id']))
        return $mail;
    $mail['to'] = strtolower($mail['to']);
    $forwarders = wpt_flattened_forwarders($mail['blog_id']);
    if(!empty($forwarders[$mail['to']]))
        $mail['to'] = (sizeof($forwarders[$mail['to']]) > 1) ? $forwarders[$mail['to']] : $forwarders[$mail['to']][0];
    return $mail;
}

function wpt_flattened_forwarders($site_id = 0, $inloop = false) {
	$forwarders = array();
    $dp = wpt_domain_prefix($site_id);
	$officer_emails = toastmasters_officer_email_array($site_id);
    if(isset($_GET['debug']))
        printf('<p>officer emails for site %s</p><pre>%s</pre>', esc_html($site_id), esc_html(var_export($officer_emails,true)));
	foreach($officer_emails as $key => $value) {
		$forwarders[$key] = array($value);
	}
    $wpt_email_handler_custom_forwarders = ($site_id) ? get_blog_option($site_id,'custom_forwarders') : get_option('custom_forwarders');
    if(isset($_GET['debug']))
        printf('<p>custom forwarders for site %s</p><pre>%s</pre>', esc_html($site_id), esc_html(var_export($wpt_email_handler_custom_forwarders,true)));
    if(empty($wpt_email_handler_custom_forwarders))
        $wpt_email_handler_custom_forwarders = array();
    foreach($wpt_email_handler_custom_forwarders as $forwarder => $targets) 
    {
        if(!is_array($targets)) {
            $targets = array($targets);
        }
        foreach($targets as $target) {
            $target = trim($target);
            if(empty($target))
                continue;
            $target = strtolower($target);
            if(isset($officer_emails[$target])) {
                $target = $officer_emails[$target];
            }
            if(empty($forwarders[$forwarder]) || !in_array($target,$forwarders[$forwarder]))
                $forwarders[$forwarder][] = $target;
        }
    }
    if($site_id)
        update_blog_option($site_id,'flattened_forwarders',$forwarders);
    else
	    update_option('flattened_forwarders',$forwarders);
	return $forwarders;
}

add_action( 'admin_init', 'wpt_flattened_email_change' );
add_action('wpt_flattened_email_change', 'wpt_flattened_email_change_run');
function wpt_flattened_email_change() {
    if(isset($_GET['adminhash']))
        wp_schedule_single_event(strtotime("+2 minutes"), 'wpt_flattened_email_change');
}
function wpt_flattened_email_change_run() {
    $forwarders = wpt_flattened_forwarders();
    mail('david@carrcommunications.com','timed flattened forwarders updated',var_export($forwarders,true));
}

function wpt_all_flattened_forwarders() {
    if(is_multisite()) {
        switch_to_blog(1);
        $forwarders = isset($_GET['reset']) ? null : get_transient('all_flattened_forwarders');
        if(!is_array($forwarders))
             $forwarders = array();
        if(empty($forwarders)) {
            $forwarders = wpt_flattened_forwarders(1, true);
            $sites = get_sites(array('public' => 1, 'limit' => 1000, 'number' => 1000));
            foreach($sites as $site) {
                if($site->blog_id == 1)
                    continue;
                $local_forwarders = wpt_flattened_forwarders($site->blog_id, true);
                if(isset($_GET['debug'])) {
                    printf('<p>checking site %s</p><pre>', esc_html($site->blog_id));
                    echo esc_html(print_r($local_forwarders, true));
                    echo '</pre>';
                }
                $forwarders = array_merge($forwarders,$local_forwarders);
                if(isset($_GET['debug'])) {
                    echo '<pre> forwarders after merge'."\n";
                    echo esc_html(print_r($forwarders, true));
                    echo '</pre>';                    
                }
                if(isset($_GET['debug']))
                    printf('<p><strong>added %s forwarders from %s</strong></p><pre>%s</pre>', esc_html(sizeof($local_forwarders)), esc_html($site->domain), esc_html(var_export($local_forwarders,true)));
            }
            set_transient('all_flattened_forwarders',$forwarders, HOUR_IN_SECONDS);
            restore_current_blog();
        }
    }
    else 
        $forwarders = wpt_flattened_forwarders();
    if(isset($_GET['debug']))
        printf('<p>Total flattened forwarders %s</p><pre>%s</pre>', esc_html(sizeof($forwarders)), esc_html(var_export($forwarders,true)));
    return $forwarders;
}

function wpt_forwarder_sync_manifest_enabled() {
    if ( function_exists( 'rsvpmaker_forwarder_sync_manifest_enabled' ) ) {
        return rsvpmaker_forwarder_sync_manifest_enabled();
    }
    if ( is_multisite() ) {
        return (bool) get_site_option( 'wpt_forwarder_sync_manifest_enabled' );
    }
    return (bool) get_option( 'wpt_forwarder_sync_manifest_enabled' );
}

function wpt_set_forwarder_sync_manifest_enabled( $enabled ) {
    if ( function_exists( 'rsvpmaker_set_forwarder_sync_manifest_enabled' ) ) {
        return rsvpmaker_set_forwarder_sync_manifest_enabled( $enabled );
    }
    $enabled = $enabled ? 1 : 0;
    if ( is_multisite() ) {
        update_site_option( 'wpt_forwarder_sync_manifest_enabled', $enabled );
    } else {
        update_option( 'wpt_forwarder_sync_manifest_enabled', $enabled );
    }
}

add_action( 'admin_init', 'wpt_forwarder_sync_manifest_schedule' );
function wpt_forwarder_sync_manifest_schedule() {
    if ( function_exists( 'rsvpmaker_forwarder_sync_manifest_schedule' ) ) {
        return rsvpmaker_forwarder_sync_manifest_schedule();
    }
    $hook = 'wpt_export_forwarder_sync_manifest_event';
    $enabled = wpt_forwarder_sync_manifest_enabled();
    $next = wp_next_scheduled( $hook );

    if ( $enabled && ! $next ) {
        wp_schedule_event( time() + 300, 'hourly', $hook );
    }

    if ( ! $enabled && $next ) {
        wp_unschedule_event( $next, $hook );
    }
}

add_action( 'wpt_export_forwarder_sync_manifest_event', 'wpt_export_forwarder_sync_manifest' );
function wpt_export_forwarder_sync_manifest() {
    if ( function_exists( 'rsvpmaker_export_forwarder_sync_manifest' ) ) {
        return rsvpmaker_export_forwarder_sync_manifest();
    }
    $manifest = array(
        'schema_version'              => 1,
        'generated_at_gmt'            => gmdate( 'c' ),
        'managed_by'                  => 'rsvpmaker-for-toastmasters',
        'protected_catch_all_domains' => array(),
        'aliases'                     => array(),
        'managed_aliases'             => array(),
    );

    $site_ids = array( get_current_blog_id() );
    if ( is_multisite() ) {
        $site_ids = array();
        $sites = get_sites( array( 'limit' => 1000, 'number' => 1000 ) );
        foreach ( $sites as $site ) {
            $site_ids[] = (int) $site->blog_id;
        }
    }

    foreach ( $site_ids as $site_id ) {
        if ( is_multisite() ) {
            switch_to_blog( $site_id );
        }

        $domain = wpt_get_site_domain( $site_id );
        if ( ! empty( $domain ) && ! in_array( $domain, $manifest['protected_catch_all_domains'] ) ) {
            $manifest['protected_catch_all_domains'][] = $domain;
        }

        $custom_forwarders = get_option( 'custom_forwarders' );
        if ( is_array( $custom_forwarders ) && ! empty( $custom_forwarders ) ) {
            $flattened = wpt_flattened_forwarders( $site_id, true );
            foreach ( $custom_forwarders as $forwarder => $targets ) {
                $forwarder = strtolower( trim( $forwarder ) );
                if ( empty( $forwarder ) || ! rsvpmail_contains_email( $forwarder ) ) {
                    continue;
                }

                $resolved = wpt_forwarder_recipients_test( $forwarder, $flattened );
                if ( empty( $resolved ) || ! is_array( $resolved ) ) {
                    $resolved = ( is_array( $targets ) ) ? $targets : array( $targets );
                }

                $clean_targets = array();
                foreach ( $resolved as $target ) {
                    $target = strtolower( trim( $target ) );
                    if ( empty( $target ) || $target === $forwarder || strpos( $target, '@' ) === false ) {
                        continue;
                    }
                    if ( ! in_array( $target, $clean_targets ) ) {
                        $clean_targets[] = $target;
                    }
                }

                if ( empty( $clean_targets ) ) {
                    continue;
                }

                sort( $clean_targets );
                $manifest['aliases'][ $forwarder ] = $clean_targets;
            }
        }

        if ( is_multisite() ) {
            restore_current_blog();
        }
    }

    sort( $manifest['protected_catch_all_domains'] );
    ksort( $manifest['aliases'] );
    $manifest['managed_aliases'] = array_keys( $manifest['aliases'] );

    $main_switched = false;
    if ( is_multisite() && function_exists( 'get_main_site_id' ) && get_current_blog_id() !== (int) get_main_site_id() ) {
        switch_to_blog( (int) get_main_site_id() );
        $main_switched = true;
    }

    $upload = wp_upload_dir();
    $dir = trailingslashit( $upload['basedir'] ) . 'forwarder-sync';
    if ( ! file_exists( $dir ) ) {
        wp_mkdir_p( $dir );
    }
    $path = trailingslashit( $dir ) . 'aliases-manifest.json';
    $json = wp_json_encode( $manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
    if ( ! empty( $json ) ) {
        file_put_contents( $path, $json );
    }

    if ( is_multisite() ) {
        update_site_option( 'wpt_forwarder_sync_manifest_last_run', time() );
        update_site_option( 'wpt_forwarder_sync_manifest_path', $path );
    } else {
        update_option( 'wpt_forwarder_sync_manifest_last_run', time() );
        update_option( 'wpt_forwarder_sync_manifest_path', $path );
    }

    if ( $main_switched ) {
        restore_current_blog();
    }

    return $path;
}

function wpt_domain_prefix( $site_id = 0 ) {
    if ( function_exists( 'rsvpmaker_domain_prefix' ) ) {
        return rsvpmaker_domain_prefix( $site_id );
    }
	$url = ($site_id && is_multisite()) ? get_blog_option( $site_id,'siteurl' ) : get_option( 'siteurl' );
	$domain = parse_url(strtolower($url), PHP_URL_HOST);
	$dp = explode('.',$domain);
	$prefix = '';
	if(sizeof($dp) > 2)
		$prefix = array_shift($dp).'-';
    if('www-' == $prefix)
        $prefix = '';
	$base_domain = implode('.',$dp);
	return array('prefix' => $prefix, 'domain' => $base_domain);
}