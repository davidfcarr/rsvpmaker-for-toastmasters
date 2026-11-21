<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
* Speech and role history
*/
function wp4t_history_filter_state( $where, $user_id = 0, $date_filter_on_by_default = true ) {
    global $wpdb;

    $filters      = array();
    $allchecked   = '';
    $notallchecked = '';
    $datechecked  = '';
    $nodatechecked = '';
    $domain       = sanitize_text_field( $_SERVER['SERVER_NAME'] );
    $date         = date( 'Y-m-d', strtotime( '-1 year' ) );

    if ( isset( $_GET['limit'] ) ) {
        $limit = sanitize_text_field( $_GET['limit'] );
        if ( 'all' === $limit ) {
            $limitsql = '';
        } else {
            $limit = absint( $limit );
            if ( empty( $limit ) ) {
                $limit = 100;
            }
            $limit    = min( 500, $limit );
            $limitsql = ' LIMIT 0,' . $limit;
        }
    } else {
        $limit    = 100;
        $limitsql = ' LIMIT 0,' . $limit;
    }

    if ( empty( $_GET['all'] ) ) {
        $notallchecked = checked( true, true, false );
        $where        .= $wpdb->prepare( ' AND domain=%s ', $domain );
        $filters[]     = 'for all member clubs on this website';
    } else {
        $allchecked = checked( true, true, false );
        $filters[]  = 'for clubs on this website';
    }

    if ( $user_id ) {
        $where     .= ' AND user_id=' . absint( $user_id ) . ' ';
        $filters[]  = 'filtered by user';
    }

    if ( $date_filter_on_by_default ) {
        if ( ! isset( $_GET['datefilter'] ) || ( ! empty( $_GET['datefilter'] ) && ! empty( $_GET['since'] ) ) ) {
            $datechecked = checked( true, true, false );
            if ( ! empty( $_GET['since'] ) ) {
                $requested_since = sanitize_text_field( $_GET['since'] );
                if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $requested_since ) ) {
                    $date = $requested_since;
                }
            }
            $where .= $wpdb->prepare( ' AND datetime > %s ', $date );
            $filters[] = ' more recent than ' . $date;
        } else {
            $nodatechecked = checked( true, true, false );
            $filters[] = 'not filtered by date';
        }
    } else {
        if ( ! empty( $_GET['datefilter'] ) && ! empty( $_GET['since'] ) ) {
            $datechecked = checked( true, true, false );
            $requested_since = sanitize_text_field( $_GET['since'] );
            if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $requested_since ) ) {
                $date = $requested_since;
            }
            $where .= $wpdb->prepare( ' AND datetime > %s ', $date );
            $filters[] = ' more recent than ' . $date;
        } else {
            $nodatechecked = checked( true, true, false );
            $filters[] = 'not filtered by date';
        }
    }

    $since = ! empty( $_GET['since'] ) ? sanitize_text_field( $_GET['since'] ) : $date;

    return array(
        'where'          => $where,
        'filters'        => $filters,
        'allchecked'     => $allchecked,
        'notallchecked'  => $notallchecked,
        'datechecked'    => $datechecked,
        'nodatechecked'  => $nodatechecked,
        'limit'          => $limit,
        'limitsql'       => $limitsql,
        'date'           => $date,
        'since'          => $since,
    );
}


function wp4t_history_report_sql( $report_type, $history_table, $speech_history_table, $where, $limitsql ) {
    global $wpdb;
    if ( empty( $report_type ) ) {
        $report_type = 'latest';
    }

    $history_table_escaped = $wpdb->prepare('%i', $history_table);
    $speech_table_escaped = $wpdb->prepare('%i', $speech_history_table);

    switch ( $report_type ) {
        case 'path':
            // Only select needed fields for path grouping, avoid unnecessary JOIN data
            return "SELECT h.user_id, sh.manual, COUNT(sh.manual) as tally FROM $history_table_escaped h LEFT JOIN $speech_table_escaped sh ON h.id = sh.history_id " . $where . " GROUP BY h.user_id, sh.manual ORDER BY h.user_id, sh.manual";
        case 'countbyrole':
            // Get counts from history only, no need for speech_history JOIN for this aggregate
            return "SELECT user_id, role, COUNT(*) as tally, GROUP_CONCAT(DISTINCT DATE(datetime) ORDER BY DATE(datetime) DESC SEPARATOR ', ') as dates FROM $history_table_escaped " . $where . " GROUP BY user_id, role ORDER BY user_id, role";
        case 'countspeeches':
            // Count speeches from history only
            return "SELECT user_id, role, COUNT(*) as tally FROM $history_table_escaped " . $where . " GROUP BY user_id ORDER BY tally DESC " . esc_sql( $limitsql );
        case 'mostactive':
            // Count roles from history only
            return "SELECT user_id, COUNT(role) as tally FROM $history_table_escaped " . $where . " GROUP BY user_id ORDER BY COUNT(role) DESC " . esc_sql( $limitsql );
        case 'speaker':
        case 'latest':
        default:
            // For speaker/latest detail view, need full JOIN for metadata
            return "SELECT h.*, sh.manual, sh.title, sh.project FROM $history_table_escaped h LEFT JOIN $speech_table_escaped sh ON h.id = sh.history_id " . $where . " ORDER BY h.datetime DESC " . esc_sql( $limitsql );
    }
}

