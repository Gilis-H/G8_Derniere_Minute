// Les choix restent provisoires jusqu'à la confirmation de tout le planning.
const planning = document.querySelector('#planning');
const listes = Array.from(planning.querySelectorAll('select'));
const catalogue = document.querySelector('#catalogue').content.querySelectorAll('option');
const duree = Number(planning.dataset.duree);

function actualiser() {
    // Lire toutes les sélections avant de reconstruire les options.
    const choix = listes.map(liste => ({
        liste,
        debut: Number(liste.dataset.debut),
        valeur: liste.value
    }));
    let modifications = 0;
    for (const ligne of choix) {
        const {liste, debut, valeur} = ligne;
        const occupees = new Set(choix
            .filter(autre => autre !== ligne && Math.abs(autre.debut - debut) < duree)
            .map(autre => autre.valeur));

        const options = [new Option('Sans mallette', '0')];
        const invalide = liste.querySelector('[data-invalide]');
        if (invalide && valeur === invalide.value) {
            options.push(invalide);
        }
        for (const modele of catalogue) {
            if (!occupees.has(modele.value) || modele.value === valeur) {
                options.push(modele.cloneNode(true));
            }
        }
        liste.replaceChildren(...options);
        liste.value = valeur;
        const modifiee = valeur !== liste.dataset.initial;
        const section = liste.closest('section');
        section.querySelector('[data-enregistre]').hidden = modifiee;
        section.querySelector('[data-modification]').hidden = !modifiee;
        if (modifiee) modifications++;
    }
    planning.querySelector('button').disabled = modifications === 0;
    planning.querySelector('[aria-live]').textContent = modifications
        ? 'Séances modifiées : ' + modifications : '';
}

planning.addEventListener('change', actualiser);
window.addEventListener('pageshow', actualiser);
actualiser();
