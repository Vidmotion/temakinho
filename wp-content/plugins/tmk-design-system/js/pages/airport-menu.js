/* Menu degli aeroporti — il logo in testa porta alla home: chi legge il menu dal QR non deve finire
   sul sito. Il suo link viene riportato alla pagina stessa (si ricarica il menu, non si esce).
   Il resto dell'uscita dalla pagina (voci del menu, footer) e' risolto in PHP e CSS. */
(function () {
	'use strict';
	if (!document.body.classList.contains('tmk-airport-menu')) { return; }

	var logos = document.querySelectorAll('#tmk-header a[href]');
	for (var i = 0; i < logos.length; i++) {
		// Solo il link che contiene un'immagine (il logo): il pulsante "Prenota ora" non si tocca.
		if (logos[i].querySelector('img, svg')) {
			logos[i].setAttribute('href', window.location.pathname);
		}
	}
}());
