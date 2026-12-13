// Puts the chat bubble on a site that isn't WordPress. The settings page has the tag to paste.
( function () {
	var script = document.currentScript;

	// chat.js reads the route address from here.
	window.atsChat = { url: script.dataset.url };

	// The CSS and JS sit in the same folder as this file.
	var css = document.createElement( 'link' );
	css.rel = 'stylesheet';
	css.href = new URL( 'chat.css', script.src ).href;

	// The same markup the plugin prints for the floating bubble.
	var bubble = document.createElement( 'details' );
	bubble.className = 'ats-bubble';
	bubble.innerHTML =
		'<summary class="ats-bubble__button">Ask</summary>' +
		'<div class="ats-chat">' +
			'<h2 class="ats-chat__title" id="ats-embed-title">Ask a question</h2>' +
			'<div class="ats-chat__log" role="log" aria-live="polite" aria-labelledby="ats-embed-title"></div>' +
			'<form class="ats-chat__form">' +
				'<label class="ats-visually-hidden" for="ats-embed-input">Your question</label>' +
				'<input type="text" id="ats-embed-input" class="ats-chat__input" name="question" maxlength="300" placeholder="Type your question here" autocomplete="off" required>' +
				'<button type="submit" class="ats-chat__send">Ask</button>' +
			'</form>' +
		'</div>';

	// Added only after the CSS arrives, so the box never flashes unstyled.
	css.onload = function () {
		document.body.appendChild( bubble );
		var chat = document.createElement( 'script' );
		chat.src = new URL( 'chat.js', script.src ).href;
		document.body.appendChild( chat );
	};
	document.head.appendChild( css );
}() );
