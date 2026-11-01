<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<html lang="en-US" >
<head>
	<meta charset="UTF-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Toastmasters Agenda Layout</title>
<style>
    #layoutcontrols {
        display: flex;
        gap: 20px;
    }
    .fontcontrol {
        width: 50px;
    }
</style>
</head>
<body>
<?php
function wp4t_agenda_layout_options() {
    global $post;
    if(!current_user_can('edit_others_rsvpmakers'))
        return;
    $permalink = get_permalink($post->ID);
    $agendalink = add_query_arg(array('show_agenda'=>1,'t'=>time()),$permalink);
    $layoutlink = add_query_arg(array('agenda_layout'=>1),$permalink);
    $layout = wp4toastmasters_agenda_layout_check( );
    $version = get_option('wpt_layout_version');
    $args = ['sidebar_officers' => true, 'sidebar' => true];
    if('2026' != $version) {
        echo '<p style="color:red;">Updating to layout for 2026.</p>';
        $up['ID'] = $layout;
        $up['post_content'] = wpt_custom_layout_default($args);
        wp_update_post($up);
    }

    $layout_edit = admin_url( 'post.php?action=edit&post=' . $layout );
    if(isset($_POST['main']))
    {
        $mainfont = intval($_POST['main']);
        update_option('wp4toastmasters_agenda_font_main',$mainfont,false);
    }
    else
    	$mainfont = get_option( 'wp4toastmasters_agenda_font_main' );
    if(isset($_POST['side']))
        {
            $sidebarfont = intval($_POST['side']);
            update_option('wp4toastmasters_agenda_font_sidebar',$sidebarfont,false);
        }
    else
        $sidebarfont = get_option( 'wp4toastmasters_agenda_font_sidebar' );
    if(!$mainfont)
        $mainfont = 12;
    if(!$sidebarfont)
        $sidebarfont = 12;
    $custom = get_option( 'wp4toastmasters_agenda_css' );

    if(isset($_POST['change_layout'])) {
        $l = $_POST['change_layout'];
        if('default'==$l) {
            $up['ID'] = $layout;
            $args = ['sidebar_officers' => true, 'sidebar' => true];
        }
        elseif('nosidebar' == $l) {
            $up['ID'] = $layout;
            $args = ['sidebar_officers' => false, 'sidebar' => false];
        }
        if(!empty($_POST['voting_qr']))
            $args['voting_qr'] = true;
        if(!empty($up)) {
            $up['post_content'] = wpt_custom_layout_default($args);
            wp_update_post($up);
        }
        else
            printf('<p>Unknown layout: %s</p>',esc_html($l));
    }
    if(isset($_POST['wp4toastmasters_agenda_css'])) {
        update_option( 'wp4toastmasters_agenda_css',sanitize_textarea_field(stripslashes($_POST['wp4toastmasters_agenda_css'])),false);
    }
    if(isset($_POST['wp4t_disable_timeblock'])) {
        $notime = (bool) $_POST['wp4t_disable_timeblock'];
        update_option('wp4t_disable_timeblock', $notime, false);
    }
    else
        $notime = (bool) get_option('wp4t_disable_timeblock');
?>
<div id="layoutcontrols">
<form method="post" action="<?php echo esc_url($layoutlink); ?>">
Agenda Items Font <input class="fontcontrol" type="number" name="main" value="<?php if($mainfont) echo esc_attr($mainfont); ?>" />
<button>Update</button>
</form>
<form method="post" action="<?php echo esc_url($layoutlink); ?>">
Sidebar Items Font <input class="fontcontrol" type="number" name="side" value="<?php if($sidebarfont) echo esc_attr($sidebarfont); ?>" />
<button>Update</button>
</form>
<form method="post" action="<?php echo esc_url($layoutlink); ?>">
Layout Template <input type="radio" name="change_layout" value="default" checked="checked" /> Default (reset) <input type="radio" name="change_layout" value="nosidebar" /> No Sidebar <br />
<input type="checkbox" name="voting_qr" value="1" /> Include QR Code for digital voting tool<br />
<button>Update Layout</button>
<?php if(current_user_can('manage_options')) { printf('<p><a href="%s">Update Officers List</a></p>',esc_url(admin_url('options-general.php?page=wp4toastmasters_settings#officers'))); } else echo '<p>Update officers list on the Settings -> Toastmasters screen (requires website administrator access)</p>'; ?>
<p><a href="<?php echo esc_url($layout_edit); ?>">Advanced: open layout document in the WordPress editor</a></p>
</form>
</div>
<form method="post" action="<?php echo esc_url($layoutlink); ?>">
<?php
if($notime)
echo '<input type="hidden" name="wp4t_disable_timeblock" value="0"><button>Show Times on the Agenda</button>';
else
echo '<input type="hidden" name="wp4t_disable_timeblock" value="1"><button>Remove Times from Agenda</button>';
?>
</form>
<div id="customon"><input type="checkbox" onclick="csstoggle()" /> Custom CSS code <?php
if(!empty($custom))
    echo '(code previously added)';
?>
</div>
<div id="custom_css" style="display: none;">
<h4>Custom CSS</h4>
<form method="post" action="<?php echo esc_url($layoutlink); ?>">
    <?php wp4t_agenda_css_customization_form(); ?>
    <p><button>Update</button></p>
</form>
</div>
<script>
    function csstoggle() {
        document.getElementById('custom_css').style = 'display:block';
        document.getElementById('customon').style = 'display:none';
    }
</script>
<iframe width="100%;" height="3000px;" src="<?php echo esc_url($agendalink); ?>" ></iframe>
<?php
}
wp4t_agenda_layout_options();
?>
</body>
</html>