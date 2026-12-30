/* Sidebar (off-canvas on small screens) */
const sidebar = document.querySelector('.app-sidebar');
const backdrop = document.querySelector('[data-sidebar-backdrop]');

const setSidebar = (open) => {
    sidebar?.classList.toggle('open', open);
    backdrop?.classList.toggle('show', open);
};

document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
    button.addEventListener('click', () => setSidebar(!sidebar?.classList.contains('open')));
});

backdrop?.addEventListener('click', () => setSidebar(false));

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') setSidebar(false);
});

/* Table search */
const normalize = (value) => value
    .toLocaleLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '');

const filterTable = (table, query) => {
    const rows = Array.from(table.querySelectorAll('tbody tr')).filter((row) => !row.hasAttribute('data-empty-row'));
    let visible = 0;

    rows.forEach((row) => {
        const match = query === '' || normalize(row.textContent).includes(query);
        row.hidden = !match;
        if (match) visible += 1;
    });

    let emptyRow = table.querySelector('tr[data-empty-row]');
    if (visible === 0 && rows.length > 0) {
        if (!emptyRow) {
            emptyRow = document.createElement('tr');
            emptyRow.setAttribute('data-empty-row', '');
            const cols = table.querySelectorAll('thead th').length || 1;
            const cell = document.createElement('td');
            cell.colSpan = cols;
            cell.className = 'empty-state';
            const message = document.createElement('p');
            message.textContent = 'Aucun résultat pour cette recherche.';
            cell.appendChild(message);
            emptyRow.appendChild(cell);
            table.querySelector('tbody')?.appendChild(emptyRow);
        }
        emptyRow.hidden = false;
    } else if (emptyRow) {
        emptyRow.hidden = true;
    }

    return { total: rows.length, visible };
};

document.querySelectorAll('[data-table-search]').forEach((input) => {
    const handler = () => {
        const query = normalize(input.value.trim());
        const scope = input.closest('[data-search-scope]') || document;
        const tables = Array.from(scope.querySelectorAll('table[data-filterable-table]'));

        if (tables.length === 0) return;

        const results = tables.map((table) => filterTable(table, query));
        const total = results.reduce((sum, item) => sum + item.total, 0);
        const visible = results.reduce((sum, item) => sum + item.visible, 0);

        scope.querySelectorAll('[data-table-count]').forEach((counter) => {
            if (!counter.dataset.original) counter.dataset.original = counter.textContent;
            const unit = total > 1 ? 'éléments' : 'élément';
            counter.textContent = query === ''
                ? counter.dataset.original
                : `${visible} ${visible > 1 ? 'éléments' : 'élément'} sur ${total} ${unit}`;
        });
    };

    input.addEventListener('input', handler);
});

/* Focus search with "/" */
document.addEventListener('keydown', (event) => {
    if (event.key !== '/' || event.metaKey || event.ctrlKey || event.altKey) return;
    const target = event.target;
    if (target instanceof HTMLInputElement || target instanceof HTMLTextAreaElement || target?.isContentEditable) return;

    const search = document.querySelector('input[data-table-search]');
    if (search) {
        event.preventDefault();
        search.focus();
    }
});

/* Video demo */
document.querySelectorAll('video[data-demo-video]').forEach((video) => {
    const chapters = Array.from(document.querySelectorAll('[data-video-seek]'));

    chapters.forEach((button) => {
        button.addEventListener('click', () => {
            video.currentTime = Number(button.dataset.videoSeek) || 0;
            video.play().catch(() => {});
        });
    });

    const syncChapters = () => {
        if (!chapters.length) return;
        const time = video.currentTime;
        let activeIndex = 0;
        chapters.forEach((button, index) => {
            if (time >= Number(button.dataset.videoSeek) - 0.1) activeIndex = index;
        });
        chapters.forEach((button, index) => button.classList.toggle('active', index === activeIndex));
    };

    video.addEventListener('timeupdate', syncChapters);
    video.addEventListener('loadedmetadata', syncChapters);
    video.addEventListener('seeked', syncChapters);

    if (!video.controls && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        video.removeAttribute('autoplay');
        video.pause();
    }
});

/* Preselect the public subscription plan on the account request form */
document.querySelectorAll('[data-plan]').forEach((link) => {
    link.addEventListener('click', () => {
        const plan = link.dataset.plan;
        const select = document.querySelector('#formule');
        if (select && plan) select.value = plan;
    });
});
