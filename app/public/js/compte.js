const fenetre = document.querySelector('#connexion');
if (fenetre && typeof fenetre.showModal === 'function') {
    const lien = document.querySelector('#mes');
    lien.addEventListener('click', event => {
        event.preventDefault();
        fenetre.showModal();
    });
    document.querySelector('#fermer').addEventListener('click', event => {
        event.preventDefault();
        fenetre.close();
    });
    if (fenetre.open) {
        fenetre.removeAttribute("open");
        fenetre.showModal();
    }
    fenetre.addEventListener('close', () => {
        document.querySelector('#mdp-client').value = '';
        lien.focus();
    });

}
