/* Member pages: Amen, share, copy, prayers, search and the phone tab bar. Loaded by includes/footer.php for members. */
(function () {
    'use strict';

    const flash = (button, text) => {
        const label = button.querySelector('span') || button;
        if (button.dataset.label === undefined) button.dataset.label = label.textContent;
        label.textContent = text;
        clearTimeout(button.flashTimer);
        button.flashTimer = setTimeout(() => { label.textContent = button.dataset.label; }, 2200);
    };

    const sayAmen = async (button) => {
        if (button.dataset.busy) return;
        button.dataset.busy = '1';
        try {
            const body = new URLSearchParams({ type: button.dataset.amen, key: button.dataset.key, csrf_token: button.dataset.token });
            const response = await fetch(button.dataset.url, { method: 'POST', body, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await response.json();
            if (!data.success) throw new Error(data.message);
            // The same item can be on the page twice.
            document.querySelectorAll('[data-amen]').forEach((other) => {
                if (other.dataset.amen !== button.dataset.amen || other.dataset.key !== button.dataset.key) return;
                other.setAttribute('aria-pressed', String(data.mine));
                const count = other.querySelector('[data-amen-count]');
                count.textContent = data.count.toLocaleString();
                count.hidden = data.count === 0;
            });
        } catch (error) {
            flash(button, 'Try again');
        } finally {
            delete button.dataset.busy;
        }
    };

    const dialog = document.getElementById('prayerDialog');
    let currentPrayer = '';
    const openPrayer = (key) => {
        const template = [...document.querySelectorAll('template[data-prayer]')].find((t) => t.dataset.prayer === key);
        if (!dialog || !template) return;
        currentPrayer = key;
        document.getElementById('prayerDialogBody').replaceChildren(template.content.cloneNode(true));
        dialog.showModal();
        dialog.scrollTop = 0;
    };

    document.addEventListener('click', (event) => {
        const target = event.target.closest('[data-amen],[data-share],[data-copy-word],[data-pray],[data-close-prayer],[data-finish-prayer],[data-prayer-filter],[data-open-menu],[data-more]');
        if (!target) return;

        if (target.dataset.amen) sayAmen(target);
        else if (target.dataset.share) {
            // Without a share sheet the link opens WhatsApp.
            if (!navigator.share) return;
            event.preventDefault();
            navigator.share({ text: target.dataset.share }).catch(() => {});
        } else if (target.dataset.copyWord) {
            if (!navigator.clipboard) return flash(target, 'Could not copy');
            navigator.clipboard.writeText(target.dataset.copyWord).then(() => flash(target, 'Copied'), () => flash(target, 'Could not copy'));
        } else if (target.dataset.pray) openPrayer(target.dataset.pray);
        else if (target.hasAttribute('data-close-prayer')) dialog.close();
        else if (target.hasAttribute('data-finish-prayer')) {
            const amen = [...document.querySelectorAll('[data-amen="prayer"]')].find((b) => b.dataset.key === currentPrayer);
            if (amen && amen.getAttribute('aria-pressed') !== 'true') sayAmen(amen);
            dialog.close();
        } else if (target.dataset.prayerFilter !== undefined) {
            document.querySelectorAll('[data-prayer-filter]').forEach((chip) => {
                chip.classList.toggle('active', chip === target);
                chip.setAttribute('aria-pressed', String(chip === target));
            });
            document.querySelectorAll('.mp-card').forEach((card) => { card.hidden = target.dataset.prayerFilter !== '' && card.dataset.category !== target.dataset.prayerFilter; });
        } else if (target.hasAttribute('data-open-menu')) {
            event.stopPropagation();
            document.getElementById('sidebarToggle')?.click();
        } else if (target.hasAttribute('data-more')) {
            target.previousElementSibling.classList.remove('clamped');
            target.remove();
        }
    });

    // Long summaries are folded behind "Read more".
    document.querySelectorAll('[data-clamp]').forEach((text) => {
        text.classList.add('clamped');
        if (text.scrollHeight <= text.clientHeight + 4) return text.classList.remove('clamped');
        const more = document.createElement('button');
        more.type = 'button';
        more.className = 'mf-more';
        more.dataset.more = '';
        more.textContent = 'Read more';
        text.after(more);
    });

    document.querySelector('[data-feed-search]')?.addEventListener('input', (event) => {
        const query = event.target.value.trim().toLowerCase();
        let shown = 0;
        document.querySelectorAll('.mf-post[data-search], .nb-note[data-search]').forEach((post) => {
            post.hidden = !post.dataset.search.includes(query);
            if (!post.hidden) shown++;
        });
        document.querySelector('[data-no-match]').hidden = shown > 0;
    });
})();
