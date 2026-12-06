/**
 * Whether the active WordPress block editor natively applies `template`
 * declared in block type settings (WordPress 7.2+).
 *
 * @return {boolean} True when WordPress 7.2+ block type template support is active.
 */
export function supportsBlockTypeTemplate() {
	return Boolean(
		typeof window !== 'undefined' &&
			window.beastfeedbacksEditor?.supportsBlockTypeTemplate
	);
}
