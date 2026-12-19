<script type="module">
    for (const widget of document.querySelectorAll('[data-task-account]')) {
        const input = widget.querySelector('[data-account-search]');
        if (!input) continue;
        const select = widget.querySelector('select');
        const more = widget.querySelector('[data-account-more]');
        const status = widget.querySelector('[data-account-status]');
        let page = 0, pending, timer;

        async function load(next) {
            pending?.abort();
            const request = new AbortController();
            pending = request;
            const url = new URL(widget.dataset.taskAccount);
            url.searchParams.set('q', input.value);
            url.searchParams.set('page', next);
            more.hidden = true;
            try {
                const response = await fetch(url, {
                    headers: {Accept: 'application/json'},
                    cache: 'no-store',
                    signal: request.signal,
                });
                if (!response.ok) throw new Error();
                const result = await response.json();
                if (request.signal.aborted) return;
                const selected = select.selectedOptions[0];
                if (next === 1) {
                    const empty = select.options[0];
                    select.replaceChildren(empty);
                    if (selected && selected !== empty) select.add(selected);
                }
                const present = new Set([...select.options].map(option => option.value));
                for (const {id, name} of result.options) {
                    if (!present.has(String(id))) select.add(new Option(name, id));
                }
                if (selected) select.value = selected.value;
                page = next;
                more.hidden = !result.has_more;
                status.textContent = '';
            } catch {
                if (!request.signal.aborted) status.textContent = widget.dataset.failed;
            }
        }
        input.hidden = false;
        input.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => load(1), 250);
        });
        input.addEventListener('focus', () => { if (!page) load(1); }, {once: true});
        more.addEventListener('click', () => load(page + 1));
    }
</script>
