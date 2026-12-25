function watchTourMatches(form) {
    const panel = form?.querySelector('[data-tour-matches]');
    if (!panel) return;
    const button = form.querySelector('[type="submit"],button.btn-primary:not([type])');
    const strict = form.id === 'filters';
    let timer, serial = 0, pending, previous, expires=0;
    function update() {
        if(strict && !form.closest('dialog')?.open) return;
        const data = new FormData();
        for (const field of form.elements) {
            if (!/^(category_ids|group_category|destination_ids|duration_days|physical_rating|tour_level|available_months|activity_ids)(\[|$)/.test(field.name)) continue;
            if (!field.value || (field.type === 'checkbox' && !field.checked)) continue;
            data.append(field.name, field.value);
        }
        const signature=JSON.stringify([...data]);
        if(signature===previous && Date.now()<expires)return;
        clearTimeout(timer);
        pending?.abort();
        previous=signature;
        expires=Date.now()+10000;
        const current=++serial;
        if(strict)button.disabled=true;
        if (![...data.keys()].length) {
            panel.textContent = 'Choose criteria to see matching tours.';
            return;
        }
        panel.textContent = 'Checking published tours…';
        timer = setTimeout(async () => {
            try {
                pending=new AbortController();
                const controller=pending, timeout=setTimeout(()=>controller.abort(),15000);
                const response = await fetch(@json(route('admin.manager-lists.matches')), {
                    method:'POST', body:data, signal:pending.signal,
                    headers:{'Accept':'application/json','X-CSRF-TOKEN':@json(csrf_token())}
                }).finally(()=>clearTimeout(timeout));
                const result = await response.json();
                if (current !== serial) return;
                if (!response.ok || !Number.isInteger(result.count)) throw new Error();
                panel.textContent = result.count
                    ? result.count+' matching tours - '+result.examples.join(' / ')
                    : '0 matching tours. '+(result.suggestions?.length?'Try one of these changes:':'Try another destination or fewer filters.');
                for (const suggestion of result.suggestions || []) {
                    const option=document.createElement('button');
                    option.type='button';
                    option.className='btn btn-outline-primary d-block mt-2 text-start';
                    option.textContent=suggestion.label+' ('+suggestion.count+(suggestion.count===1?' tour)':' tours)');
                    option.onclick=()=>{
                        const changed=[];
                        for (const field of form.elements) {
                            const key=field.name.replace(/\[\]$/, '');
                            if(!Object.hasOwn(suggestion.changes,key))continue;
                            if(field.type==='checkbox')field.checked=Array.isArray(suggestion.changes[key]) && suggestion.changes[key].map(String).includes(field.value);
                            else field.value=suggestion.changes[key]??'';
                            changed.push(field);
                        }
                        for(const field of changed)field.dispatchEvent(new Event('change',{bubbles:true}));
                        update();
                    };
                    panel.append(option);
                }
                if (strict) button.disabled = !result.count;
            } catch {
                if(current===serial) expires=0;
                if (current === serial) {
                    panel.textContent = 'Cannot check tours. ';
                    const retry=document.createElement('button');retry.type='button';retry.className='btn btn-sm btn-outline-primary';retry.textContent='Retry';retry.onclick=update;panel.append(retry);
                }
            }
        }, 650);
    }
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    if (!strict) update();
    return update;
}