function wp4toastmasters_history() {
    $nonce = wp_create_nonce( 'wp4t_tm_export' );
	$timelord = rsvpmaker_nonce('query');
	$export_link = sprintf( '<a href="%s?page=%s&wp4t_tm_export=%s&%s">Export Summary</a>', esc_url( admin_url( 'admin.php' ) ), 'import_export', esc_attr( $nonce ), esc_attr( $timelord ) );
	$export_role = sprintf( '<a href="%s?page=%s&wp4t_tm_export=%s&%s&role=1">Export Role Report</a>', esc_url( admin_url( 'admin.php' ) ), 'import_export', esc_attr( $nonce ), esc_attr( $timelord ) );
    $sidebar = sprintf('<div>Export Options (Spreadsheet/CSV)<br>%s<br>%s</div>', wp_kses($export_link , dcarr_kses_form()), wp_kses($export_role , dcarr_kses_form()) );
    wpt_rsvpmaker_admin_heading(__('Reports','rsvpmaker-for-toastmasters'),__FUNCTION__,'',$sidebar);
    $last_update_all = get_transient('tm_history_update_all');
    if(empty($_GET['rsvp_print']) && (empty($last_update_all) || isset($_GET['refresh_cache']))) {
        wp4t_update_user_role_archive_all();
        set_transient('tm_history_update_all',time(),12 * HOUR_IN_SECONDS);
    }
    global $wpdb, $rsvp_options, $current_user, $page;
    $history_table = $wpdb->base_prefix.'tm_history';
    $speech_history_table = $wpdb->base_prefix.'tm_speech_history';
    $members = wp4t_get_club_members();

if(is_multisite()) {
    $history_cache_updated = isset($_GET['refresh_cache']) ? 0 : get_transient('tm_history_cache_updated');
	$history_table_core = $history_table;
    $history_table = $wpdb->prefix.'tm_history_cache';
    if(empty($history_cache_updated) || isset($_GET['refresh_cache'])) {
    printf('<p>%s</p>', esc_html__('Updating role history cache','rsvpmaker-for-toastmasters'));
    $sql = "CREATE TABLE `$history_table` (
	`id` int(11) NOT NULL,
	`role` varchar(100) NOT NULL,
	`datetime` datetime NOT NULL,
	`rolecount` smallint(6) NOT NULL,
	`domain` varchar(255) NOT NULL,
	`user_id` int(11) NOT NULL,
	`post_id` int(11) NOT NULL,
	`metadata` text,
	`timestamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	PRIMARY KEY  (`id`),
	KEY `user_id` (`user_id`),
	KEY `role` (`role`),
	KEY `datetime` (`datetime`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8;
  ";
	dbDelta( $sql );
    $member_ids = [];
    foreach($members as $member)
        $member_ids[] = absint( $member->ID );
    
    if ( ! empty( $member_ids ) ) {
        $placeholders = implode( ',', array_fill( 0, count( $member_ids ), '%d' ) );
        $syncwhere = 'WHERE 1 AND (user_id IN (' . $placeholders . '))';
    } else {
        $syncwhere = 'WHERE 1 AND (1=0)';
    }
    $last_update = $wpdb->get_var( $wpdb->prepare( "SELECT MAX(timestamp) from $history_table" ) );
    if(empty($last_update))
        $last_update = '2000-01-01 00:00:00';
    $sql = $wpdb->prepare("SELECT * from %i WHERE 1 AND (user_id IN (" . implode(',', array_fill(0, count($member_ids), '%d')) . ")) AND timestamp > %s ORDER BY datetime DESC", $history_table_core, ...array_merge($member_ids, [$last_update]));
    $results = $wpdb->get_results($sql);
    printf('<p>%s %d %s</p>', esc_html__('Processing','rsvpmaker-for-toastmasters'), esc_html( absint( sizeof($results) ) ), esc_html__('new records','rsvpmaker-for-toastmasters'));
    foreach($results as $row) {
        $sql = $wpdb->prepare("INSERT INTO %i SET id=%d, domain=%s, role=%s, rolecount=%s, datetime=%s, user_id=%d, post_id=%d, metadata=%s", $history_table, $row->id, $row->domain, $row->role, $row->rolecount, $row->datetime, $row->user_id, $row->post_id, $row->metadata);
        $wpdb->query($sql);
    }
    set_transient('tm_history_cache_updated',time(),12 * HOUR_IN_SECONDS);
    }
    else
        printf('<p>%s %s <a href="%s">(%s)</a></p>', esc_html__('Cache updated','rsvpmaker-for-toastmasters'), esc_html( rsvpmaker_date($rsvp_options['long_date'].' '.$rsvp_options['time_format'], $history_cache_updated) ), esc_url( admin_url('admin.php?page=toastmasters_reports&refresh_cache=1') ), esc_html__('Refresh Cache','rsvpmaker-for-toastmasters'));
}

    $startover = isset($_GET['startover']);
    $output = '';
    $where = ' WHERE 1 ';
    if(isset($_GET['user_id'])) {
        $user_id = intval($_GET['user_id']);
    }
    else {
        $user_id = ('wp4t_my_progress_report' == $_GET['page']) ? $current_user->ID : 0;
    }
        $speakerchecked = '';
        $pathchecked = '';
        $countbyrolechecked = '';
        $countspeecheschecked = '';
        $mostactivechecked = '';
        $latestchecked = '';

        $filter_state = wp4t_history_filter_state( $where, $user_id, true );
        $where        = $filter_state['where'];
        $filters      = $filter_state['filters'];
        $allchecked   = $filter_state['allchecked'];
        $notallchecked = $filter_state['notallchecked'];
        $datechecked  = $filter_state['datechecked'];
        $nodatechecked = $filter_state['nodatechecked'];
        $limit        = $filter_state['limit'];
        $limitsql     = $filter_state['limitsql'];
        $date         = $filter_state['date'];
        if(isset($_GET['type']) && ($_GET['type'] == 'speaker'))
        {
            $speakerchecked = checked( true, true, false );
            $where .= $wpdb->prepare( " AND role LIKE %s ", '%' . $wpdb->esc_like('Speaker') . '%' );
            $filters[] = 'speaker roles only';
            $sql = wp4t_history_report_sql( 'speaker', $history_table, $speech_history_table, $where, $limitsql );
            $results = $wpdb->get_results($sql);
            foreach($results as $row) {
                $temp = sprintf('<p><strong>%s</strong>, %s %s %s</p>', esc_html( wp4t_get_member_name( $row->user_id ) ), esc_html( $row->role ), esc_html( rsvpmaker_date( $rsvp_options['long_date'], rsvpmaker_strtotime( $row->datetime ) ) ), esc_html( $row->domain ) );
                $temp .= sprintf('<p class="speech_details">Title: <em>%s</em>, Path/Level: %s, Project: %s</p>', esc_html( $row->title ), esc_html( $row->manual ), esc_html( $row->project ) );
                $output .= $temp;
                if(!empty($row->manual)) {
                    $index = (strpos($row->manual,'Level')) ? ' '.$row->manual : $row->manual;//pathways at top of list
                    $manualsort[$index] = $temp;
                }
            }
            if(!empty($manualsort)) {
            ksort($manualsort);
            foreach($manualsort as $manual => $content)
                $output .= '<h2>' . esc_html( $manual ) . '</h2>' . $content;
            }
            $output .= '<p>Sort by manual not found</p>';
        }
        elseif(isset($_GET['type']) && ($_GET['type'] == 'path'))
        {
            $pathchecked = checked( true, true, false );
            $filters[] = 'speech by path';
            $where .= $wpdb->prepare(" AND role LIKE %s ", $wpdb->esc_like('Speaker'));
            $sql = wp4t_history_report_sql( 'path', $history_table, $speech_history_table, $where, $limitsql );
            $results = $wpdb->get_results($sql);
            $msort = array();
            if ( ! empty( $results ) ) {
                foreach($results as $row) {
                    $index = wp4t_name_index($row->user_id);
                    if(empty($msort[$index]))
                        $msort[$index] = '';
                    $msort[$index] .= sprintf('<p><strong>%s</strong>, %s <strong>%s</strong></p>', esc_html( wp4t_get_member_name( $row->user_id ) ), esc_html( $row->manual ), esc_html( $row->tally ) );
                }
                ksort($msort);
                $output .= implode("\n",$msort);
            } else {
                $output .= '<p>' . esc_html__( 'No speech history found matching filters', 'rsvpmaker-for-toastmasters' ) . '</p>';
            }
        }
        elseif(isset($_GET['type']) && ($_GET['type'] == 'countbyrole'))
        {
            $countbyrolechecked = checked( true, true, false );
            $filters[] = 'count by member, by role';
            $sql = wp4t_history_report_sql( 'countbyrole', $history_table, $speech_history_table, $where, $limitsql );
            $results = $wpdb->get_results($sql);
            $msort = array();
            if ( ! empty( $results ) ) {
                foreach($results as $row) {
                    $index = wp4t_name_index($row->user_id);
                    if(empty($msort[$index]))
                        $msort[$index] = '';
                    $msort[$index] .= sprintf('<p><strong>%s</strong>, %s %s (%s)</p>', esc_html( wp4t_get_member_name( $row->user_id ) ), esc_html( $row->role ), esc_html( $row->tally ), esc_html( $row->dates ) );
                }
                ksort($msort);
                $output .= implode("\n",$msort);
            } else {
                $output .= '<p>' . esc_html__( 'No role history found matching filters', 'rsvpmaker-for-toastmasters' ) . '</p>';
            }
        }
        elseif(isset($_GET['type']) && ($_GET['type'] == 'countspeeches'))
        {
            $countspeecheschecked = checked( true, true, false );
            $filters[] = 'count speeches';
            $where .= $wpdb->prepare(" AND role = %s ", 'speaker');
            $sql = wp4t_history_report_sql( 'countspeeches', $history_table, $speech_history_table, $where, $limitsql );
            $results = $wpdb->get_results($sql);
            foreach($results as $row) {
                $output .= sprintf('<p><strong>%s</strong>, %s %s</p>', esc_html( wp4t_get_member_name( $row->user_id ) ), esc_html( $row->role ), esc_html( $row->tally ) );
            }
        }
        elseif(isset($_GET['type']) && ($_GET['type'] == 'mostactive'))
        {
            $mostactivechecked = checked( true, true, false );
            $filters[] = 'count by most active';
            $sql = wp4t_history_report_sql( 'mostactive', $history_table, $speech_history_table, $where, $limitsql );
            $results = $wpdb->get_results($sql);
            foreach($results as $row) {
                $output .= sprintf('<p><strong>%s</strong>, %s total roles</p>', esc_html( wp4t_get_member_name( $row->user_id ) ), esc_html( $row->tally ) );
            }
        }
        else {
            $latestchecked = checked( true, true, false );
            $filters[] = '100 most recent';
            $sql = wp4t_history_report_sql( 'latest', $history_table, $speech_history_table, $where, $limitsql );
            $results = $wpdb->get_results($sql);
            foreach($results as $row) {
                $role = str_replace('role ','',$row->role);
                $output .= sprintf('<p><strong>%s</strong>, %s %s %s</p>', esc_html( wp4t_get_member_name( $row->user_id ) ), esc_html( translate( $role, 'rsvpmaker-for-toastmasters' ) ), esc_html( rsvpmaker_date( $rsvp_options['long_date'], rsvpmaker_strtotime( $row->datetime ) ) ), esc_html( $row->domain ) );
                if(strpos($row->role,'peaker'))
                    $output .= sprintf('<p class="speech_details">Title: <em>%s</em>, Path/Level: %s, Project: %s</p>', esc_html( $row->title ), esc_html( $row->manual ), esc_html( $row->project ) );
            }    
        }
    $since = $filter_state['since'];
    if(empty($_GET['rsvp_print'])) {
        printf('<p>%s %s</p>', esc_html__('Active filters:', 'rsvpmaker-for-toastmasters'), esc_html( implode(', ', $filters) ) );
        printf('<form method="get" action="%s">
        <p>%s</p>
        <input type="hidden" name="page" value="toastmasters_reports" >
        Available filters: <br>
        <input type="radio" name="type" value="latest" %s> Latest <input type="radio" name="type" value="speaker" %s> Speeches <input type="radio" name="type" value="path" %s> Speeches by manual/path &amp; level <input type="radio" name="type" value="mostactive" %s> Most Active <input type="radio" name="type" value="countbyrole" %s> Count by role <input type="radio" name="type" value="countspeeches" %s> Count speeches<br>
        <input type="radio" name="all" value="0" %s> Just for this club website <input type="radio" name="all" value="1" %s> Include data from other clubs (where available)<br>
        <input type="radio" name="datefilter" value="0" %s> Not filtered by date <input type="radio" name="datefilter" value="1" %s> Filtered by date &gt; <input type="text" name="since" value="%s" > (YEAR-MONTH-DATE)<br>
        Up to <select name="limit"><option value="%s">%s</option> records
        <option value="100">100</option>
        <option value="200">200</option>
        <option value="300">300</option>
        <option value="400">400</option>
        <option value="500">500</option>
        <option value="all">%s</option>
        </select><br>
        <button>' . esc_html__( 'Filter', 'rsvpmaker-for-toastmasters' ) . '</button>
        </form>', esc_url( admin_url('admin.php') ), wp_kses( wp4t_awe_user_dropdown('user_id',$user_id, true, 'All Members'), dcarr_kses_form() ), wp_kses( $latestchecked, dcarr_kses_form() ), wp_kses( $speakerchecked, dcarr_kses_form() ), wp_kses( $pathchecked, dcarr_kses_form() ), wp_kses( $mostactivechecked, dcarr_kses_form() ), wp_kses( $countbyrolechecked, dcarr_kses_form() ), wp_kses( $countspeecheschecked, dcarr_kses_form() ), wp_kses( $notallchecked, dcarr_kses_form() ), wp_kses( $allchecked, dcarr_kses_form() ), wp_kses( $nodatechecked, dcarr_kses_form() ), wp_kses( $datechecked, dcarr_kses_form() ), esc_attr( $since ), esc_attr( $limit ), esc_html( $limit ), esc_html__('No limit','rsvpmaker-for-toastmasters') );
        if(!isset($_GET['refresh_cache']))
        printf('<p>Missing records? <a href="%s">%s</a></p>', esc_url( admin_url('admin.php?page=toastmasters_reports&refresh_cache=1') ), esc_html__('Refresh','rsvpmaker-for-toastmasters') );
    }
    echo wp_kses( $output, dcarr_kses_form() );
}
function wp4toastmasters_history_edit() {
    echo '<h1>Edit Records</h1>';
    global $wpdb, $rsvp_options, $current_user, $page;
    $history_table = $wpdb->base_prefix.'tm_history';
    $speech_history_table = $wpdb->base_prefix.'tm_speech_history';
    if(isset($_POST['confirmed_delete'])) {
        foreach($_POST['confirmed_delete'] as $id)
        {
            $id = absint( $id );
            if ( ! $id ) {
                continue;
            }
            $wpdb->query( $wpdb->prepare( "DELETE FROM $history_table WHERE id=%d", $id ) );
            $wpdb->query( $wpdb->prepare( "DELETE FROM $speech_history_table WHERE history_id=%d", $id ) );
            printf('<p>%s %d</p>', esc_html__('Deleted:', 'rsvpmaker-for-toastmasters'), absint($id) );
        }
    }
    if(isset($_POST['editor_assign'])) {
        foreach($_POST['editor_assign'] as $key => $value)
        {
            $role = wp4t_clean_role($key);
            $id = absint( preg_replace('/[^0-9]/','',$key) );
            $value = absint( $value );
            printf('<p>%s %s %s</p>', esc_html__('Updating', 'rsvpmaker-for-toastmasters'), esc_html( $role ), esc_html( (string) $id ) );
            $sql = $wpdb->prepare( "UPDATE %i SET user_id=%d WHERE id=%d", $history_table, $value, $id );
            $wpdb->query($sql);
            if('Speaker' == $role)
            {
                $manual = sanitize_text_field($_POST['_manual'][$key]);
                $project_key = sanitize_text_field($_POST['_project'][$key]);
                $project = wp4t_get_project_text($project_key);
                $title = sanitize_text_field(stripslashes($_POST['_title'][$key]));
                $intro = wp_kses(stripslashes($_POST['_intro'][$key]), dcarr_kses_form());
                $sql = $wpdb->prepare("UPDATE %i SET manual=%s, project_key=%s, project=%s, title=%s, intro=%s WHERE history_id=%d", $speech_history_table, $manual,$project_key,$project,$title,$intro,$id);
                $wpdb->query($sql);
            }
        }
    }
    if(isset($_POST['select'])) {
        foreach($_POST['select'] as $item){
            $p = explode(':',sanitize_text_field($item));
            if($p[0] == 'edit') 
                $edit[] = intval($p[1]);
            else
                $delete[] = intval($p[1]);
        }
        if(!empty($edit) || !empty($delete))
        printf('<h3>Form Starts Here</h3><form method="post" action="%s">', esc_url( admin_url('admin.php?page=wp4toastmasters_history_edit') ) );
        if(!empty($edit)) {
            foreach($edit as $history_id) {
                $history_id = absint( $history_id );
                $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $history_table LEFT JOIN $speech_history_table ON $history_table.id = $speech_history_table.history_id WHERE id=%d", $history_id ) );
                if ( ! $row ) {
                    continue;
                }
                $role = $row->role;
                $field = '_role_'.str_replace(' ','_',$role).'_'.$row->id;
                $detailsform = '';
                if($role == 'Speaker') {
                    $detailsform = wp4t_speaker_details_history($row->post_id, $field, $row, $row->id );
                }
                $wp4t_awe_user_dropdown = wp4t_awe_user_dropdown( $field, $row->user_id );
                printf('<div><h3>%s</h3><div> %s %s </div></div>', esc_html( $role ), wp_kses($wp4t_awe_user_dropdown , dcarr_kses_form()), wp_kses($detailsform , dcarr_kses_form()) );
            }
        }
        if(!empty($delete)) {
            echo '<h3>' . esc_html__('Confirm: Delete These Records?','rsvpmaker-for-toastmasters') . '</h3>';
            foreach($delete as $history_id) {
                $history_id = absint( $history_id );
                $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $history_table WHERE id=%d", $history_id ) );
                if ( ! $row ) {
                    continue;
                }
                printf('<p><input type="checkbox" name="confirmed_delete[]" value="%s" ' . checked( true, true, false ) . '> %s %s %s</p>', esc_attr( $row->id ), esc_html( wp4t_get_member_name( $row->user_id ) ), esc_html( $row->role ), esc_html( $row->datetime ) );
            }
        }
        printf('<p><button style="font-size: larger;">%s</button></p></form>', esc_html__('Submit Edits','rsvpmaker_for_toastmasters'));
    }
    if(!empty($_POST['select']))
       {
        printf('<p><a href="%s">%s</a></p>', esc_url( admin_url('admin.php?page=wp4toastmasters_history_edit') ), esc_html__('Refresh','rsvpmaker-for-toastmasters'));
        return;
       } 
    $output = '<h2>Select Records</h2>';
    if(isset($_REQUEST['user_id']))
        $user_id = intval($_REQUEST['user_id']);
    else
        $user_id = 0;
        $members = wp4t_get_club_members();
        $member_ids = [];
        foreach($members as $member)
            $member_ids[] = absint( $member->ID );
        if ( ! empty( $member_ids ) ) {
            $placeholders = implode( ',', array_fill( 0, count( $member_ids ), '%d' ) );
            $where = "WHERE 1 AND (user_id IN ($placeholders))";
            $where = $wpdb->prepare( $where, ...$member_ids );
        } else {
            $where = 'WHERE 1 AND (1=0)';
        }
        $allchecked = '';
        $notallchecked = '';
        $datechecked = '';
        $nodatechecked = '';
        $speakerchecked = '';
        $latestchecked = '';
        $filter_state = wp4t_history_filter_state( $where, $user_id, false );
        $where        = $filter_state['where'];
        $filters      = $filter_state['filters'];
        $allchecked   = $filter_state['allchecked'];
        $notallchecked = $filter_state['notallchecked'];
        $datechecked  = $filter_state['datechecked'];
        $nodatechecked = $filter_state['nodatechecked'];
        $limit        = $filter_state['limit'];
        $limitsql     = $filter_state['limitsql'];
        $date         = $filter_state['date'];
        if(isset($_GET['type']) && ($_GET['type'] == 'speaker'))
        {
            $speakerchecked = checked( true, true, false );
            $where .= $wpdb->prepare( " AND role LIKE %s ", '%' . $wpdb->esc_like('Speaker') . '%' );
            $filters[] = 'speaker roles only';        
        }
        else 
            $latestchecked = checked( true, true, false );
        $sql = $wpdb->prepare( "SELECT * FROM %i LEFT JOIN %i ON %i.id = %i.history_id " . $where . " ORDER BY datetime DESC LIMIT %d", $history_table, $speech_history_table, $history_table, $speech_history_table, absint( preg_replace('/[^0-9]/', '', $limitsql) ) );
        $results = $wpdb->get_results($sql);
        foreach($results as $row) {
            $controls = sprintf('<input type="radio" name="select[%d]" value="edit:%s"> %s <input type="radio" name="select[%d]" value="delete:%s"> %s ', esc_attr( $row->id ), esc_attr( $row->id ), esc_html__('Edit','rsvpmaker-for-toastmasters'), esc_attr( $row->id ), esc_attr( $row->id ), esc_html__('Delete','rsvpmaker-for-toastmasters') );
            $output .= sprintf('<p>%s<strong>%s</strong>, %s %s %s</p>', $controls, esc_html( wp4t_get_member_name($row->user_id) ), esc_html( $row->role ), esc_html( rsvpmaker_date($rsvp_options['long_date'],rsvpmaker_strtotime($row->datetime)) ), esc_html( $row->domain ) );
            if(strpos($row->role,'peaker'))
                $output .= sprintf('<p class="speech_details">Title: <em>%s</em>, Path/Level: %s, Project: %s</p>', esc_html( $row->title ), esc_html( $row->manual ), esc_html( $row->project ) );
        }
    
    $output = '<form style="margin-bottom: 100px;" method="post" action="'.esc_url( admin_url('admin.php?page=wp4toastmasters_history_edit') ).'">'.$output.'
    <div style="position: fixed; top: 50%; right: 0; width: 200px; padding: 50px; background-color: #fff; border-radius: 10px; ">
    <p>'.esc_html__('Pick records to edit or delete and click Select.', 'rsvpmaker-for-toastmasters').'</p>
    <button style="font-size: larger;">'.esc_html__('Select','rsvpmaker-for-toastmasters').'</button></div></form>';
    $since = $filter_state['since'];
    printf('<p>%s %s</p>', esc_html__('Active filters:', 'rsvpmaker-for-toastmasters'), esc_html( implode(', ', $filters) ) );
    printf('<form method="get" action="%s">
    <p>%s</p>
    <input type="hidden" name="page" value="wp4toastmasters_history_edit" >
    Available filters: <br>
    <input type="radio" name="type" value="latest" %s> Latest <input type="radio" name="type" value="speaker" %s> Speeches <br>
    <input type="radio" name="all" value="0" %s> Just for this club website <input type="radio" name="all" value="1" %s> Include data from other clubs (where available)<br>
    <input type="radio" name="datefilter" value="0" %s> Not filtered by date <input type="radio" name="datefilter" value="1" %s> Filtered by date > <input type="text" name="since" value="%s" > (YEAR-MONTH-DATE)<br>
    Up to <select name="limit"><option value="%s">%s</option> records
    <option value="100">100</option>
    <option value="200">200</option>
    <option value="300">300</option>
    <option value="400">400</option>
    <option value="500">500</option>
    <option value="all">%s</option>
    </select><br>
    <button>Filter</button>
    </form>', esc_url( admin_url('admin.php') ), wp_kses(wp4t_awe_user_dropdown('user_id',$user_id, true, 'Overview') , dcarr_kses_form()), wp_kses($latestchecked , dcarr_kses_form()), wp_kses($speakerchecked , dcarr_kses_form()), wp_kses($notallchecked , dcarr_kses_form()), wp_kses($allchecked , dcarr_kses_form()), wp_kses($nodatechecked , dcarr_kses_form()), wp_kses($datechecked , dcarr_kses_form()), esc_attr( $since ), esc_attr( $limit ), esc_html( $limit ), esc_html__('No limit','rsvpmaker-for-toastmasters') );
    echo wp_kses($output , dcarr_kses_form());
}
function wp4t_record_history_to_table($user_id, $role, $timestamp, $post_id, $function, $manual = '',$project_key='',$title='',$intro='', $domain='', $role_count = 0, $was = 0) {
    //echo "<p> $user_id, $role, $timestamp, $post_id, $function, $manual, $project_key, $title, $intro, $domain, role count $role_count, $was </p>";	
    do_action('wp4t_record_history_to_table',$user_id, $role, $timestamp, $post_id, $function, $manual,$project_key,$title,$intro, $domain, $role_count, $was);
    global $wpdb, $increment;
	$history_table = $wpdb->base_prefix.'tm_history';
    $speech_history_table = $wpdb->base_prefix.'tm_speech_history';
    if(empty($domain))
	    $domain = sanitize_text_field($_SERVER['SERVER_NAME']); 
    $role = str_replace( 'Contest_Speaker', 'Speaker', $role );
    // Strip meta_key-style prefix (_role_/role_) and trailing slot number (_1, _2, etc.)
    // Use anchored regex so role names containing 'role' (e.g. Controller) are not corrupted.
    $role = preg_replace( '/^_?role[\s_]+/i', '', $role ); // remove _role_ / role_ / 'role ' prefix
    $role = preg_replace( '/_?\d+$/', '', $role );          // remove trailing _1, _2, etc.
    $role = trim( str_replace( '_', ' ', $role ) );          // underscores â†’ spaces
    if(empty($role_count)) {
        if(!empty($increment))
        {
            $increment++;
            $role_count = $increment;
        }
        else {
            $sql = $wpdb->prepare( "SELECT rolecount from %i WHERE domain=%s AND post_id=%d ORDER BY rolecount DESC", $history_table, $domain, absint( $post_id ) );
            $role_count = (int) $wpdb->get_var($sql);
            $role_count++;
            $increment = $role_count;
        }
    }
    if(empty($timestamp) && $post_id)
        $timestamp = get_rsvp_date($post_id);
    $sql = $wpdb->prepare("SELECT id, metadata FROM %i WHERE domain=%s AND role=%s AND (rolecount=%s OR user_id=%s) AND datetime=%s", $history_table, $domain,$role,$role_count,$user_id,$timestamp);
    $existing = $wpdb->get_row($sql);
    $id = ( $existing && ! empty( $existing->id ) ) ? (int) $existing->id : 0;
    if($id) {
        $existing_meta = array();
        if ( ! empty( $existing->metadata ) ) {
            $decoded = maybe_unserialize( $existing->metadata );
            if ( is_array( $decoded ) ) {
                $existing_meta = $decoded;
            }
        }
        $existing_function = isset( $existing_meta['function'] ) ? $existing_meta['function'] : '';
        // Preserve manual corrections from reconcile/editor flows when an automated resync runs.
        $manual_sources = array( 'toastmasters_reconcile', 'toastmasters_reconcile_manual_edit', 'wp4t_wp_ajax_tm_edit_detail' );
        if ( ( 'wp4t_update_user_role_archive' === $function ) && in_array( $existing_function, $manual_sources, true ) ) {
            return;
        }
		$sql = $wpdb->prepare("UPDATE %i SET domain=%s, role=%s, rolecount=%s, datetime=%s, user_id=%d, post_id=%d, metadata=%s WHERE id=%d", $history_table, $domain,$role,$role_count,$timestamp,$user_id,$post_id, serialize(wp4t_make_tm_roledata_array( $function )),$id);
        $wpdb->query($sql);
    }
	else
    {
	$sql = $wpdb->prepare("INSERT INTO %i SET domain=%s, role=%s, rolecount=%s, datetime=%s, user_id=%d, post_id=%d, metadata=%s", $history_table, $domain,$role,$role_count,$timestamp,$user_id,$post_id, serialize(wp4t_make_tm_roledata_array( $function )));
    do_action('wp4t_add_history_to_table',$user_id, $role, $timestamp, $post_id, $function, $manual,$project_key,$title,$intro, $domain, $role_count, $was);
	$success = $wpdb->query($sql);
    $id = ($success) ? $wpdb->insert_id : 0;
    }
	if(strpos($role,'Speaker') !== false) {
        // This is a speech record, add to the speech history table
        // If this is a duplicate, we will update it instead of inserting a new record
        $manual = sanitize_text_field($manual);
        $project_key = sanitize_text_field($project_key);
        $title = sanitize_text_field(stripslashes($title));
        $intro = wp_kses(stripslashes($intro), dcarr_kses_form());
        // Check if there is already a speech record for this history_id
		$speech_id = $wpdb->get_var( $wpdb->prepare( "SELECT speech_id from $speech_history_table WHERE history_id=%d", absint( $id ) ) );
		if($speech_id) {
            $sql = $wpdb->prepare("UPDATE %i SET `manual`=%s, project_key=%s, project=%s, title=%s, intro=%s, history_id=%d WHERE speech_id=%d", $speech_history_table, $manual,$project_key,wp4t_get_project_text($project_key),$title,$intro,$id,$speech_id);
		}
		else {
            $sql = $wpdb->prepare("INSERT INTO %i (`manual`, project_key, project, title, intro, history_id) VALUES (%s, %s, %s, %s, %s, %d)", $speech_history_table, $manual,$project_key,wp4t_get_project_text($project_key),$title,$intro,$id);
		}
        //printf("<p>Adding speech record: %s</p>",$sql);
        $wpdb->query($sql);
	}
}
function wp4t_delete_history($role, $timestamp, $post_id) {
	global $wpdb;
	$key      = wp4t_make_tm_usermeta_key( $role, $timestamp, $post_id );
	$sql = $wpdb->prepare( "DELETE FROM $wpdb->usermeta WHERE meta_key=%s", $key );
	$wpdb->query( $sql );
}
function wp4t_refresh_tm_history() {
    if(defined('RSVPMAKER_DEBUG')) error_log('wp4t_refresh_tm_history called');
    wp_suspend_cache_addition(true);
    global $wpdb;
    $history_table = $wpdb->base_prefix.'tm_history';
	$events_table = $wpdb->prefix . 'rsvpmaker_event';
    // Backfill recent published agendas into history tables for reporting.
    $sql = $wpdb->prepare( "SELECT * FROM $wpdb->posts JOIN $events_table ON $wpdb->posts.ID=$events_table.event WHERE post_content LIKE %s AND post_status=%s AND date < NOW() ORDER BY date DESC LIMIT 0, 5", '%' . $wpdb->esc_like('wp:wp4toastmasters') . '%', 'publish' );
    $results = $wpdb->get_results($sql);
    foreach($results as $row) {
        $sql = $wpdb->prepare( "SELECT id FROM $history_table WHERE post_id=%d", absint( $row->ID ) );
        $found = $wpdb->get_var($sql);
        if(!$found) {
            wp4t_update_user_role_archive( $row->ID, $row->date );
        }
    }
    wp4t_cleanup_old_role_block_agendas();
    wp_suspend_cache_addition(false);
    if(defined('RSVPMAKER_DEBUG')) error_log('wp4t_refresh_tm_history done');
}

function wp4t_cleanup_old_role_block_agendas() {
    global $wpdb;

    $events_table = $wpdb->prefix . 'rsvpmaker_event';
    $months       = (int) apply_filters( 'wp4t_old_agenda_cleanup_months', 3 );
    $batch_size   = (int) apply_filters( 'wp4t_old_agenda_cleanup_batch_size', 100 );
    $months       = max( 1, $months );
    $batch_size   = max( 1, $batch_size );

    $cutoff = gmdate( 'Y-m-d H:i:s', strtotime( '-' . $months . ' months' ) );
    $like   = '%' . $wpdb->esc_like( 'wp:wp4toastmasters/role' ) . '%';

    // LEFT JOIN so posts with no events-table row are still caught via post_date fallback.
    $sql = $wpdb->prepare(
        "SELECT p.ID
        FROM $wpdb->posts p
        LEFT JOIN $events_table e ON p.ID = e.event
        WHERE p.post_type = 'rsvpmaker'
        AND p.post_status IN ('publish','private','draft','pending','trash')
        AND COALESCE(e.date, p.post_date) < %s
        AND p.post_content LIKE %s
        ORDER BY COALESCE(e.date, p.post_date) ASC
        LIMIT %d",
        $cutoff,
        $like,
        $batch_size
    );

    $deleted = 0;

    $restore_delete_hook = has_action( 'before_delete_post', 'rsvpmaker_delete_entries' );
    if ( false !== $restore_delete_hook ) {
        remove_action( 'before_delete_post', 'rsvpmaker_delete_entries', 10 );
    }

    // Loop until no qualifying posts remain (handles large backlogs).
    do {
        $post_ids = $wpdb->get_col( $sql );
        foreach ( $post_ids as $post_id ) {
            $post_id = (int) $post_id;
            if ( $post_id && wp_delete_post( $post_id, true ) ) {
                $deleted++;
            }
        }
    } while ( count( $post_ids ) === $batch_size );

    if ( false !== $restore_delete_hook ) {
        add_action( 'before_delete_post', 'rsvpmaker_delete_entries', 10, 1 );
    }

    // error_log( 'wp4t_cleanup_old_role_block_agendas deleted: ' . $deleted );

    return $deleted;
}
function wp4t_history_query($where_or_array = '') {
    global $wpdb;
    $where = $groupby = $limit = '';
    $select = '*';
    $orderby = 'ORDER BY datetime DESC';
    if(is_array($where_or_array)){
        if(isset($where_or_array['where']))
            $where = 'WHERE '.$where_or_array['where'];
        if(isset($where_or_array['orderby']))
            $orderby = 'ORDER BY '.$where_or_array['orderby'];
        if(isset($where_or_array['groupby']))
            $groupby = 'GROUP BY '.$where_or_array['groupby'];
        if(isset($where_or_array['limit']))
            $limit = 'LIMIT 0,'.$where_or_array['limit'];
        if(isset($where_or_array['select']))
            $select = $where_or_array['select'];
    }
    elseif(!empty($where_or_array))
        $where = 'WHERE '.$where_or_array;
    $history_table = $wpdb->base_prefix.'tm_history';
    $speech_history_table = $wpdb->base_prefix.'tm_speech_history';
    $sql = $wpdb->prepare("SELECT $select FROM %i LEFT JOIN %i ON %i.id = %i.history_id " . $where . " " . $groupby . " " . $orderby . " " . $limit, $history_table, $speech_history_table, $history_table, $speech_history_table);
    return $wpdb->get_results($sql);   
} 
function wp4t_new_speaker_details_history($history_id, $manual, $project_key, $project_text, $title ) {
	if ( empty( $project_key ) ) {
			$project_text = 'Choose Project';
	}
	if ( empty( $project_options ) ) {
		$project_options  = sprintf( '<option value="%s">%s</option>', esc_attr( $project_key ), esc_html( $project_text ) );
		$pa               = wp4t_get_projects_array( 'options' );
		$project_options .= isset( $pa[ $manual ] ) ? $pa[ $manual ] : $pa['COMPETENT COMMUNICATION'];
	}
		$output = '<select class="wp4t_speaker_details manual" name="_manual[' . absint( $history_id ) . ']" id="_manual_' . absint( $history_id ) . '"">' . wp4t_get_manuals_options( $manual ) . '</select><br /><select class="wp4t_speaker_details project" name="_project[' . absint( $history_id ) . ']" id="_project_' . absint( $history_id ) . '">' . wp_kses( $project_options, dcarr_kses_form() ) . '</select> ';
		$output .= '<div class="speech_title">Title: <input type="text" class="wp4t_speaker_details title_text" id="title_text' . absint( $history_id ) . '" name="_title[' . absint( $history_id ) . ']" value="' . esc_attr( $title ) . '" /></div>';
	$output = '<div class="speaker_details_form">'.$output.'</div>';
	return wp_kses( $output, dcarr_kses_form() );
}
function wp4t_add_speaker_details_history($index) {
    $type = wp4t_manual_type_options( $index, '' );
    $project_options  = '<option value="">Choose Project</option>';
    $pa               = wp4t_get_projects_array( 'options' );
    $project_options .= $pa['Path Not Set Level 1 Mastering Fundamentals'];
    $output = '<div>
    <div>'.$type.'</div>
    <select class="wp4t_speaker_details manual" name="history_add_manual[' . absint( $index ) . ']" id="_manual_' . absint( $index ) . '"">' . wp4t_get_manuals_options( '' ) . '</select><br /><select class="wp4t_speaker_details project" name="history_add_project[' . absint( $index ) . ']" id="_project_' . absint( $index ) . '">' . wp_kses( $project_options, dcarr_kses_form() ) . '</select> ';
    $output .= '<div class="speech_title">Title: <input type="text" class="wp4t_speaker_details title_text" id="title_text' . absint( $index ) . '" name="history_add_title[' . absint( $index ) . ']" value="" /></div>';
	$output = '<div class="speaker_details_form">'.$output.'</div>';
	return wp_kses( $output, dcarr_kses_form() );
}
function wpt_history_get_roles() {
    global $wpdb, $toast_roles;
    $toast_roles[] = 'Best Speaker';
    $toast_roles[] = 'Best Table Topics';
    $toast_roles[] = 'Best Evaluator';
    $history_table = $wpdb->base_prefix.'tm_history';
    $domain = sanitize_text_field($_SERVER['SERVER_NAME']);
    $sql = $wpdb->prepare( "SELECT distinct role FROM %i WHERE domain=%s AND role != %s AND role != %s ORDER BY role ", $history_table, $domain, 'Speaker', 'Attended' );
    $results = $wpdb->get_results($sql);
    if($results) {
        foreach($results as $row) 
        if(!in_array($row->role,$toast_roles))
            $toast_roles[] = $row->role;
        sort($toast_roles);
    }
    return $toast_roles;
}
function wpt_get_history_by_meeting($date) {
    global $wpdb;
    $history_table = $wpdb->base_prefix.'tm_history';
    $speech_history_table = $wpdb->base_prefix.'tm_speech_history';
    $domain = sanitize_text_field($_SERVER['SERVER_NAME']);
    // Select only needed columns to reduce memory footprint
    // Avoid loading large metadata and unnecessary columns
    $results = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT h.id, h.user_id, h.role, h.datetime, h.domain, h.post_id, h.rolecount, sh.speech_id, sh.manual, sh.project_key, sh.project, sh.title FROM %i h LEFT JOIN %i sh ON h.id = sh.history_id WHERE h.datetime=%s AND h.domain=%s",
            $history_table,
            $speech_history_table,
            $date,
            $domain
        )
    );
    return $results;
}
function wpt_update_history_by_id($history_id, $user_id, $post_id, $was=0) {
    global $wpdb;
    $history_table = $wpdb->base_prefix.'tm_history';
    $history_id = absint( $history_id );
    $role = $wpdb->get_var( $wpdb->prepare( "SELECT role FROM %i WHERE id=%d", $history_table, $history_id ) );
    if($user_id) {
        $metadata = serialize( wp4t_make_tm_roledata_array( 'toastmasters_reconcile_manual_edit' ) );
        $sql = $wpdb->prepare( "UPDATE %i SET user_id=%d, metadata=%s WHERE id=%d", $history_table, $user_id, $metadata, $history_id );
        do_action('wpt_update_history_by_id',$user_id, $role, $post_id, $was);
    }
    else {
        $sql = $wpdb->prepare( "DELETE FROM %i WHERE id=%d", $history_table, $history_id );
        do_action('wpt_remove_history_by_id',$was, $role, $post_id);
    }
    $wpdb->query($sql);
}
function wpt_update_speech_history_by_id($history_id,$manual,$project_key,$title,$post_id,$user_id) {
    global $wpdb;
    $history_table = $wpdb->base_prefix.'tm_history';
    $speech_history_table = $wpdb->base_prefix.'tm_speech_history';
    $history_id = absint( $history_id );
    $current_record = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE history_id=%d", $speech_history_table, $history_id ) );
    if(!$current_record)
        return;
    if(($current_record->manual != $manual) || ($current_record->project_key != $project_key) || ($current_record->title != $title)) {
        $project = wp4t_get_project_text($project_key);
        $sql = $wpdb->prepare("UPDATE %i SET manual=%s, project_key=%s, title=%s, project=%s WHERE history_id=%d", $speech_history_table, $manual,$project_key,$title,$project,$history_id);
        do_action('wpt_update_speech_history_by_id',$manual,$project_key,$project,$title,$post_id,$user_id);
        $wpdb->query($sql);
        $metadata = serialize( wp4t_make_tm_roledata_array( 'toastmasters_reconcile_manual_edit' ) );
        $wpdb->query( $wpdb->prepare( "UPDATE %i SET metadata=%s WHERE id=%d", $history_table, $metadata, $history_id ) );
    }
}
function wpt_minutes_from_history($history_post_id = '') {
    if(!isset($_GET['minutes_from_history']) && !is_numeric($history_post_id))
        return $history_post_id;//default content in filter context
    global $wpdb;
    $history_table = $wpdb->base_prefix.'tm_history';
    $speech_history_table = $wpdb->base_prefix.'tm_speech_history';
    $attended = $role_holder = $present = array();
    $debug = $additions = $notes = $content = '';
    $allroles = $agenda_order = $attended = $role_holder = $present = array();
    if(empty($history_post_id))
        $history_post_id = intval($_GET['minutes_from_history']);
    $history_post = get_post($history_post_id);
    if(!empty($history_post)) {
        $agenda_data = wpt_blocks_to_data($history_post->post_content);
        $notes = '';
        foreach($agenda_data as $index => $item) {
            if(!empty($item['role'])) {
                for($i=1; $i <= intval($item['count']); $i++)
                $agenda_order[] = $item['role'];
            }
            elseif(isset($item['editable'])) {
                $temp = get_post_meta($history_post_id,'agenda_note_'.$item['uid'],true);
                if($temp) {
                    $temp = str_replace('<p>',"<!-- wp:paragraph -->\n<p>",$temp);
                    $temp = str_replace('</p>',"</p>\n<!-- /wp:paragraph -->\n\n",$temp);
                    $notes .= sprintf('<!-- wp:heading {"level":3} -->
    <h3 class="wp-block-heading">%s</h3>
    <!-- /wp:heading -->'."\n\n",$item['editable']).$temp."\n";                
                }
            }
        }
    }
    $domain = sanitize_text_field( $_SERVER['SERVER_NAME'] );
    $sql = $wpdb->prepare( "SELECT * FROM %i LEFT JOIN %i ON %i.id=%i.history_id WHERE post_id=%d AND domain=%s", $history_table, $speech_history_table, $history_table, $speech_history_table, $history_post_id, $domain );
    //$content .= '<p>'.$sql.'</p>';
    $history_records = $wpdb->get_results($sql);
    $debug .= '<p>History records: '.var_export($history_records,true).'</p>';
    foreach($history_records as $record) {
        $debug .= sprintf('<p>Record %s, %s</p>', absint( $record->user_id ), esc_html( $record->role ) );
        if($record->user_id <= 0)
            continue;
        if(!in_array($record->user_id,$present))
            $present[] = $record->user_id;
        else {
            if(!in_array($record->user_id,$role_holder))
                $role_holder[] = $record->user_id;
        }
        if($record->role == 'Attended') {
            if(!in_array($record->user_id,$attended))
                $attended[] = $record->user_id;
            continue;
        }
        $roletext = '';
        $meta_index = wp4t_fieldbase($record->role,$record->rolecount);
        $name = wp4t_get_member_name($record->user_id);
        $roletext .= esc_html( $name );
        if(!empty($record->title))
            $roletext .= '<br>&quot;' . esc_html( $record->title ) . '&quot;';
        if(!empty($record->manual))
            $roletext .= '<br>' . esc_html( $record->manual );
        if(!empty($record->project))
            $roletext .= '<br>' . esc_html( $record->project );
        $allroles[$record->role][] = $roletext;
    }
    $debug .= '<p>Agenda order: '.implode(', ',$agenda_order).'</p>';
    $debug .= '<p>All Roles: '.var_export($allroles,true).'</p>';
    foreach($agenda_order as $index => $role) {
        if(!empty($allroles[$role])) {
            foreach($allroles[$role] as $index => $roleline) {
                $role = trim(preg_replace('/[^A-Za-z]/',' ',$role));
                $content .= sprintf("<!-- wp:paragraph -->\n<p><strong>%s:</strong> %s</p>\n<!-- /wp:paragraph -->\n\n", esc_html( str_replace('role ','',$role) ), $roleline );
            }
            unset($allroles[$role]);
            }
    }

    if(!empty($allroles))
    {
    ksort($allroles);
    foreach($allroles as $index => $rarray) {
        $role = trim(preg_replace('/[^A-Za-z]/',' ',$index));
        foreach($rarray as $roleline) {
            $content .= sprintf("<!-- wp:paragraph -->\n<p><strong>%s:</strong> %s</p>\n<!-- /wp:paragraph -->\n\n", esc_html( str_replace('role ','',$role) ), $roleline );
        }
    }
    } 
	if ( ! empty( $role_holder ) ) {
		foreach ( $role_holder as $index => $marked ) {
			$user = get_userdata( $marked );
			$participant[] = $user->display_name;
		}
        $label = esc_html__('Held a role','rsvpmaker-for-toastmasters');
        $content .= sprintf("<!-- wp:paragraph -->\n<p><strong>%s:</strong> %s</p>\n<!-- /wp:paragraph -->\n\n", $label, esc_html( implode(', ',$participant) ) );
	}
	if ( ! empty( $attended ) ) {
		foreach ( $attended as $user_id ) {
            $name = wp4t_get_member_name($user_id);
            if(!in_array($name,$participant))
    			$showed_up[] = $name;
		}
        $label = esc_html__('No role but marked present','rsvpmaker-for-toastmasters');
        $content .= sprintf("<!-- wp:paragraph -->\n<p><strong>%s:</strong> %s</p>\n<!-- /wp:paragraph -->\n\n", $label, esc_html( implode(', ',$showed_up) ) );
	}
    $total_attendance = 0;
    if(!empty($showed_up))
        $total_attendance = sizeof($showed_up);
    if(!empty($participant))
        $total_attendance += sizeof($participant);
    
    $content .= sprintf("<!-- wp:paragraph -->\n<p><strong>%s:</strong> %s</p>\n<!-- /wp:paragraph -->\n\n", esc_html__('Total attendance','rsvpmaker-for-toastmasters'), absint( $total_attendance ) );
	$members   = array();
	$blogusers = get_users( 'blog_id=' . get_current_blog_id() );
	foreach ( $blogusers as $user ) {    
        if(in_array($user->ID,$present))
            continue;
		$userdata = get_userdata( $user->ID );
		$index             = preg_replace( '/[^A-Za-z]/', '', $userdata->first_name . $userdata->last_name . $userdata->user_login );
		$absent[ $index ] = $userdata->display_name;
	}
    if(!empty($absent)) {
        ksort( $absent );
        $label = esc_html__('Absent','rsvpmaker-for-toastmasters');
        $content .= sprintf("<!-- wp:paragraph -->\n<p><strong>%s:</strong> %s</p>\n<!-- /wp:paragraph -->\n\n", $label, esc_html( implode(', ',$absent) ) );
    }
    $content = $notes . $content;
    //wp_die($debug.$content);
return $content;
}
function wpt_minutes_from_history_title($title = '') {
    if(isset($_GET['minutes_from_history'])) {
        $title = esc_html__('Minutes for','rsvpmaker-for-toastmasters').' ';
        $history_post_id = intval($_GET['minutes_from_history']);
        $title .= rsvpmaker_long_date($history_post_id);
    }
    return $title;
}
function wpt_minutes_from_history_draft() {
    if(isset($_GET['minutes_from_history']) && isset($_GET['draft'])) {
        $history_post_id = intval($_GET['minutes_from_history']);
        $new['post_title'] = wpt_minutes_from_history_title();
        $new['post_content'] = wpt_minutes_from_history();
        $new['post_status'] = 'draft';
        $new['post_type'] = 'tmminutes';
        $new['post_date'] = get_rsvp_date($history_post_id);
        $id = wp_insert_post($new);
        update_post_meta($id,'minutes_for',$history_post_id);
        wp_safe_redirect(admin_url("post.php?post=$id&action=edit"));
        die();
    }    
}
//new role logged
function wp4t_add_history_to_table_log($user_id, $role, $timestamp, $post_id, $function, $manual,$project_key,$title,$intro, $domain, $role_count, $was) {
    $name = wp4t_get_member_name($user_id);
    //$message = "Recorded for $name $role, $timestamp, $post_id, $function, $manual, $project_key, $title, $intro, $domain, role count $role_count, $was";
    //echo '<div class="notice notice-success"><p>'.$message.'</p></div>';
    $short_message = '<strong>' . esc_html( $name ) . '</strong>: ' . esc_html( $role ) . ' ' . esc_html( (string) $role_count );
    if('toastmasters_reconcile' == $function)
        echo '<div class="notice notice-success"><p>' . wp_kses($short_message , dcarr_kses_form()) . '</p></div>';
}
function wpt_update_speech_history_by_id_log($manual,$project_key,$project,$title,$post_id,$user_id) {
    $name = wp4t_get_member_name($user_id);
    $message = '<strong>' . esc_html( sprintf( 'Updated speech for %s', $name ) ) . '</strong>: ' . esc_html( $manual ) . ', ' . esc_html( $project ) . ', ' . esc_html( $title );
    echo '<div class="notice notice-success"><p>' . wp_kses($message , dcarr_kses_form()) . '</p></div>';
}
//changed from assigned to Open
function wpt_remove_history_by_id_log($was, $role, $post_id) {
    $name = wp4t_get_member_name($was);
    $message = '<strong>' . esc_html( sprintf( 'Removed %s', $name ) ) . '</strong>: ' . esc_html( $role );
    echo '<div class="notice notice-success"><p>' . wp_kses($message , dcarr_kses_form()) . '</p></div>';
}
//changed from one member to another
function wpt_update_history_by_id_log($user_id, $role, $post_id, $was) {
    $name = wp4t_get_member_name($user_id);
    $wasname = wp4t_get_member_name($was);
    $message = '<strong>' . esc_html( sprintf( 'Changed %s to %s', $wasname, $name ) ) . '</strong>: ' . esc_html( $role );
    echo '<div class="notice notice-success"><p>' . wp_kses($message , dcarr_kses_form()) . '</p></div>';
}
function wp4t_tm_history_lastdid() {
    global $wpdb;
    $lastdid = get_transient('wp4t_tm_history_lastdid');
    if($lastdid)
        return $lastdid;
    $history_table = $wpdb->base_prefix.'tm_history';

    $m = [];
    $members = wp4t_get_club_members();
    foreach($members as $member) {
        $m[] = absint( $member->ID );
    }
    if ( empty( $m ) ) {
        return [];
    }
    $placeholders = implode( ',', array_fill( 0, count( $m ), '%d' ) );
    $sql = $wpdb->prepare( "SELECT * FROM %i WHERE user_id IN ($placeholders) AND datetime > DATE_SUB(CURRENT_TIMESTAMP(), INTERVAL 1 YEAR) ORDER BY datetime", $history_table, ...$m );
    try {
        $wpdb->show_errors(false);
        $results = $wpdb->get_results($sql);
        $wpdb->show_errors(true);
    } catch (Exception $e) {
        // Some environments can throw on history-table reads before setup is complete.
        $results = [];
        $wpdb->show_errors(true);
    }
    $output = '';
    $lastdid = array();
    foreach($results as $row) {
        $key = $row->role.'_'.$row->user_id;
        if(!isset($lastdid[$key]))
            $lastdid[$key] = $row->datetime;
    }
    set_transient('wp4t_tm_history_lastdid', $lastdid, DAY_IN_SECONDS);
    return $lastdid;
}
