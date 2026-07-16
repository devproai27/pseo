( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, TextareaControl } = wp.components;
	const { createElement: el, useState } = wp.element;

	registerBlockType( 'wp-pseo/dynamic-block', {
		edit: function ( props ) {
			const { attributes, setAttributes } = props;
			const blockProps = useBlockProps();
			const [ preview, setPreview ] = useState( '' );

			function fetchPreview() {
				wp.apiFetch( {
					path: '/wp-pseo/v1/render-preview',
					method: 'POST',
					data: {
						template: attributes.template,
						context: attributes.previewData,
					},
				} ).then( function ( res ) {
					setPreview( res.content || '' );
				} );
			}

			return el(
				'div',
				blockProps,
				el( InspectorControls, {},
					el( PanelBody, { title: 'Template', initialOpen: true },
						el( TextareaControl, {
							label: 'Template',
							value: attributes.template,
							onChange: function ( val ) {
								setAttributes( { template: val } );
							},
							onBlur: fetchPreview,
						} )
					)
				),
				el( 'div', {
					className: 'wp-pseo-block-preview',
					dangerouslySetInnerHTML: { __html: preview || '<em>Enter template tokens to preview</em>' },
				} )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
