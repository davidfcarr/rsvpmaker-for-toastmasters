<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div <?php echo wp_kses_data( get_block_wrapper_attributes() ); ?>>
<?php
echo wp_kses(wp4t_tm_attend_in_person($attributes) , dcarr_kses_form());
?>
</div>
