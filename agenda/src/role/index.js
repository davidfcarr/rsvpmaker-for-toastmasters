/**
 * Registers a new block provided a unique name and an object defining its behavior.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/block-api/block-registration/
 */
import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';

/**
 * Lets webpack process CSS, SASS or SCSS files referenced in JavaScript files.
 * All files containing `style` keyword are bundled together. The code used
 * gets applied both to the front of your site and to the editor.
 *
 * @see https://www.npmjs.com/package/@wordpress/scripts#using-css
 */
import './style.scss';

/**
 * Internal dependencies
 */
import Edit from './edit';
import save from './save';
import metadata from './block.json';

/**
 * Every block starts by registering a new block type definition.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/block-api/block-registration/
 */
registerBlockType( metadata.name, {
	__experimentalLabel: ( attributes ) => {
		const role = attributes?.custom_role?.trim() || attributes?.role?.trim();
		if ( ! role ) {
			return esc_html__( 'TM Agenda Role', 'rsvpmaker-for-toastmasters' );
		}

		const count = Number( attributes?.count || 0 );
		const suffix = count > 1 ? ` (${ count })` : '';
		return `${ esc_html__( 'TM Agenda Role', 'rsvpmaker-for-toastmasters' ) }: ${ role }${ suffix }`;
	},

	/**
	 * @see ./edit.js
	 */
	edit: Edit,

	/**
	 * @see ./save.js
	 */
	save,
} );
