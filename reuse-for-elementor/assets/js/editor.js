( function ( window ) {
	'use strict';

	const config = window.ElementorReuseConfig || { presets: [] };
	const classPrefix = 'reuse-';
	const liveStyleId = 'elementor-reuse-live-styles';
	let initialized = false;
	let attempts = 0;

	const toAtomicValue = ( value, unit ) => {
		if ( value === '' || value === null || typeof value === 'undefined' ) {
			return null;
		}

		if ( unit === 'auto' || unit === 'custom' ) {
			return { $$type: 'string', value: unit === 'auto' ? 'auto' : String( value ) };
		}

		const numericValue = Number( value );
		if ( Number.isNaN( numericValue ) ) {
			return null;
		}

		return {
			$$type: 'size',
			value: {
				size: numericValue,
				unit,
			},
		};
	};

	const toDimensions = ( settings ) => {
		if ( ! settings ) {
			return null;
		}

		const value = {
			'block-start': toAtomicValue( settings.top, settings.unit ),
			'inline-end': toAtomicValue( settings.right, settings.unit ),
			'block-end': toAtomicValue( settings.bottom, settings.unit ),
			'inline-start': toAtomicValue( settings.left, settings.unit ),
		};

		if ( Object.values( value ).every( ( side ) => side === null ) ) {
			return null;
		}

		return { $$type: 'dimensions', value };
	};

	const toDefinition = ( preset ) => {
		const variants = [];
		const breakpoints = {
			desktop: null,
			tablet: 'tablet',
			mobile: 'mobile',
		};

		Object.entries( breakpoints ).forEach( ( [ device, breakpoint ] ) => {
			const values = preset.devices && preset.devices[ device ];
			if ( ! values ) {
				return;
			}

			const props = {};
			const margin = toDimensions( values.margin );
			const padding = toDimensions( values.padding );

			if ( margin ) {
				props.margin = margin;
			}
			if ( padding ) {
				props.padding = padding;
			}
			if ( Object.keys( props ).length ) {
				variants.push( {
					meta: { breakpoint, state: null },
					props,
					custom_css: null,
				} );
			}
		} );

		const id = classPrefix + ( preset.id || preset.slug );
		return {
			id,
			type: 'class',
			label: id,
			variants,
		};
	};

	const start = () => {
		if ( initialized ) {
			return;
		}

		const editingPanel = window.elementorV2 && window.elementorV2.editorEditingPanel;
		const editorElements = window.elementorV2 && window.elementorV2.editorElements;
		const repositoryPackage = window.elementorV2 && window.elementorV2.editorStylesRepository;

		if ( ! editorElements ) {
			attempts += 1;
			if ( attempts === 200 ) {
				window.console.error( 'ReUse could not connect to the Atomic editor.' );
				return;
			}
			window.setTimeout( start, 100 );
			return;
		}

		initialized = true;

		const definitions = ( config.presets || [] )
			.filter( ( preset ) => preset && ( preset.id || preset.slug ) )
			.map( toDefinition );
		const definitionsById = definitions.reduce( ( mapped, definition ) => {
			mapped[ definition.id ] = definition;
			return mapped;
		}, {} );
		const repository = repositoryPackage && repositoryPackage.stylesRepository;

		try {
			if ( repository && repositoryPackage.createStylesProvider && ! repository.getProviderByKey( 'elementor-reuse' ) ) {
				repository.register( repositoryPackage.createStylesProvider( {
					key: 'elementor-reuse',
					priority: 40,
					limit: 1000,
					labels: { singular: 'ReUse preset', plural: 'ReUse presets' },
					capabilities: {
						create: 'elementor_reuse_managed_only',
						delete: 'elementor_reuse_managed_only',
						update: 'elementor_reuse_managed_only',
						updateProps: 'elementor_reuse_managed_only',
					},
					subscribe: () => () => {},
					actions: {
						all: () => definitions,
						get: ( id ) => definitionsById[ id ] || null,
						resolveCssName: ( id ) => id,
					},
				} ) );
			}
		} catch ( error ) {
			window.console.warn( 'ReUse skipped optional style registration.', error );
		}

		const getSelectedElementId = () => {
			let selectedElements = [];

			try {
				selectedElements = editorElements.getSelectedElements
					? editorElements.getSelectedElements()
					: [];
			} catch ( error ) {
				return '';
			}

			return selectedElements.length === 1 ? selectedElements[ 0 ].id : '';
		};

		const getAppliedClasses = ( elementId ) => {
			if ( ! elementId ) {
				return [];
			}

			try {
				if ( editingPanel && editingPanel.doGetAppliedClasses ) {
					return editingPanel.doGetAppliedClasses( elementId ) || [];
				}

				const setting = editorElements.getElementSetting
					? editorElements.getElementSetting( elementId, 'classes' )
					: null;

				return setting && Array.isArray( setting.value ) ? setting.value : [];
			} catch ( error ) {
				return [];
			}
		};

		const applyClasses = ( elementId, classIds ) => {
			try {
				if ( editingPanel && editingPanel.doApplyClasses ) {
					editingPanel.doApplyClasses( elementId, classIds );
					return;
				}

				editorElements.updateElementSettings( {
					id: elementId,
					props: {
						classes: {
							$$type: 'classes',
							value: classIds,
						},
					},
					withHistory: false,
				} );
			} catch ( error ) {
				window.console.warn( 'ReUse could not apply classes.', error );
			}
		};

		const escapeAttributeValue = ( value ) => String( value )
			.replace( /\\/g, '\\\\' )
			.replace( /"/g, '\\"' );

		const escapeClassName = ( value ) => {
			if ( window.CSS && window.CSS.escape ) {
				return window.CSS.escape( value );
			}

			return String( value ).replace( /[^a-zA-Z0-9_-]/g, '\\$&' );
		};

		const getPreviewDocuments = () => Array.from( window.document.querySelectorAll( 'iframe' ) )
			.map( ( frame ) => {
				try {
					return frame.contentDocument;
				} catch ( error ) {
					return null;
				}
			} )
			.filter( ( previewDocument ) => previewDocument && previewDocument.body );

		const syncPreviewCss = () => {
			getPreviewDocuments().forEach( ( previewDocument ) => {
				if ( ! previewDocument.head ) {
					return;
				}

				let style = previewDocument.getElementById( liveStyleId );
				if ( ! style ) {
					style = previewDocument.createElement( 'style' );
					style.id = liveStyleId;
					previewDocument.head.appendChild( style );
				}

				if ( style.textContent !== ( config.previewCss || '' ) ) {
					style.textContent = config.previewCss || '';
				}
			} );
		};

		const getPreviewTargets = ( elementId ) => {
			if ( ! elementId ) {
				return [];
			}

			const attributeId = escapeAttributeValue( elementId );
			const classId = escapeClassName( elementId );
			const selectors = [
				`[data-id="${ attributeId }"]`,
				`[data-elementor-id="${ attributeId }"]`,
				`[data-element-id="${ attributeId }"]`,
				`[data-model-cid="${ attributeId }"]`,
				`.elementor-element-${ classId }`,
			];
			const targets = [];

			getPreviewDocuments().forEach( ( previewDocument ) => {
				selectors.forEach( ( selector ) => {
					try {
						previewDocument.querySelectorAll( selector ).forEach( ( target ) => {
							if ( targets.indexOf( target ) === -1 ) {
								targets.push( target );
							}
						} );
					} catch ( error ) {
						// Ignore unsupported selector shapes from unexpected editor ids.
					}
				} );
			} );

			return targets;
		};

		const applyPreviewClasses = ( elementId, classIds ) => {
			const reuseClasses = classIds.filter( ( classId ) => classId.indexOf( classPrefix ) === 0 );

			getPreviewTargets( elementId ).forEach( ( target ) => {
				Array.from( target.classList )
					.filter( ( className ) => className.indexOf( classPrefix ) === 0 )
					.forEach( ( className ) => target.classList.remove( className ) );

				reuseClasses.forEach( ( className ) => target.classList.add( className ) );
			} );
		};

		let lastStateKey = '';
		let renderedSelectionKey = '';

		const getPresetId = ( preset ) => classPrefix + ( preset.id || preset.slug );

		const applyPreset = ( elementId, nextPreset ) => {
			if ( ! elementId ) {
				return;
			}

			const remainingClasses = getAppliedClasses( elementId )
				.filter( ( classId ) => classId.indexOf( classPrefix ) !== 0 );
			const nextClasses = nextPreset ? [ ...remainingClasses, nextPreset ] : remainingClasses;

			applyClasses( elementId, nextClasses );
			syncPreviewCss();
			applyPreviewClasses( elementId, nextClasses );
			window.setTimeout( () => {
				syncPreviewCss();
				applyPreviewClasses( elementId, nextClasses );
			}, 100 );
			lastStateKey = '';
		};

		const getSelectionKey = () => {
			const elementId = getSelectedElementId();
			const applied = getAppliedClasses( elementId );
			const selected = applied.find( ( classId ) => classId.indexOf( classPrefix ) === 0 ) || '';

			return `${ elementId }|${ selected }`;
		};

		const appendText = ( element, text ) => {
			element.appendChild( window.document.createTextNode( text ) );
			return element;
		};

		const renderPicker = ( mount ) => {
			const elementId = getSelectedElementId();
			const applied = getAppliedClasses( elementId );
			const selected = applied.find( ( classId ) => classId.indexOf( classPrefix ) === 0 ) || '';
			const selectedPreset = ( config.presets || [] ).find( ( preset ) => getPresetId( preset ) === selected );
			const stateKey = `${ elementId }|${ selected }`;
			renderedSelectionKey = stateKey;

			if ( stateKey !== lastStateKey ) {
				lastStateKey = stateKey;
			}

			mount.textContent = '';

			const control = window.document.createElement( 'div' );
			control.className = 'elementor-reuse-control elementor-reuse-layout-control';
			control.setAttribute( 'data-elementor-reuse-version', '0.4.4' );

			const heading = window.document.createElement( 'div' );
			heading.className = 'elementor-reuse-heading';

			const label = window.document.createElement( 'label' );
			label.setAttribute( 'for', `elementor-reuse-${ elementId || 'empty' }` );
			appendText( label, 'ReUse preset' );
			heading.appendChild( label );

			if ( selected ) {
				const detach = window.document.createElement( 'button' );
				detach.type = 'button';
				detach.className = 'elementor-reuse-detach';
				appendText( detach, 'Detach' );
				detach.addEventListener( 'click', () => {
					applyPreset( elementId, '' );
					renderPicker( mount );
				} );
				heading.appendChild( detach );
			}

			control.appendChild( heading );

			const field = window.document.createElement( 'div' );
			field.className = 'elementor-reuse-field';

			const select = window.document.createElement( 'select' );
			select.id = `elementor-reuse-${ elementId || 'empty' }`;
			select.disabled = ! elementId;

			const placeholder = window.document.createElement( 'option' );
			placeholder.value = '';
			appendText( placeholder, elementId ? 'Choose saved preset' : 'Select one element first' );
			select.appendChild( placeholder );

			( config.presets || [] ).forEach( ( preset ) => {
				const option = window.document.createElement( 'option' );
				const presetId = getPresetId( preset );
				option.value = presetId;
				appendText( option, preset.name );
				select.appendChild( option );
			} );
			select.value = selected;
			select.addEventListener( 'change', ( event ) => {
				applyPreset( elementId, event.target.value );
				renderPicker( mount );
			} );
			field.appendChild( select );

			control.appendChild( field );

			const description = window.document.createElement( 'p' );
			appendText(
				description,
				selected
					? 'Linked. Editing this preset updates every element using it.'
					: 'Choose a reusable margin and padding preset for this element.'
			);
			control.appendChild( description );

			const link = window.document.createElement( 'a' );
			link.href = config.adminUrl;
			link.target = '_blank';
			link.rel = 'noreferrer';
			appendText( link, 'Manage ReUse presets' );
			control.appendChild( link );

			mount.appendChild( control );
		};

		const isLayoutButton = ( button ) => {
			const label = config.layoutLabel || 'Layout';
			const ariaLabel = button.getAttribute( 'aria-label' ) || '';
			const text = button.textContent.trim();

			return ariaLabel === `${ label } section` ||
				ariaLabel.indexOf( label ) === 0 ||
				text === label ||
				text.indexOf( label ) === 0;
		};

		const isElement = ( node ) => node && node.nodeType === 1;

		const isVisible = ( element ) => {
			if ( ! isElement( element ) ) {
				return false;
			}

			const rect = element.getBoundingClientRect();
			return rect.width > 0 && rect.height > 0;
		};

		const getStylePanel = () => {
			const layoutButtons = Array.from( window.document.querySelectorAll( 'button, [role="button"], [aria-controls]' ) )
				.filter( ( button ) => isLayoutButton( button ) && isVisible( button ) );
			let best = null;

			layoutButtons.forEach( ( layoutButton ) => {
				let node = layoutButton.parentElement;

				for ( let depth = 0; node && depth < 8; depth += 1 ) {
					const text = node.textContent || '';
					const isStylePanel = text.indexOf( 'Classes' ) !== -1 &&
						text.indexOf( 'Layout' ) !== -1 &&
						text.indexOf( 'Spacing' ) !== -1 &&
						text.indexOf( 'Size' ) !== -1;
					const isWidgetPanel = text.indexOf( 'Search Widget' ) !== -1 ||
						( text.indexOf( 'Widgets' ) !== -1 && text.indexOf( 'Container' ) !== -1 && text.indexOf( 'Grid' ) !== -1 );

					if ( isStylePanel && ! isWidgetPanel ) {
						const score = text.length;
						if ( ! best || score < best.score ) {
							best = {
								panel: node,
								button: layoutButton,
								score,
							};
						}
						break;
					}

					node = node.parentElement;
				}
			} );

			return best;
		};

		const findLayoutButton = () => {
			const stylePanel = getStylePanel();
			return stylePanel ? stylePanel.button : null;
		};

		const findSectionContent = ( section ) => {
			if ( ! section ) {
				return null;
			}

			const labelledContent = section.querySelector( '[aria-label="Layout section content"]' );
			if ( labelledContent ) {
				return labelledContent;
			}

			return Array.from( section.querySelectorAll( 'div, section' ) ).find( ( node ) => {
				if ( ! isVisible( node ) ) {
					return false;
				}

				const ariaLabel = node.getAttribute( 'aria-label' ) || '';
				if ( ariaLabel && ariaLabel !== 'Layout section content' ) {
					return false;
				}

				const text = node.textContent || '';
				return text.indexOf( 'Display' ) !== -1 &&
					text.indexOf( 'Direction' ) !== -1 &&
					text.indexOf( 'Gaps' ) !== -1;
			} ) || null;
		};

		const findLayoutContent = () => {
			const layoutButton = findLayoutButton();

			if ( ! layoutButton ) {
				return null;
			}

			const expanded = layoutButton.getAttribute( 'aria-expanded' );
			if ( expanded === 'false' ) {
				return null;
			}

			const controls = layoutButton.getAttribute( 'aria-controls' );
			const collapse = controls ? window.document.getElementById( controls ) : null;

			return findSectionContent( collapse ) ||
				findSectionContent( layoutButton.parentElement );
		};

		const findLayoutMountTarget = () => {
			const stylePanel = getStylePanel();

			if ( ! stylePanel ) {
				return null;
			}

			const layoutContent = findLayoutContent();
			if ( layoutContent ) {
				return {
					panel: stylePanel.panel,
					container: layoutContent,
					before: layoutContent.firstChild,
				};
			}

			return null;
		};

		let activeMount = null;

		const removeDuplicateMounts = ( panel, keep ) => {
			if ( ! panel ) {
				return;
			}

			Array.from( panel.querySelectorAll( '.elementor-reuse-layout-mount' ) ).forEach( ( mount ) => {
				if ( mount !== keep ) {
					mount.remove();
				}
			} );
		};

		const syncLayoutPicker = ( shouldRender = false ) => {
			const mountTarget = findLayoutMountTarget();

			if ( ! mountTarget ) {
				if ( activeMount ) {
					if ( activeMount.isConnected ) {
						activeMount.remove();
					}
					activeMount = null;
				}
				return;
			}

			let mount = mountTarget.container.querySelector( '.elementor-reuse-layout-mount' );
			if ( ! mount ) {
				mount = activeMount && activeMount.isConnected
					? activeMount
					: window.document.createElement( 'div' );
				mount.className = 'elementor-reuse-layout-mount';
				mountTarget.container.insertBefore( mount, mountTarget.before );
				shouldRender = true;
			}

			removeDuplicateMounts( mountTarget.panel, mount );

			if ( activeMount !== mount ) {
				shouldRender = true;
			}

			activeMount = mount;

			if ( shouldRender || ! mount.firstChild ) {
				renderPicker( mount );
			}
		};

		syncLayoutPicker( true );
		window.setInterval( () => {
			syncLayoutPicker();
			const elementId = getSelectedElementId();
			const appliedClasses = getAppliedClasses( elementId );
			if ( activeMount && renderedSelectionKey !== getSelectionKey() ) {
				renderPicker( activeMount );
			}
			if ( appliedClasses.some( ( classId ) => classId.indexOf( classPrefix ) === 0 ) ) {
				applyPreviewClasses( elementId, appliedClasses );
			}
		}, 1000 );

		syncPreviewCss();
		window.setInterval( syncPreviewCss, 500 );
	};

	start();
}( window ) );
