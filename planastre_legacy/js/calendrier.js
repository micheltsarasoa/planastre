/* JMS 18/12/2026 : choix des dates dans un calendrier.
   Remplit les trois listes jour / mois / annee generees par objet->calendrier(), qui restent dans le formulaire mais masquees.
   Sans JavaScript, les trois listes restent utilisables. */
(function () {
	var MOIS = ['janvier', 'f\u00e9vrier', 'mars', 'avril', 'mai', 'juin', 'juillet', 'ao\u00fbt', 'septembre', 'octobre', 'novembre', 'd\u00e9cembre'];
	var JOURS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
	var feries = window.planastreFeries || [];
	var champs = [];
	var actif = null; // champ dont le calendrier est ouvert
	var curseur; // jour qui a le focus dans le calendrier

	var popup = document.createElement('div');
	popup.className = 'cal-popup';
	popup.setAttribute('role', 'dialog');
	popup.setAttribute('aria-label', 'Choisir une date');
	popup.style.display = 'none';
	document.body.appendChild(popup);

	function deux(n) { return (n < 10 ? '0' : '') + n; }
	function iso(d) { return d.getFullYear() + '-' + deux(d.getMonth() + 1) + '-' + deux(d.getDate()); }
	function plusJours(d, n) { return new Date(d.getFullYear(), d.getMonth(), d.getDate() + n); }
	// Meme jour n mois plus loin, ou dernier jour du mois s'il est plus court
	function plusMois(d, n) {
		var dernier = new Date(d.getFullYear(), d.getMonth() + n + 1, 0).getDate();
		return new Date(d.getFullYear(), d.getMonth() + n, Math.min(d.getDate(), dernier));
	}

	function lire(c) { return new Date(+c.annee.value, +c.mois.value - 1, +c.jour.value); }
	function afficher(c) {
		var d = lire(c);
		var texte = JOURS[d.getDay()].substr(0, 3) + '. ' + deux(d.getDate()) + '/' + deux(d.getMonth() + 1) + '/' + d.getFullYear();
		c.bouton.textContent = texte;
		c.bouton.setAttribute('aria-label', 'Choisir une date, ' + texte);
	}
	function borner(d) {
		if (d < actif.min) return actif.min;
		return d > actif.max ? actif.max : d;
	}

	function bouton(parent, texte, titre, action) {
		var b = document.createElement('button');
		b.type = 'button';
		b.textContent = texte;
		if (titre) { b.title = titre; b.setAttribute('aria-label', titre); }
		b.onclick = action;
		parent.appendChild(b);
		return b;
	}
	function element(parent, nom, classe, texte) {
		var e = document.createElement(nom);
		if (classe) e.className = classe;
		if (texte) e.textContent = texte;
		parent.appendChild(e);
		return e;
	}

	function aller(d) {
		curseur = borner(d);
		dessiner();
	}
	function ecrire(c, d) {
		c.jour.value = deux(d.getDate());
		c.mois.value = deux(d.getMonth() + 1);
		c.annee.value = d.getFullYear();
		afficher(c);
	}
	function choisir(d) {
		var c = actif;
		ecrire(c, d);
		// La date de fin prend la valeur de la date de debut du meme formulaire
		if (c.jour.name === 'dateDebut_jour') {
			for (var i = 0; i < champs.length; i++) {
				if (champs[i].jour.name === 'dateFin_jour' && champs[i].jour.form === c.jour.form) ecrire(champs[i], d);
			}
		}
		fermer();
		c.bouton.focus();
	}

	function dessiner() {
		var choisi = iso(lire(actif)), ajd = iso(new Date());
		popup.innerHTML = '';

		var entete = element(popup, 'div', 'cal-entete');
		bouton(entete, '\u00ab', 'Ann\u00e9e pr\u00e9c\u00e9dente', function () { aller(plusMois(curseur, -12)); });
		bouton(entete, '\u2039', 'Mois pr\u00e9c\u00e9dent', function () { aller(plusMois(curseur, -1)); });
		element(entete, 'strong', '', MOIS[curseur.getMonth()] + ' ' + curseur.getFullYear());
		bouton(entete, '\u203a', 'Mois suivant', function () { aller(plusMois(curseur, 1)); });
		bouton(entete, '\u00bb', 'Ann\u00e9e suivante', function () { aller(plusMois(curseur, 12)); });

		var table = element(popup, 'table');
		var ligne = element(element(table, 'thead'), 'tr');
		for (var i = 1; i <= 7; i++) element(ligne, 'th', '', JOURS[i % 7].substr(0, 2));

		var corps = element(table, 'tbody');
		var premier = new Date(curseur.getFullYear(), curseur.getMonth(), 1);
		var d = plusJours(premier, -((premier.getDay() + 6) % 7)); // lundi de la premiere semaine
		for (var s = 0; s < 6; s++) { // toujours 6 semaines : la hauteur ne change pas
			ligne = element(corps, 'tr');
			for (var j = 0; j < 7; j++, d = plusJours(d, 1)) {
				var cellule = element(ligne, 'td');
				if (d.getMonth() !== curseur.getMonth()) { cellule.innerHTML = '&nbsp;'; continue; }
				ajouterJour(cellule, d, choisi, ajd);
			}
		}

		var pied = element(popup, 'div', 'cal-pied');
		bouton(pied, "Aujourd'hui", '', function () { choisir(borner(plusJours(new Date(), 0))); });

		popup.querySelector('.cal-curseur').focus();
	}
	function ajouterJour(cellule, d, choisi, ajd) {
		var cle = iso(d), ferie = feries.indexOf(cle) !== -1;
		var b = bouton(cellule, d.getDate(), '', function () { choisir(d); });
		var classes = ['cal-jour'];
		// Grises mais cliquables : le calendrier d'astreinte et les filtres portent aussi sur ces jours
		if (ferie || d.getDay() % 6 === 0) classes.push('cal-off');
		if (cle === ajd) classes.push('cal-ajd');
		if (cle === choisi) { classes.push('cal-choisi'); b.setAttribute('aria-pressed', 'true'); }
		if (cle === iso(curseur)) classes.push('cal-curseur'); else b.tabIndex = -1;
		b.className = classes.join(' ');
		b.setAttribute('data-date', cle);
		b.setAttribute('aria-label', JOURS[d.getDay()] + ' ' + d.getDate() + ' ' + MOIS[d.getMonth()] + ' ' + d.getFullYear() + (ferie ? ', jour f\u00e9ri\u00e9' : ''));
		if (ferie) b.title = 'Jour f\u00e9ri\u00e9';
	}

	function ouvrir(c) {
		actif = c;
		c.bouton.setAttribute('aria-expanded', 'true');
		popup.style.left = popup.style.top = '0';
		popup.style.display = 'block';
		aller(lire(c));
		placer();
	}
	// Sous le bouton, ou au-dessus s'il n'y a pas la place
	function placer() {
		var r = actif.bouton.getBoundingClientRect(), h = popup.offsetHeight, l = popup.offsetWidth;
		var haut = r.bottom + 4;
		if (haut + h > window.innerHeight) haut = Math.max(4, r.top - h - 4);
		popup.style.top = haut + 'px';
		popup.style.left = Math.max(4, Math.min(r.left, document.documentElement.clientWidth - l - 4)) + 'px';
	}
	function fermer() {
		if (!actif) return;
		actif.bouton.setAttribute('aria-expanded', 'false');
		actif = null;
		popup.style.display = 'none';
	}

	popup.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') {
			var b = actif.bouton;
			fermer();
			b.focus();
			return;
		}
		if (!/cal-jour/.test(e.target.className)) return;
		var d = null;
		if (e.key === 'ArrowLeft') d = plusJours(curseur, -1);
		else if (e.key === 'ArrowRight') d = plusJours(curseur, 1);
		else if (e.key === 'ArrowUp') d = plusJours(curseur, -7);
		else if (e.key === 'ArrowDown') d = plusJours(curseur, 7);
		else if (e.key === 'PageUp') d = plusMois(curseur, -1);
		else if (e.key === 'PageDown') d = plusMois(curseur, 1);
		if (!d) return;
		e.preventDefault();
		aller(d);
	});
	document.addEventListener('mousedown', function (e) {
		if (actif && !popup.contains(e.target) && e.target !== actif.bouton) fermer();
	});
	window.addEventListener('resize', fermer);
	window.addEventListener('scroll', function (e) {
		if (actif && !popup.contains(e.target)) placer();
	}, true);

	function installer(bloc) {
		var listes = bloc.getElementsByTagName('select');
		var c = { jour: listes[0], mois: listes[1], annee: listes[2] };
		c.min = new Date(+c.annee.options[0].value, 0, 1);
		c.max = new Date(+c.annee.options[c.annee.options.length - 1].value, 11, 31);
		c.bouton = bouton(bloc, '', '', function () {
			if (actif === c) fermer(); else { fermer(); ouvrir(c); }
		});
		c.bouton.className = 'cal-bouton';
		c.bouton.setAttribute('aria-haspopup', 'dialog');
		c.bouton.setAttribute('aria-expanded', 'false');
		bloc.className += ' cal-actif';
		afficher(c);
		champs.push(c);
	}
	var blocs = document.querySelectorAll('.cal-champ');
	for (var i = 0; i < blocs.length; i++) installer(blocs[i]);

	// Le navigateur peut restaurer les listes apres un rechargement ou un retour arriere
	window.addEventListener('pageshow', function () {
		for (var i = 0; i < champs.length; i++) afficher(champs[i]);
	});
})();
