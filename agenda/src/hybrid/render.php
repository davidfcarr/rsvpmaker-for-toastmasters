<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div <?php echo wp_kses_data( get_block_wrapper_attributes() ); ?>>
<?php
echo wp_kses_post( wp4t_tm_attend_in_person($attributes) );
?>
</div>
