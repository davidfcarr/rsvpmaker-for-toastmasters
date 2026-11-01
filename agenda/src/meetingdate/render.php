<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php
/**
 * @see https://github.com/WordPress/gutenberg/blob/trunk/docs/reference-guides/block-api/block-metadata.md#render
 */
?>
<div <?php echo wp_kses_data( get_block_wrapper_attributes() ); ?>><strong>
	<?php esc_html_e( wp4t_tmlayout_meeting_date() ); ?>
</strong></div>

