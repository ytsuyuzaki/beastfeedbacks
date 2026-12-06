import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';
import { useBlockProps, InnerBlocks } from '@wordpress/block-editor';
import metadata from './block.json';
import { supportsBlockTypeTemplate } from '../utils/editor';

import './style.scss';

export const TEMPLATE = [
	[
		'core/button',
		{
			text: __( 'Like', 'beastfeedbacks' ),
			tagName: 'button',
			type: 'submit',
		},
	],
];

export function Edit() {
	const blockProps = useBlockProps();
	const templateProps = supportsBlockTypeTemplate()
		? {}
		: { template: TEMPLATE };

	return (
		<div { ...blockProps }>
			<form name="beastfeedbacks_like_form">
				<div className="beastfeedbacks-like_balloon">
					<p className="like-count">0</p>
				</div>
				<InnerBlocks
					allowedBlocks={ [ 'core/button' ] }
					{ ...templateProps }
					templateLock="all"
				/>
			</form>
		</div>
	);
}

/**
 * Likeボタン
 */
registerBlockType( metadata.name, {
	template: TEMPLATE,

	save: () => {
		const blockProps = useBlockProps.save();

		return (
			<div { ...blockProps }>
				<InnerBlocks.Content />
			</div>
		);
	},

	edit: Edit,
} );
