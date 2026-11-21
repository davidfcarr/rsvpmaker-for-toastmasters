<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div <?php echo wp_kses_data( get_block_wrapper_attributes() ); ?>>
<?php
echo wp_kses(wpt_member_access($attributes) , dcarr_kses_form());
?>
</div>
