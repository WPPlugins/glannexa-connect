/**
 * Glannexa Connect blocks: editor side only. Every block is rendered by the server (includes/blocks.php),
 * with the same PHP functions as the shortcodes, so this file only adds the sidebar options and a live preview.
 * No build step: plain JavaScript using WordPress's own editor packages.
 */
(function (wp) {
	'use strict';
	if (!wp || !wp.blocks) return;

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;
	var data = window.glannexaConnectBlocks || {};

	var PLANS = {
		free: __('Available on all Glannexa plans, Free included. Works on your own website and domain, no DNS changes.', 'glannexa-connect'),
		paid: __('Glannexa Professional and Premium. On Free, visitors see a button to your Glannexa website instead. Glannexa checks the plan each time the widget loads.', 'glannexa-connect'),
	};

	function notConfigured(title) {
		return el(
			c.Placeholder,
			{ icon: 'calendar-alt', label: title, instructions: __('Add your Glannexa salon address first. New to Glannexa? A free account is enough for the booking widget and Book Now button.', 'glannexa-connect') },
			data.canManage
				? el('div', { className: 'glannexa-connect-setup-buttons' },
					el(c.Button, { variant: 'primary', href: data.settingsUrl, target: '_blank' }, __('Open Glannexa Connect settings', 'glannexa-connect')),
					' ',
					el(c.Button, { variant: 'secondary', href: data.signupUrl, target: '_blank', rel: 'noopener' }, __('Create a Free Glannexa Account', 'glannexa-connect'))
				)
				: el('p', null, __('Ask a site administrator to set up Glannexa Connect (Settings → Glannexa Connect).', 'glannexa-connect'))
		);
	}

	function preview(name, attributes) {
		return el(ServerSideRender, { block: name, attributes: attributes, skipBlockSupportAttributes: true });
	}

	function block(name, title, plan, controls) {
		wp.blocks.registerBlockType(name, {
			edit: function (props) {
				var blockProps = be.useBlockProps();
				if (!data.configured) return el('div', blockProps, notConfigured(title));
				return el(
					'div',
					blockProps,
					el(
						be.InspectorControls,
						null,
						el(c.PanelBody, { title: __('Plan', 'glannexa-connect'), initialOpen: true }, el('p', null, PLANS[plan])),
						controls ? el(c.PanelBody, { title: __('Options', 'glannexa-connect'), initialOpen: true }, controls(props)) : null
					),
					preview(name, props.attributes)
				);
			},
			save: function () {
				return null;
			},
		});
	}

	block('glannexa-connect/booking', __('Glannexa Booking', 'glannexa-connect'), 'free', null);

	block('glannexa-connect/book-now', __('Glannexa Book Now', 'glannexa-connect'), 'free', function (p) {
		return el(c.TextControl, {
			label: __('Button text', 'glannexa-connect'),
			help: __('Up to 40 characters.', 'glannexa-connect'),
			value: p.attributes.label,
			maxLength: 40,
			onChange: function (v) { p.setAttributes({ label: v }); },
		});
	});

	block('glannexa-connect/services', __('Glannexa Services', 'glannexa-connect'), 'paid', function (p) {
		return [
			el(c.SelectControl, {
				key: 'layout',
				label: __('Layout', 'glannexa-connect'),
				value: p.attributes.layout,
				options: [{ label: __('List', 'glannexa-connect'), value: 'list' }, { label: __('Cards', 'glannexa-connect'), value: 'cards' }],
				onChange: function (v) { p.setAttributes({ layout: v }); },
			}),
			el(c.ToggleControl, { key: 'photos', label: __('Show photos', 'glannexa-connect'), checked: p.attributes.photos, onChange: function (v) { p.setAttributes({ photos: v }); } }),
			el(c.ToggleControl, { key: 'book', label: __('Show Book buttons', 'glannexa-connect'), checked: p.attributes.book, onChange: function (v) { p.setAttributes({ book: v }); } }),
		];
	});

	block('glannexa-connect/gallery', __('Glannexa Gallery', 'glannexa-connect'), 'paid', function (p) {
		return [
			el(c.RangeControl, { key: 'columns', label: __('Columns', 'glannexa-connect'), min: 2, max: 4, value: p.attributes.columns, onChange: function (v) { p.setAttributes({ columns: v || 3 }); } }),
			el(c.RangeControl, { key: 'limit', label: __('Number of photos', 'glannexa-connect'), min: 1, max: 60, value: p.attributes.limit, onChange: function (v) { p.setAttributes({ limit: v || 24 }); } }),
			el(c.ToggleControl, { key: 'book', label: __('Show Book button', 'glannexa-connect'), checked: p.attributes.book, onChange: function (v) { p.setAttributes({ book: v }); } }),
		];
	});
})(window.wp);
