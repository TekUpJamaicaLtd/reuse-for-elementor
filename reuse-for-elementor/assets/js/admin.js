( function () {
	'use strict';

	const app = document.querySelector( '.componentry-app' );
	const template = document.querySelector( '#componentry-preset-template' );

	if ( ! app || ! template ) {
		return;
	}

	const rows = app.querySelector( '[data-preset-rows]' );
	const empty = app.querySelector( '[data-empty]' );
	const form = app.querySelector( 'form' );
	const saveButton = app.querySelector( '[data-save]' );
	const cancelButton = app.querySelector( '[data-cancel]' );
	const config = window.ComponentryAdmin || {};
	let dirty = false;

	const updateEmpty = () => {
		empty.hidden = rows.children.length > 0;
	};

	const markDirty = () => {
		dirty = true;
	};

	const showMessage = ( message, type = 'success' ) => {
		let notice = app.querySelector( '[data-admin-message]' );
		if ( ! notice ) {
			notice = document.createElement( 'div' );
			notice.className = 'componentry-message';
			notice.setAttribute( 'data-admin-message', '' );
			app.querySelector( '.componentry-howto' ).after( notice );
		}

		notice.className = `componentry-message is-${ type }`;
		notice.textContent = message;
	};

	const slugify = ( value ) => value
		.toLowerCase()
		.trim()
		.replace( /[^a-z0-9]+/g, '-' )
		.replace( /^-+|-+$/g, '' );

	app.addEventListener( 'click', ( event ) => {
		const addButton = event.target.closest( '[data-add-preset]' );
		if ( addButton ) {
			const index = `${ Date.now() }-${ Math.floor( Math.random() * 1000 ) }`;
			rows.insertAdjacentHTML( 'beforeend', template.innerHTML.replaceAll( '__INDEX__', index ) );
			rows.lastElementChild.open = true;
			rows.lastElementChild.querySelector( '[data-preset-name]' ).focus();
			updateEmpty();
			markDirty();
			return;
		}

		const removeButton = event.target.closest( '[data-remove-preset]' );
		if ( removeButton ) {
			if ( ! window.confirm( config.confirmDelete || 'Delete this preset?' ) ) {
				return;
			}
			removeButton.closest( '.componentry-preset' ).remove();
			updateEmpty();
			markDirty();
			return;
		}

		if ( event.target.closest( '[data-cancel]' ) ) {
			if ( ! window.confirm( config.confirmCancel || 'Cancel your unsaved changes?' ) ) {
				return;
			}
			window.location.reload();
			return;
		}

		const deviceButton = event.target.closest( '[data-device-tab]' );
		if ( deviceButton ) {
			const preset = deviceButton.closest( '.componentry-preset' );
			preset.querySelectorAll( '[data-device-tab]' ).forEach( ( button ) => {
				button.classList.toggle( 'is-active', button === deviceButton );
			} );
			preset.querySelectorAll( '[data-device-panel]' ).forEach( ( panel ) => {
				panel.classList.toggle( 'is-active', panel.dataset.devicePanel === deviceButton.dataset.deviceTab );
			} );
			return;
		}

		const linkButton = event.target.closest( '[data-link-sides]' );
		if ( linkButton ) {
			const dimension = linkButton.closest( '[data-dimension]' );
			const isLinked = ! linkButton.classList.contains( 'is-linked' );
			linkButton.classList.toggle( 'is-linked', isLinked );
			linkButton.setAttribute( 'aria-pressed', isLinked ? 'true' : 'false' );
			dimension.querySelector( '[data-linked-value]' ).value = isLinked ? '1' : '';

			if ( isLinked ) {
				const firstValue = Array.from( dimension.querySelectorAll( '[data-side]' ) )
					.map( ( input ) => input.value )
					.find( ( value ) => value !== '' ) || '';
				dimension.querySelectorAll( '[data-side]' ).forEach( ( input ) => {
					input.value = firstValue;
				} );
			}
			markDirty();
		}
	} );

	app.addEventListener( 'input', ( event ) => {
		const preset = event.target.closest( '.componentry-preset' );
		if ( ! preset ) {
			return;
		}

		if ( event.target.matches( '[data-preset-name]' ) ) {
			preset.querySelector( '[data-preset-title]' ).textContent = event.target.value || 'New spacing preset';

			const slugInput = preset.querySelector( '[data-preset-slug]' );
			if ( ! slugInput.dataset.edited ) {
				slugInput.value = slugify( event.target.value );
			}
		}

		if ( event.target.matches( '[data-preset-slug]' ) ) {
			event.target.dataset.edited = 'true';
		}

		if ( event.target.matches( '[data-side]' ) ) {
			const dimension = event.target.closest( '[data-dimension]' );
			if ( dimension.querySelector( '[data-link-sides]' ).classList.contains( 'is-linked' ) ) {
				dimension.querySelectorAll( '[data-side]' ).forEach( ( input ) => {
					if ( input !== event.target ) {
						input.value = event.target.value;
					}
				} );
			}
		}

		markDirty();
	} );

	app.addEventListener( 'change', ( event ) => {
		if ( event.target.matches( '[data-unit]' ) ) {
			const dimension = event.target.closest( '[data-dimension]' );
			dimension.querySelectorAll( '[data-side]' ).forEach( ( input ) => {
				input.inputMode = event.target.value === 'custom' ? 'text' : 'decimal';
			} );
			if ( event.target.value === 'auto' ) {
				dimension.querySelectorAll( '[data-side]' ).forEach( ( input ) => {
					input.value = 'auto';
				} );
			} else {
				dimension.querySelectorAll( '[data-side]' ).forEach( ( input ) => {
					if ( input.value === 'auto' ) {
						input.value = '';
					}
				} );
			}
			markDirty();
		}
	} );

	if ( form ) {
		form.addEventListener( 'submit', async ( event ) => {
			event.preventDefault();

			if ( ! config.ajaxUrl || ! window.fetch ) {
				form.submit();
				return;
			}

			const originalText = saveButton ? saveButton.textContent : '';
			const data = new window.FormData( form );
			data.set( 'action', config.saveAction || 'componentry_save_spacing_ajax' );

			if ( saveButton ) {
				saveButton.disabled = true;
				saveButton.textContent = config.savingText || 'Saving…';
			}
			if ( cancelButton ) {
				cancelButton.disabled = true;
			}

			try {
				const response = await window.fetch( config.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: data,
				} );
				const result = await response.json();

				if ( ! response.ok || ! result.success ) {
					throw new Error( result.data && result.data.message ? result.data.message : 'Save failed' );
				}

				dirty = false;
				showMessage( result.data && result.data.message ? result.data.message : ( config.savedText || 'Saved.' ) );
			} catch ( error ) {
				showMessage( config.errorText || 'Could not save. Please try again.', 'error' );
			} finally {
				if ( saveButton ) {
					saveButton.disabled = false;
					saveButton.textContent = originalText || 'Save';
				}
				if ( cancelButton ) {
					cancelButton.disabled = false;
				}
			}
		} );
	}

	updateEmpty();
}() );
