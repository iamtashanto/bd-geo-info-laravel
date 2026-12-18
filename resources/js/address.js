const optionsByForm = new WeakMap();

function updateField(field, options) {
    if (!field) return;

    field.replaceChildren(field.options[0], ...options.map(
        ({ value, label }) => new Option(label, value),
    ));
    field.value = '';
    field.disabled = options.length === 0;
}

document.addEventListener('change', (event) => {
    if (!(event.target instanceof HTMLSelectElement)) return;
    const field = event.target.dataset.bdGeoField;
    const form = event.target.closest('[data-bd-geo-address]');
    if (!form || !['division', 'district', 'upazila'].includes(field)) return;

    if (!optionsByForm.has(form)) {
        optionsByForm.set(form, JSON.parse(form.querySelector('[data-bd-geo-options]').textContent));
    }

    const options = optionsByForm.get(form);
    const getField = (name) => form.querySelector(`[data-bd-geo-field="${name}"]`);
    const district = getField('district');
    const upazila = getField('upazila');

    if (field === 'division') {
        updateField(district, options.district[event.target.value] ?? []);
    }
    if (field === 'division' || field === 'district') {
        updateField(upazila, options.upazila[district?.value] ?? []);
    }

    updateField(getField('union'), options.union[upazila?.value] ?? []);
    updateField(
        getField('postCode'),
        options.upazilaPostCodes[upazila?.value] ?? options.postCode[district?.value] ?? [],
    );
});

const searches = new WeakMap();

document.addEventListener('input', async (event) => {
    if (!(event.target instanceof HTMLInputElement) || !event.target.hasAttribute('data-bd-geo-query')) return;

    const widget = event.target.closest('[data-bd-geo-search]');
    const output = widget.querySelector('[data-bd-geo-location]');
    const results = widget.querySelector('[data-bd-geo-results]');
    const query = event.target.value.trim();
    searches.get(widget)?.abort();
    output.value = '';
    results.replaceChildren();
    results.hidden = true;
    if (!query) return;

    const request = new AbortController();
    searches.set(widget, request);

    try {
        const url = new URL(widget.dataset.endpoint, location.href);
        if (url.origin !== location.origin) return;
        url.searchParams.set('q', query);
        const response = await fetch(url, {
            headers: { Accept: 'application/json' },
            signal: request.signal,
        });
        if (!response.ok) return;
        const items = await response.json();
        if (request.signal.aborted || !Array.isArray(items)) return;

        for (const item of items.slice(0, 20)) {
            const option = document.createElement('li');
            const button = document.createElement('button');
            const label = widget.dataset.language === 'bn' ? item.bn_name : item.name;
            button.type = 'button';
            button.textContent = label;
            button.addEventListener('click', () => {
                event.target.value = label;
                output.value = item.id;
                results.replaceChildren();
                results.hidden = true;
                event.target.focus();
                widget.dispatchEvent(new CustomEvent('bd-geo:selected', { bubbles: true, detail: item }));
            });
            option.append(button);
            results.append(option);
        }
        results.hidden = results.childElementCount === 0;
    } catch (error) {
        if (error.name !== 'AbortError') {
            widget.dispatchEvent(new CustomEvent('bd-geo:search-error', { bubbles: true }));
        }
    }
});
