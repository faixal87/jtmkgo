const tabList = document.querySelector('[data-landing-tabs]');
const tabs = Array.from(tabList.querySelectorAll('a'));
const panels = tabs.map((tab) => document.getElementById(tab.hash.slice(1)));

tabList.setAttribute('role', 'tablist');
panels.forEach((panel, index) => {
    tabs[index].setAttribute('role', 'tab');
    tabs[index].setAttribute('aria-controls', panel.id);
    panel.setAttribute('role', 'tabpanel');
});

function selectTab(index) {
    tabs.forEach((tab, position) => {
        const selected = position === index;
        tab.setAttribute('aria-selected', String(selected));
        tab.tabIndex = selected ? 0 : -1;
        panels[position].hidden = !selected;
    });
}

function selectFromHash() {
    selectTab(Math.max(0, tabs.findIndex((tab) => tab.hash === location.hash)));
}

function openTab(index) {
    selectTab(index);
    history.replaceState(null, '', tabs[index].hash);
}

tabs.forEach((tab, index) => {
    tab.addEventListener('click', (event) => {
        event.preventDefault();
        openTab(index);
    });
    tab.addEventListener('keydown', (event) => {
        const destinations = {
            ArrowLeft: (index + tabs.length - 1) % tabs.length,
            ArrowRight: (index + 1) % tabs.length,
            Home: 0,
            End: tabs.length - 1,
        };
        if (!(event.key in destinations)) return;

        event.preventDefault();
        const target = destinations[event.key];
        openTab(target);
        tabs[target].focus();
    });
});

selectFromHash();
window.addEventListener('hashchange', selectFromHash);

document.querySelectorAll('[data-filter-panel]').forEach((panel) => {
    const input = panel.querySelector('[data-filter-input]');
    const groups = Array.from(panel.querySelectorAll('[data-filter-group]'), (section) => ({
        section,
        rows: Array.from(section.querySelectorAll('[data-filter-row]'), (row) => ({
            row,
            text: row.dataset.filterText.toLowerCase(),
        })),
    }));
    const branches = panel.querySelectorAll('[data-filter-branch]');
    const empty = panel.querySelector('[data-filter-empty]');

    panel.querySelector('[data-filter-control]').hidden = false;
    input.addEventListener('input', () => {
        const terms = input.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
        for (const { section, rows } of groups) {
            for (const { row, text } of rows) {
                row.hidden = !terms.every((term) => text.includes(term));
            }
            section.hidden = terms.length > 0 && rows.every(({ row }) => row.hidden);
        }
        branches.forEach((branch) => {
            branch.hidden = !branch.querySelector('[data-filter-group]:not([hidden])');
        });
        // Matches no longer form a complete tree, so CSS drops the connectors.
        panel.classList.toggle('is-filtering', terms.length > 0);
        empty.hidden = groups.some(({ section }) => !section.hidden);
    });
});

document.querySelectorAll('.person-photo img').forEach((portrait) => {
    const hideMissingPortrait = () => { portrait.hidden = true; };
    portrait.addEventListener('error', hideMissingPortrait);
    if (portrait.complete && !portrait.naturalWidth) hideMissingPortrait();
});

const dialog = document.querySelector('[data-person-dialog]');
const dialogContent = dialog.querySelector('[data-dialog-content]');

document.querySelectorAll('[data-person-open]').forEach((button) => {
    button.addEventListener('click', () => {
        const source = button.closest('.person-card');
        const card = source.cloneNode(true);
        // The semester colour comes from the surrounding group, which the dialog is outside of.
        card.style.setProperty('--accent', getComputedStyle(source).getPropertyValue('--accent'));
        const photo = document.createElement('div');
        photo.className = 'person-photo';
        photo.append(...card.querySelector('[data-person-open]').childNodes);
        card.querySelector('[data-person-open]').replaceWith(photo);

        const classes = button.closest('.advisor-branch')?.querySelector('.class-branches');
        if (classes) card.querySelector('.person-body').append(classes.cloneNode(true));

        dialogContent.replaceChildren(card);
        dialog.setAttribute('aria-label', card.querySelector('.person-name').textContent);
        dialog.showModal();
    });
});

dialog.querySelector('[data-dialog-close]').addEventListener('click', () => dialog.close());
// The card fills the dialog, so a click on the dialog element itself is on the backdrop.
dialog.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
});
