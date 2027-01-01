(() => {
    const $$ = (s, el = document) => [...el.querySelectorAll(s)];

    // Mobile menu
    const menu = document.querySelector('.menu-btn');
    const nav = document.getElementById('nav');
    menu?.addEventListener('click', () => {
        menu.setAttribute('aria-expanded', nav.classList.toggle('open'));
    });

    // Dark mode: follows the device until the visitor picks a side
    const root = document.documentElement;
    const toggle = document.querySelector('[data-theme-toggle]');
    const paint = (dark) => {
        root.classList.toggle('dark', dark);
        toggle?.setAttribute('aria-pressed', dark);
    };
    paint(root.classList.contains('dark'));
    toggle?.addEventListener('click', () => {
        const theme = root.classList.contains('dark') ? 'light' : 'dark';
        paint(theme === 'dark');
        try { localStorage.setItem('theme', theme); } catch { /* storage blocked: lasts for this page */ }
        // Keeps the Filament form on /register in step
        dispatchEvent(new CustomEvent('theme-changed', { detail: theme }));
    });
    matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
        let saved = null;
        try { saved = localStorage.getItem('theme'); } catch { /* storage blocked */ }
        if (!['light', 'dark'].includes(saved)) paint(e.matches);
    });

    // Text size: every size in the stylesheet follows the root font size
    const sizes = [90, 100, 110, 120, 130, 140];
    const steps = $$('[data-text-step]');
    let size = Math.max(0, sizes.indexOf(parseInt(root.style.fontSize || '100', 10)));
    const limit = () => steps.forEach((b) => b.setAttribute('aria-disabled', !(size + Number(b.dataset.textStep) in sizes)));
    limit();
    steps.forEach((b) => b.addEventListener('click', () => {
        const next = size + Number(b.dataset.textStep);
        if (!(next in sizes)) return;
        size = next;
        root.style.fontSize = sizes[size] === 100 ? '' : `${sizes[size]}%`;
        root.classList.toggle('text-big', sizes[size] > 100);
        limit();
        document.querySelector('.text-size [role=status]').textContent = `${sizes[size]}%`;
        try { localStorage.setItem('text-size', sizes[size]); } catch { /* storage blocked: lasts for this page */ }
    }));

    // Dialogs: [data-open="id"] opens, [data-close] or a backdrop click closes
    document.addEventListener('click', (e) => {
        const opener = e.target.closest('[data-open]');
        if (opener) {
            const dialog = document.getElementById(opener.dataset.open);
            // Values such as data-set-event_id="4" are copied into the dialog
            for (const { name, value } of opener.attributes) {
                if (!name.startsWith('data-set-')) continue;
                for (const el of $$(`[data-field="${name.slice(9)}"]`, dialog)) {
                    if (el.tagName === 'INPUT') el.value = value;
                    else if (el.tagName === 'IMG') { el.src = value; el.hidden = !value; }
                    else el.textContent = value;
                }
            }
            dialog.showModal();
        }
        if (e.target.closest('[data-close]') || e.target.matches('dialog:not(#lightbox)')) {
            e.target.closest('dialog')?.close();
        }
    });
    $$('dialog[data-autoopen]').forEach((d) => d.showModal());

    // Tabs
    $$('[role=tablist]').forEach((list) => {
        const tabs = $$('[role=tab]', list);
        const select = (tab) => tabs.forEach((t) => {
            t.setAttribute('aria-selected', t === tab);
            t.tabIndex = t === tab ? 0 : -1;
            document.getElementById(t.getAttribute('aria-controls')).hidden = t !== tab;
        });
        tabs.forEach((t, i) => {
            t.addEventListener('click', () => select(t));
            t.addEventListener('keydown', (e) => {
                const step = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
                if (!step) return;
                const next = tabs[(i + step + tabs.length) % tabs.length];
                select(next);
                next.focus();
            });
        });
    });

    // Year, tenure and event tabs: fetch the page behind the link and swap in its [data-swap] section
    let pending;
    let shown = location.pathname + location.search;
    const swap = async (url, push) => {
        pending?.abort();
        const request = pending = new AbortController();
        const section = document.querySelector('[data-swap]');
        section.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, { signal: request.signal });
            if (!response.ok) throw new Error(response.status);
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = page.querySelector('[data-swap]');
            if (!next) throw new Error('No section to swap');
            const focused = section.querySelector('.choices')?.contains(document.activeElement);
            section.replaceWith(next);
            if (push) history.pushState(null, '', url);
            shown = location.pathname + location.search;
            // The language link carries the current address
            const lang = page.querySelector('a.lang');
            if (lang) document.querySelector('a.lang').href = lang.href;
            if (focused) next.querySelector('.choices [aria-current]')?.focus({ preventScroll: true });
        } catch (error) {
            if (error.name !== 'AbortError') location.assign(url);
        }
    };
    document.addEventListener('click', (e) => {
        const tab = e.target.closest('[data-swap] .choices a');
        if (!tab || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        e.preventDefault();
        $$('a', tab.parentElement).forEach((a) => a.removeAttribute('aria-current'));
        tab.setAttribute('aria-current', 'page');
        swap(tab.href, tab.href !== location.href);
    });
    addEventListener('popstate', () => {
        if (document.querySelector('[data-swap]') && location.pathname + location.search !== shown) swap(location.href, false);
    });

    // Guard against double submits
    $$('form[method=POST]').forEach((f) => f.addEventListener('submit', () => {
        const b = f.querySelector('[type=submit]');
        if (b) b.disabled = true;
    }));
    addEventListener('pageshow', () => $$('form[method=POST] [type=submit]').forEach((b) => { b.disabled = false; }));

    // Copy bank details
    $$('[data-copy]').forEach((b) => b.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(b.dataset.copy);
            const label = b.textContent;
            b.textContent = b.dataset.copied;
            setTimeout(() => { b.textContent = label; }, 1800);
        } catch { /* clipboard blocked: the details are on screen anyway */ }
    }));

    // Lightbox: looked up on each click, because tabs replace the photos
    let at = 0;
    const show = (i) => {
        const shots = $$('[data-lightbox]');
        at = (i + shots.length) % shots.length;
        const img = document.querySelector('#lightbox img');
        img.src = shots[at].href;
        img.alt = shots[at].querySelector('img')?.alt ?? '';
    };
    document.addEventListener('click', (e) => {
        const box = document.getElementById('lightbox');
        const shot = e.target.closest('[data-lightbox]');
        if (!box) return;
        if (shot) {
            e.preventDefault();
            show($$('[data-lightbox]').indexOf(shot));
            box.showModal();
        } else if (e.target === box) box.close();
        else if (e.target.closest('#lightbox .prev')) show(at - 1);
        else if (e.target.closest('#lightbox .next')) show(at + 1);
    });
    document.addEventListener('keydown', (e) => {
        if (!document.getElementById('lightbox')?.open) return;
        if (e.key === 'ArrowLeft') show(at - 1);
        if (e.key === 'ArrowRight') show(at + 1);
    });
})();
