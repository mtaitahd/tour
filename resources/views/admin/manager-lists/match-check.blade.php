function watchTourMatches(form) {
    const panel = form?.querySelector('[data-tour-matches]');
    if (!panel) return;
    const button = form.querySelector('[type="submit"],button.btn-primary:not([type])');
    const strict = form.id === 'filters';
    let timer, serial = 0;
    function update() {
        clearTimeout(timer);
        const current = ++serial;
        if (strict) button.disabled = true;
        const data = new FormData();
        for (const field of form.elements) {
            if (!/^(category_ids|group_category|destination_ids|duration_days|physical_rating|tour_level|available_months|activity_ids)(\[|$)/.test(field.name)) continue;
            if (!field.value || (field.type === 'checkbox' && !field.checked)) continue;
            data.append(field.name, field.value);
        }
        if (![...data.keys()].length) {
            panel.textContent = 'Choose criteria to see matching tours.';
            return;
        }
        panel.textContent = 'Checking published tours…';
        timer = setTimeout(async () => {
            try {
                const response = await fetch(@json(route('admin.manager-lists.matches')), {
                    method:'POST', body:data,
                    headers:{'Accept':'application/json','X-CSRF-TOKEN':@json(csrf_token())}
                });
                const result = await response.json();
                if (current !== serial) return;
                if (!response.ok || !Number.isInteger(result.count)) throw new Error();
                panel.textContent = result.count
                    ? result.count+' matching tours · '+result.examples.join(' / ')
                    : '0 matching tours. Start with a destination, then add duration, categories, months and activities one at a time.';
                if (strict) button.disabled = !result.count;
            } catch {
                if (current === serial) panel.textContent = 'Cannot check tours. Check your selections or refresh the page.';
            }
        }, 350);
    }
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    if (!strict) update();
    return update;
}
