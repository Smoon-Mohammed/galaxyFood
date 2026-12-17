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
