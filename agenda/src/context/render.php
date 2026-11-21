<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div <?php echo wp_kses_data( get_block_wrapper_attributes() ); ?>>
<?php
echo wp_kses(wp4t_agenda_display_context($attributes, $content) , dcarr_kses_form());
?>
</div>
