// The "Ask This Site" block. There's no build step, so it uses createElement instead of JSX.
( function ( blocks, element, blockEditor ) {
	blocks.registerBlockType( 'ask-this-site/chat', {
		apiVersion: 3,
		title: 'Ask This Site',
		icon: 'format-chat',
		category: 'widgets',
		// What you see in the editor.
		edit: function () {
			return element.createElement(
				'div',
				blockEditor.useBlockProps(),
				'Ask This Site chat box. It shows on the published page.'
			);
		},
		// Nothing is saved in the post. PHP draws the chat box.
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor );
