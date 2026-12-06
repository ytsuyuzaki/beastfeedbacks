import { supportsBlockTypeTemplate } from '../editor';

describe( 'supportsBlockTypeTemplate', () => {
	afterEach( () => {
		delete window.beastfeedbacksEditor;
	} );

	it( 'returns false when window.beastfeedbacksEditor is undefined', () => {
		expect( supportsBlockTypeTemplate() ).toBe( false );
	} );

	it( 'returns false when supportsBlockTypeTemplate is false', () => {
		window.beastfeedbacksEditor = { supportsBlockTypeTemplate: false };
		expect( supportsBlockTypeTemplate() ).toBe( false );
	} );

	it( 'returns true when supportsBlockTypeTemplate is true', () => {
		window.beastfeedbacksEditor = { supportsBlockTypeTemplate: true };
		expect( supportsBlockTypeTemplate() ).toBe( true );
	} );
} );
