/* JMS 18/12/2026 : plannings de l'accueil et des attributions */
(function () {
	var CLE = 'planastre_tma';

	// Le tableau visible occupe la hauteur restante de l'ecran : seul le tableau defile, pas la page.
	function ajuster() {
		var blocs = document.querySelectorAll('.planning-scroll');
		for (var i = 0; i < blocs.length; i++) {
			if (blocs[i].offsetParent === null) continue;
			var haut = blocs[i].getBoundingClientRect().top + window.pageYOffset;
			blocs[i].style.maxHeight = Math.max(250, window.innerHeight - haut - 12) + 'px';
		}
	}

	// Place le jour courant juste apres les colonnes fixes.
	function allerAujourdhui() {
		var blocs = document.querySelectorAll('.planning-scroll');
		for (var i = 0; i < blocs.length; i++) {
			var jour = blocs[i].querySelector('.planning-ajd');
			var coin = blocs[i].querySelector('.planning-coin');
			if (blocs[i].offsetParent === null || !jour) continue;
			blocs[i].scrollLeft += jour.getBoundingClientRect().left - coin.getBoundingClientRect().right;
		}
	}

	// Affiche le tableau de la TMA choisie et la retient pour le changement de plage.
	window.catsel = function (sel) {
		for (var i = 0; i < sel.options.length; i++) {
			var bloc = document.getElementById(sel.options[i].value);
			if (bloc) bloc.style.display = (i === sel.selectedIndex) ? 'block' : 'none';
		}
		try { sessionStorage.setItem(CLE, sel.options[sel.selectedIndex].text); } catch (e) {}
		ajuster();
		allerAujourdhui();
	};

	var sel = document.getElementById('planning-tma');
	if (sel) {
		var tma = null;
		try { tma = sessionStorage.getItem(CLE); } catch (e) {}
		sel.selectedIndex = 0;
		for (var i = 0; i < sel.options.length; i++) {
			if (sel.options[i].text === tma) sel.selectedIndex = i;
		}
		window.catsel(sel);
	} else {
		ajuster();
		allerAujourdhui();
	}
	window.addEventListener('resize', ajuster);
	window.addEventListener('load', ajuster);
})();
