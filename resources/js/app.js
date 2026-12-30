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

/* Auto-fill rent & caution on contract/payment forms */
const bienSelect = document.querySelector('select#bien_id[data-autofill-loyer]');
const loyerInput = document.querySelector('input#loyer');
const cautionInput = document.querySelector('input#caution');

bienSelect?.addEventListener('change', () => {
    const option = bienSelect.selectedOptions[0];
    const loyer = Number(option?.dataset.loyer || 0);
    if (!loyer) return;
    if (loyerInput && (!loyerInput.value || loyerInput.dataset.autofilled === '1')) {
        loyerInput.value = String(loyer);
        loyerInput.dataset.autofilled = '1';
    }
    if (cautionInput && (cautionInput.value === '' || cautionInput.value === '0' || cautionInput.dataset.autofilled === '1')) {
        cautionInput.value = String(loyer * 2);
        cautionInput.dataset.autofilled = '1';
    }
});

loyerInput?.addEventListener('input', () => {
    delete loyerInput.dataset.autofilled;
});
cautionInput?.addEventListener('input', () => {
    delete cautionInput.dataset.autofilled;
});

const bailSelect = document.querySelector('select#bail_id[data-autofill-montant]');
const montantInput = document.querySelector('input#montant');

bailSelect?.addEventListener('change', () => {
    const option = bailSelect.selectedOptions[0];
    const loyer = Number(option?.dataset.loyer || 0);
    if (loyer && montantInput && (!montantInput.value || montantInput.dataset.autofilled === '1')) {
        montantInput.value = String(loyer);
        montantInput.dataset.autofilled = '1';
    }
});

montantInput?.addEventListener('input', () => {
    delete montantInput.dataset.autofilled;
});

/* Live total calculator on subscription form */
const subForm = document.querySelector('form[data-subscription-form]');
if (subForm) {
    const formuleSelect = subForm.querySelector('#formule');
    const dureeSelect = subForm.querySelector('#duree_mois');
    const totalTarget = subForm.querySelector('[data-subscription-total]');
    const prixMap = JSON.parse(subForm.dataset.prices || '{}');

    const updateTotal = () => {
        const prix = Number(prixMap[formuleSelect?.value] || 0);
        const duree = Number(dureeSelect?.value || 1);
        const total = prix * duree;
        if (totalTarget) {
            totalTarget.textContent = total > 0
                ? `Payer ${new Intl.NumberFormat('fr-FR').format(total)} FCFA en ligne`
                : 'Payer en ligne';
        }
    };

    formuleSelect?.addEventListener('change', updateTotal);
    dureeSelect?.addEventListener('change', updateTotal);
    updateTotal();
}

/* Filter read-only portal target options by selected role */
const typeAccesSelect = document.querySelector('#type_acces[data-filter-cible]');
const cibleSelect = document.querySelector('#cible_id');

if (typeAccesSelect && cibleSelect) {
    const syncCibleOptions = () => {
        const type = typeAccesSelect.value;
        let firstVisible = null;
        Array.from(cibleSelect.querySelectorAll('optgroup')).forEach((group) => {
            const match = group.dataset.type === type;
            group.hidden = !match;
            group.disabled = !match;
            if (match && !firstVisible) {
                firstVisible = group.querySelector('option');
            }
        });
        if (firstVisible) {
            cibleSelect.value = firstVisible.value;
        }
    };

    typeAccesSelect.addEventListener('change', syncCibleOptions);
    syncCibleOptions();
}

/* Sortable tables */
const parseSortValue = (text) => {
    const clean = text.trim();
    const dateMatch = clean.match(/^(\d{2})\/(\d{2})\/(\d{4})/);
    if (dateMatch) {
        return Number(`${dateMatch[3]}${dateMatch[2]}${dateMatch[1]}`);
    }
    const fcfaMatch = clean.match(/^([\d\s]+)\s*FCFA/i);
    if (fcfaMatch) {
        return Number(fcfaMatch[1].replace(/\s+/g, ''));
    }
    return normalize(clean);
};

document.querySelectorAll('table[data-filterable-table]').forEach((table) => {
    const headers = Array.from(table.querySelectorAll('thead th'));
    headers.forEach((th, colIndex) => {
        const label = th.textContent.trim().toLowerCase();
        if (label === 'actions' || label === 'action' || label === 'quittance') return;

        th.style.cursor = 'pointer';
        th.title = 'Cliquer pour trier';

        const indicator = document.createElement('span');
        indicator.dataset.sortIndicator = '';
        indicator.textContent = ' ↕';
        indicator.style.opacity = '0.45';
        indicator.style.fontSize = '10px';
        th.appendChild(indicator);

        th.addEventListener('click', () => {
            const tbody = table.querySelector('tbody');
            if (!tbody) return;
            const asc = th.dataset.sortDir !== 'asc';
            headers.forEach((h) => {
                delete h.dataset.sortDir;
                const ind = h.querySelector('[data-sort-indicator]');
                if (ind) {
                    ind.textContent = ' ↕';
                    ind.style.opacity = '0.45';
                }
            });
            th.dataset.sortDir = asc ? 'asc' : 'desc';
            indicator.textContent = asc ? ' ▲' : ' ▼';
            indicator.style.opacity = '1';

            const rows = Array.from(tbody.querySelectorAll('tr')).filter((r) => !r.hasAttribute('data-empty-row'));
            rows.sort((a, b) => {
                const va = parseSortValue(a.children[colIndex]?.textContent || '');
                const vb = parseSortValue(b.children[colIndex]?.textContent || '');
                if (typeof va === 'number' && typeof vb === 'number') {
                    return asc ? va - vb : vb - va;
                }
                return asc
                    ? String(va).localeCompare(String(vb), 'fr')
                    : String(vb).localeCompare(String(va), 'fr');
            });

            rows.forEach((row) => tbody.appendChild(row));
        });
    });
});

