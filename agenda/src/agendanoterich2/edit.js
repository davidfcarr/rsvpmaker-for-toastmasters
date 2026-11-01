/**
 * Retrieves the translation of text.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/packages/packages-i18n/
 */
import { __ } from '@wordpress/i18n';

/**
 * React hook that is used to mark the block wrapper element.
 * It provides all the necessary props like the class name.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/packages/packages-block-editor/#useblockprops
 */
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';

import { RichText } from '@wordpress/block-editor';
import { __experimentalNumberControl as NumberControl } from '@wordpress/components';
import { RadioControl } from '@wordpress/components';
import TimeBlock from '../TimeBlock.js';
import { decodeAgendaText } from '../decodeAgendaText.js';

/**
 * Lets webpack process CSS, SASS or SCSS files referenced in JavaScript files.
 * Those files can contain any CSS code that gets applied to the editor.
 *
 * @see https://www.npmjs.com/package/@wordpress/scripts#using-css
 */
import './editor.scss';

/**
 * The edit function describes the structure of your block in the context of the
 * editor. This represents what the editor will render when the block is used.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/block-api/block-edit-save/#edit
 *
 * @return {WPElement} Element to render.
 */

export default function Edit({ attributes, attributes: { uid, time_allowed, visibility }, setAttributes, isSelected, className, clientId }) {
	const decodedContent = decodeAgendaText(attributes.content || '');

	if(!uid)

		{

			var date = new Date();

			uid = 'note' + date.getTime()+Math.random();

			setAttributes({uid});

		}	

	return (

<div { ...useBlockProps() }>
<TimeBlock clientId={clientId} />

<p><strong>Old version: Toastmasters Agenda Note</strong></p>
<p>Recommended upgrade: use the new TM Agenda Note block. Click on the toolbar icon (looks like 3 people) and choose Transform, then TM Agenda Note.</p>
<RichText

	tagName="p"

	value={decodedContent}

	onChange={(content) => setAttributes({ content: decodeAgendaText(content) })}

/>

{isSelected && <div>

	<p><em>Options: see sidebar to set timing</em></p>

</div>}

<InspectorControls>

	<div>
	<NumberControl

			label={ esc_html__( 'Time Allowed', 'rsvpmaker-for-toastmasters' ) }

			value={ time_allowed }

			min={0}

			onChange={ ( time_allowed ) => setAttributes({ time_allowed: Math.abs(parseInt(time_allowed)) }) }

		/>

	</div>
	<p><strong>Time Allowed</strong>: Minutes allowed on the agenda.</p>	
</InspectorControls>

</div>
	);
}
//<RadioControl selected={visibility} label={ esc_html__( "Visibility", "rsvpmaker-for-toastmasters" ) } onChange={(value)=> setAttributes({visibility: value})} options={[{'label': 'Agenda', 'value':''},{'label': 'Both Agenda and Signup Form', 'value':'both'},{'label': 'Signup Form', 'value':'signup'}]}/>
