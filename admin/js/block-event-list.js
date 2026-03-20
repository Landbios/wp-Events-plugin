/**
 * Gutenberg block for the Event List.
 * Wraps the existing [event_list] shortcode into a native block.
 */
( function( blocks, element, blockEditor, components ) {
    var el = element.createElement;
    var __ = wp.i18n.__;
    var InspectorControls = blockEditor.InspectorControls;

    blocks.registerBlockType( 'wem/event-list', {
        title: __( 'Event List (WEM)', 'wem-event-manager' ),
        icon: 'calendar-alt',
        category: 'widgets',
        attributes: {
            layout: { type: 'string', default: 'list' },
            limit: { type: 'number', default: 5 },
            event_type: { type: 'string', default: '' }
        },

        edit: function( props ) {
            var attributes = props.attributes;

            return [
                el( InspectorControls, { key: 'controls' },
                    el( components.PanelBody, { title: __( 'Settings', 'wem-event-manager' ) },
                        el( components.SelectControl, {
                            label: __( 'Layout', 'wem-event-manager' ),
                            value: attributes.layout,
                            options: [
                                { label: 'List (Inspiration style)', value: 'list' },
                                { label: 'Grid (Cards)', value: 'grid' }
                            ],
                            onChange: function( val ) { props.setAttributes( { layout: val } ); }
                        } ),
                        el( components.RangeControl, {
                            label: __( 'Limit', 'wem-event-manager' ),
                            value: attributes.limit,
                            min: 1, max: 20,
                            onChange: function( val ) { props.setAttributes( { limit: val } ); }
                        } ),
                        el( components.TextControl, {
                            label: __( 'Event Type Slug (optional)', 'wem-event-manager' ),
                            value: attributes.event_type,
                            onChange: function( val ) { props.setAttributes( { event_type: val } ); }
                        } )
                    )
                ),
                el( 'div', { className: 'wem-block-preview', style: { padding: '20px', background: '#f8fafc', border: '2px dashed #cbd5e1', borderRadius: '12px', textAlign: 'center' } },
                    el( 'p', { style: { margin: 0, fontWeight: 'bold' } }, '📅 [WEM Event List] (' + attributes.layout + ' view)' ),
                    el( 'p', { style: { fontSize: '12px', color: '#64748b' } }, 'This will be replaced by the premium event list on the frontend.' )
                )
            ];
        },

        save: function() {
            return null; // Rendered via server-side callback
        }
    } );
} )(
    window.wp.blocks,
    window.wp.element,
    window.wp.blockEditor,
    window.wp.components
);