/* Custom JS confirmation modal for delete forms */
const createConfirmModal = () => {
    const overlay = document.createElement('div');
    overlay.style.cssText = 'position:fixed;inset:0;background:rgba(15,23,42,.5);display:none;align-items:center;justify-content:center;z-index:9999;padding:16px;';
    overlay.innerHTML = `
        <div style="background:#fff;border-radius:14px;max-width:400px;width:100%;padding:22px;box-shadow:0 20px 45px rgba(15,23,42,.2);">
            <h3 style="margin:0 0 8px;font-size:17px;color:#0f172a;">Confirmer l’action</h3>
            <p data-confirm-text style="margin:0 0 18px;font-size:14px;color:#475569;"></p>
            <div style="display:flex;justify-content:flex-end;gap:10px;">
                <button type="button" data-confirm-cancel class="btn btn-light btn-sm">Annuler</button>
                <button type="button" data-confirm-ok class="btn btn-primary btn-sm" style="background:#be123c;border-color:#be123c;">Confirmer</button>
            </div>
        </div>
    `;
    document.body.appendChild(overlay);
    return overlay;
};

const confirmOverlay = createConfirmModal();
let pendingConfirmForm = null;

confirmOverlay.querySelector('[data-confirm-cancel]')?.addEventListener('click', () => {
    confirmOverlay.style.display = 'none';
    pendingConfirmForm = null;
});
confirmOverlay.addEventListener('click', (e) => {
    if (e.target === confirmOverlay) {
        confirmOverlay.style.display = 'none';
        pendingConfirmForm = null;
    }
});
confirmOverlay.querySelector('[data-confirm-ok]')?.addEventListener('click', () => {
    if (pendingConfirmForm) {
        const form = pendingConfirmForm;
        pendingConfirmForm = null;
        confirmOverlay.style.display = 'none';
        form.dataset.confirmed = '1';
        form.submit();
    }
});

document.querySelectorAll('form[onsubmit*="confirm("]').forEach((form) => {
    const raw = form.getAttribute('onsubmit') || '';
    const match = raw.match(/confirm\(['"](.+?)['"]\)/);
    const message = match ? match[1] : 'Confirmer la suppression ?';
    form.removeAttribute('onsubmit');
    form.addEventListener('submit', (e) => {
        if (form.dataset.confirmed === '1') return;
        e.preventDefault();
        pendingConfirmForm = form;
        const textEl = confirmOverlay.querySelector('[data-confirm-text]');
        if (textEl) textEl.textContent = message;
        confirmOverlay.style.display = 'flex';
    });
});

/* Password visibility toggle */
document.querySelectorAll('[data-toggle-password]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.togglePassword);
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.textContent = show ? 'Masquer' : 'Afficher';
    });
});

/* Dismissible success alerts & double-submit guard */
document.querySelectorAll('.alert-success').forEach((alert) => {
    setTimeout(() => {
        alert.style.transition = 'opacity .35s ease';
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 350);
    }, 5000);
});

document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', () => {
        const btn = form.querySelector('button[type="submit"]:not([name])');
        if (btn && !btn.disabled) {
            setTimeout(() => {
                btn.disabled = true;
            }, 0);
            setTimeout(() => {
                btn.disabled = false;
            }, 4000);
        }
    });
});

/* Reveal shared page sections as they enter the viewport */
const motionTargets = document.querySelectorAll([
    '.hero-copy',
    '.hero-stage',
    '.hero-metrics-inner > div',
    '.section-head',
    '.bento-card',
    '.workflow-card',
    '.pricing-card',
    '.access-panel',
    '.demo-head',
    '.demo-player',
    '.demo-chapters > *',
    '.auth-card',
    '.page-head',
    '.kpi-card',
    '.card',
    '.chart',
].join(','));

if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches
    && 'IntersectionObserver' in window
    && motionTargets.length > 0) {
    document.documentElement.classList.add('motion-ready');

    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;

            entry.target.classList.add('motion-visible');
            observer.unobserve(entry.target);
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -32px 0px' });

    motionTargets.forEach((element, index) => {
        element.dataset.motionReveal = '';
        element.style.setProperty('--motion-delay', `${(index % 5) * 55}ms`);

        if (element.matches('.chart')) {
            element.querySelectorAll('.bar').forEach((bar, barIndex) => {
                bar.style.setProperty('--bar-delay', `${barIndex * 35}ms`);
            });
        }

        revealObserver.observe(element);
    });
}
