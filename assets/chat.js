// Runs once per chat box, so two boxes on one page work on their own.
document.querySelectorAll( '.ats-chat' ).forEach( function ( box ) {
	var log   = box.querySelector( '.ats-chat__log' );
	var form  = box.querySelector( '.ats-chat__form' );
	var input = box.querySelector( '.ats-chat__input' );
    var button = box.querySelector( '.ats-chat__send' );

	// Adds one bubble to the message list. type is 'user', 'bot' or 'error'.
	function addMessage( text, type ) {
		var msg = document.createElement( 'div' );
		msg.className = 'ats-msg ats-msg--' + type;
		msg.textContent = text; // textContent shows typed HTML as plain text.
		log.appendChild( msg );
		log.scrollTop = log.scrollHeight; // Keep the newest message in view.

        return msg;
	}

    // Adds a list of page links under a reply. Each source has a title and a url.
	function addSources( msg, sources ) {
		if ( ! sources || ! sources.length ) {
			return;
		}
		var list = document.createElement( 'ul' );
		list.className = 'ats-msg__sources';
		sources.forEach( function ( source ) {
			var item = document.createElement( 'li' );
			var link = document.createElement( 'a' );
			link.href = source.url;
			link.textContent = source.title;
			item.appendChild( link );
			list.appendChild( item );
		} );
		msg.appendChild( list );
		log.scrollTop = log.scrollHeight;
	}

	// Pressing Enter and clicking Ask both fire "submit".
	form.addEventListener( 'submit', function ( event ) {
		event.preventDefault(); // Stop the page from reloading.
		var question = input.value.trim();
		if ( question.length < 3 || button.disabled ) {
			return;
		}
		addMessage( question, 'user' );
		input.value = '';
		button.disabled = true; // No double sends while we wait.

		fetch( window.atsChat.url, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify( { question: question } )
		} )
			.then( function ( response ) {
				// response.json() reads the body, then hands it on as "data".
				return response.json().then( function ( data ) {
					if ( response.ok ) {
						addSources( addMessage( data.answer, 'bot' ), data.sources );
					} else {
						addMessage( data.message, 'error' ); // WordPress puts errors in "message".
					}
				} );
			} )
			.catch( function () {
				addMessage( 'Something went wrong. Please try again.', 'error' );
			} )
			.finally( function () {
				button.disabled = false;
			} );
	} );
} );