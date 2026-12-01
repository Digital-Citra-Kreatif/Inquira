( function () {
	'use strict';

	var config = window.InquiraAdmin || {};

	// Delete confirm
	document.addEventListener( 'click', function ( event ) {
		var target = event.target instanceof Element ? event.target : null;
		var link = target ? target.closest( '.inquira-delete-link' ) : null;

		if ( link && ! window.confirm( config.confirmDelete ) ) {
			event.preventDefault();
		}
	} );

	// Bulk delete confirm
	document.addEventListener( 'submit', function ( event ) {
		var form = event.target;
		var submitter = event.submitter;
		var select;

		if ( ! form.classList || ! form.classList.contains( 'inquira-list-form' ) || ! submitter ) {
			return;
		}

		if ( 'doaction' === submitter.id ) {
			select = form.querySelector( 'select[name="action"]' );
		} else if ( 'doaction2' === submitter.id ) {
			select = form.querySelector( 'select[name="action2"]' );
		}

		if ( select && 'delete' === select.value && ! window.confirm( config.confirmDelete ) ) {
			event.preventDefault();
		}
	} );
}() );
