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
import { useEffect } from '@wordpress/element';

const { TextareaControl, SelectControl, ToggleControl, TextControl, ServerSideRender } = wp.components;
import { useSelect, useDispatch } from '@wordpress/data';
import { __experimentalNumberControl as NumberControl } from '@wordpress/components';
import TimeBlock from '../TimeBlock.js';
import EndTime from '../EndTime.js';
import { useRsvpmakerRest } from '../useRsvpmakerRest.js';
import { decodeAgendaText } from '../decodeAgendaText.js';

/**
 * Lets webpack process CSS, SASS or SCSS files referenced in JavaScript files.
 * Those files can contain any CSS code that gets applied to the editor.
 *
 * @see https://www.npmjs.com/package/@wordpress/scripts#using-css
 */
import './editor.scss';

function toNumber(value, fallback = 0) {
	const parsed = Number(value);
	return Number.isFinite(parsed) ? parsed : fallback;
}

/**
 * The edit function describes the structure of your block in the context of the
 * editor. This represents what the editor will render when the block is used.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/block-api/block-edit-save/#edit
 *
 * @return {WPElement} Element to render.
 */

export default function Edit({ attributes, attributes: { role, custom_role, count, start, agenda_note, time_allowed, padding_time, backup, titlePrompt }, setAttributes, isSelected, className, clientId }) {
const rsvpmaker_rest = useRsvpmakerRest();
const toast_roles = rsvpmaker_rest.toast_roles;
const toast_role_properties = rsvpmaker_rest.toast_role_properties;
const { updateBlockAttributes } = useDispatch( 'core/block-editor' );
const decodedAgendaNote = decodeAgendaText(agenda_note || '');
const decodedCustomRole = decodeAgendaText(custom_role || '');

const roleBlocks = useSelect( ( select ) => {
	const editor = select( 'core/block-editor' );
	const rootClientId = editor.getBlockRootClientId( clientId );
	return editor.getBlocks( rootClientId ).filter( ( block ) => block.name === 'wp4toastmasters/role' );
}, [ clientId ] );

function syncEvaluatorCount(nextCount) {
	if (role !== 'Speaker') {
		return;
	}
	const evaluatorBlock = roleBlocks.find( ( block ) => block.attributes?.role === 'Evaluator' );
	if (!evaluatorBlock) {
		return;
	}
	const evaluatorCount = toNumber(evaluatorBlock.attributes?.count, 1);
	if (evaluatorCount !== nextCount) {
		updateBlockAttributes(evaluatorBlock.clientId, { count: nextCount, time_allowed: (3 * nextCount) });
	}
}

return (			
<div {...useBlockProps()}>
<TimeBlock clientId={clientId} />
<div className={ className }>
<strong>Toastmasters Role {role} {custom_role} {count > 1 ? `(${count})` : ''}</strong>
</div>

<InspectorControls>
	<SelectControl
	
					label={ esc_html__( 'Role', 'rsvpmaker-for-toastmasters' ) }
	
					value={ role }
	
					onChange={ ( role ) => {
						if(toast_role_properties && toast_role_properties[role]) {
							setAttributes({ time_allowed: (toNumber(count, 1) * toNumber(toast_role_properties[role].time, 0)), titlePrompt: toast_role_properties[role].titlePrompt });
						}
						setAttributes( { role } );
				} }
	
					options={ toast_roles }
	
	/>
	
	
	
	<TextControl
	
			label="Custom Role"
	
			value={ decodedCustomRole }
	
			onChange={ ( custom_role ) => setAttributes( { custom_role: decodeAgendaText(custom_role) } ) }
	
	/>
	
	
	
	<div style={ {width: '60%'} }>	<NumberControl
	
			label={ esc_html__( 'Count', 'rsvpmaker-for-toastmasters' ) }
	
			value={ count }
			min = {1}
	
			onChange={ ( count ) => {
				const numericCount = toNumber(count, 1);
				setAttributes( { count: numericCount } );
				if(toast_role_properties && toast_role_properties[role]) {
					setAttributes({ time_allowed: (numericCount * toNumber(toast_role_properties[role].time, 0)), titlePrompt: toast_role_properties[role].titlePrompt });
				}
				syncEvaluatorCount(numericCount);
			} }
	
		/>
	
		</div>
	
	<div>
	
	<p><em><strong>Count</strong> sets multiple instances of a role like Speaker or Evaluator.</em></p>
	
	</div>
	
	{
	
	(role == 'Speaker') && 
	
	<div>
	
	<div style={{width: '45%', float: 'left'}}>
	
						<NumberControl
	
								label={ esc_html__( 'Time Allowed', 'rsvpmaker-for-toastmasters' ) }
	
								value={ time_allowed }
	
								min={0}
	
								onChange={ ( time_allowed ) => setAttributes({ time_allowed: Math.abs(parseInt(time_allowed)) }) }
	
							/>
	
	</div>
	
	<div style={{width: '45%', float: 'left', marginLeft: '5%' }}>
	
				<NumberControl
	
					label={ esc_html__( 'Padding Time', 'rsvpmaker-for-toastmasters' ) }
	
					min={0}
	
					value={ padding_time }
	
					onChange={ ( padding_time ) => setAttributes({ padding_time: Math.abs(parseInt(padding_time)) }) }
	
				/>
	
	</div>
	
	<p><em><strong>Time Allowed</strong>: Total minutes allowed on the agenda. In the case of speeches, limits the time that can be booked for speeches without a warning. Example: 24 minutes for 3 speeches, one of which might be longer than 7 minutes.</em></p>
	
	<p><em><strong>Padding Time</strong>: Typical use is extra time for introductions, beyond the time allowed for speeches.</em></p>
	<EndTime />

	</div>
	
	}
	
	{
	
	(role != 'Speaker') && 
	
	<div>
	
						<NumberControl
	
								label={ esc_html__( 'Time Allowed', 'rsvpmaker-for-toastmasters' ) }
	
								min={0}
	
								value={ time_allowed }
	
								onChange={ ( time_allowed ) => setAttributes({ time_allowed: Math.abs(parseInt(time_allowed)) }) }//  setAttributes( { time_allowed } ) }
	
							/>
	
	<p><em><strong>Time Allowed</strong>: Total minutes allowed on the agenda. In the case of speeches, limits the time that can be booked for speeches without a warning. Example: 24 minutes for 3 speeches, one of which might be longer than 7 minutes.</em></p>
	<EndTime />

	<ToggleControl
			label={ esc_html__( 'Show Title Prompt', 'rsvpmaker-for-toastmasters' ) }	
			checked={ titlePrompt }
			onChange={ ( titlePrompt ) => setAttributes( { titlePrompt } ) }
	
	/>
	</div>
	
	}
	
	<TextareaControl
	
			label="Agenda Note"
	
			help="A note that appears immediately below the role on the agenda and signup form. Do not include HTML."
	
			value={ decodedAgendaNote }
	
			onChange={ ( agenda_note ) => { setAttributes( { agenda_note: decodeAgendaText(agenda_note) } ); } }
	
		/>
	
	<SelectControl
	
					label={ esc_html__( 'Backup for this Role', 'rsvpmaker-for-toastmasters' ) }
	
					value={ backup }
	
					onChange={ ( backup ) => setAttributes( { backup } ) }
	
					options={ [{value: '0', label: 'No'},{value: '1', label: 'Yes'}] }
	
				/>
	
</InspectorControls>

</div>
		);
}
