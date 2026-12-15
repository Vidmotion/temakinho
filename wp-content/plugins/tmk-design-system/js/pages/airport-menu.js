/* Menu degli aeroporti — su telefono il PDF si apre piccolo, con molto vuoto attorno: un solo passo di
   zoom lo porta a riempire la larghezza e il testo diventa leggibile senza pizzicare lo schermo.
   Il visualizzatore (plugin 3D Flipbook) vive in un iframe dello stesso sito e non espone un'API:
   si preme il suo stesso pulsante "ingrandisci", come farebbe chi legge. Se qualcosa cambia (plugin
   aggiornato, pulsante rinominato) non succede nulla di male: resta lo zoom di partenza. */
(function () {
	'use strict';
	if (!document.body.classList.contains('tmk-airport-menu')) { return; }
	if (!window.matchMedia('(max-width: 767px)').matches) { return; }

	var MAX_TRIES = 60;      // 60 x 250 ms = 15 s, poi si rinuncia
	var tries = 0;

	function zoomedIn(doc) {
		var out = doc.querySelector('.cmdZoomOut');
		return !!out && !/\bdisabled\b/.test(out.className);
	}

	function step() {
		var frame = document.querySelector('.tmk-menu-flipbook iframe');
		var doc = null;
		try { doc = frame && frame.contentDocument; } catch (e) { return; }
		var zoomIn = doc && doc.querySelector('.cmdZoomIn');
		// Il pulsante esiste prima che il PDF sia pronto: si aspetta la tela e si controlla che lo zoom
		// sia davvero cambiato (il pulsante "riduci" smette di essere disattivato).
		if (zoomIn && doc.querySelector('canvas')) {
			if (zoomedIn(doc)) { return; }
			zoomIn.click();
		}
		if (tries++ < MAX_TRIES) { setTimeout(step, 250); }
	}

	setTimeout(step, 250);
}());
