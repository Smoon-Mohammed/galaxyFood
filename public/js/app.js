// Améliorations facultatives : sans JavaScript, tout le site reste utilisable.

// Messages : on peut les fermer, les confirmations disparaissent seules (pas les erreurs).
document.querySelectorAll('.toast').forEach((toast) => {
    toast.querySelector('button').addEventListener('click', () => toast.remove());
    if (toast.classList.contains('success')) setTimeout(() => toast.remove(), 6000);
});

// Un double clic n'envoie pas deux fois le formulaire.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.method !== 'post') return;
    if (form.dataset.sent) { event.preventDefault(); return; }
    form.dataset.sent = '1';
});
// Retour arrière du navigateur : la page peut être restaurée telle quelle, on réactive les formulaires.
window.addEventListener('pageshow', () => document.querySelectorAll('form[data-sent]').forEach((form) => delete form.dataset.sent));

// Accueil : recherche et type de cuisine. Le filtre est gardé dans l'adresse (partage, retour arrière).
const list = document.querySelector('[data-restaurants]');
if (list) {
    const cards = [...list.querySelectorAll('.resto')];
    const search = document.querySelector('[data-search]');
    const chips = [...document.querySelectorAll('[data-cuisine-chip]')];
    const count = document.querySelector('[data-count]');
    const none = document.querySelector('[data-none]');
    const simplify = (text) => text.toLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu, '').trim();

    const params = new URLSearchParams(location.search);
    const known = (value) => chips.some((chip) => chip.dataset.cuisineChip === value);
    let cuisine = known(params.get('cuisine')) ? params.get('cuisine') : '';
    search.value = params.get('q') ?? '';

    const apply = () => {
        const words = simplify(search.value).split(/\s+/);
        let shown = 0;
        cards.forEach((card) => {
            const text = simplify(card.dataset.text);
            card.hidden = !((!cuisine || card.dataset.cuisine === cuisine) && words.every((word) => text.includes(word)));
            if (!card.hidden) shown++;
        });
        chips.forEach((chip) => chip.setAttribute('aria-pressed', String(chip.dataset.cuisineChip === cuisine)));
        count.textContent = shown > 1 ? `${shown} restaurants ouverts` : `${shown} restaurant ouvert`;
        none.hidden = shown > 0;

        const query = new URLSearchParams();
        if (search.value.trim()) query.set('q', search.value.trim());
        if (cuisine) query.set('cuisine', cuisine);
        history.replaceState(null, '', location.pathname + (query.size ? `?${query}` : ''));
    };

    search.addEventListener('input', apply);
    chips.forEach((chip) => chip.addEventListener('click', () => { cuisine = chip.dataset.cuisineChip; apply(); }));
    document.querySelector('[data-reset]').addEventListener('click', () => { cuisine = ''; search.value = ''; apply(); search.focus(); });
    document.querySelectorAll('[data-js]').forEach((element) => { element.hidden = false; });
    apply();
}

// Délai d'acceptation : compte à rebours calé sur l'heure du serveur, en rouge la dernière minute.
document.querySelectorAll('[data-deadline]').forEach((element) => {
    const end = Date.now() + (element.dataset.deadline - element.dataset.now) * 1000;
    const tick = () => {
        const left = Math.max(0, Math.round((end - Date.now()) / 1000));
        element.textContent = `${Math.floor(left / 60)} min ${String(left % 60).padStart(2, '0')} s`;
        element.classList.toggle('late', left <= 60);
        if (left > 0) setTimeout(tick, 1000);
    };
    tick();
});

// Pages de suivi : elles se rechargent seules, sauf pendant l'envoi ou la saisie d'un formulaire ou si l'onglet est caché.
const refresh = document.querySelector('[data-refresh]');
if (refresh) {
    setInterval(() => {
        if (!document.hidden && !document.querySelector('form[data-sent], details[open]')) location.reload();
    }, refresh.dataset.refresh * 1000);
}
