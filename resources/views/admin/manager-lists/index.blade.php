@extends('admin.layouts.app')
@section('title', $listType === 'tours' ? 'Manager Tour Lists' : 'Manager Page Lists')

@section('content')
<div class="pagetitle d-flex flex-wrap gap-2 justify-content-between align-items-center">
    <div><h1>{{ $listType === 'tours' ? 'Manager Tour Lists' : 'Manager Page Lists' }}</h1><div class="text-muted">{{ $listType === 'tours' ? 'Build public tour listings from selected categories.' : 'Build public listings using selected pages only.' }}</div></div>
    @if($listType === 'tours')
    <button type="button" id="open-bulk-picker" class="btn btn-primary ms-auto" aria-haspopup="dialog" aria-controls="bulk-picker">
        <img src="{{ \App\Models\Setting::logoUrlOrDefault() }}" width="24" height="24" style="object-fit:contain;background:white;border-radius:50%" alt=""> Bulk Create with AI
    </button>
    <dialog id="bulk-picker" aria-labelledby="bulk-picker-title">
        <button type="button" class="btn-close float-end" aria-label="Close" id="close-bulk-picker"></button>
        <h2 class="h4" id="bulk-picker-title">Bulk Create with AI</h2>
        <p>Choose a published master to reuse its tour filters and tailor each new listing to a Starting Point.</p>
        <a id="open-tour-studio" class="btn btn-primary mb-3" aria-haspopup="dialog" href="{{ route('admin.tour-ai.index') }}">Prepare a new master</a>
        <label for="bulk-search" class="form-label fw-bold d-block">Choose a master listing</label>
        <input type="search" id="bulk-search" class="form-control mb-2" placeholder="Search published tour lists" maxlength="255">
        <div id="bulk-options" class="list-group"></div>
        <div id="bulk-status" role="status" class="my-2"></div>
        <button id="more-masters" type="button" class="btn btn-outline-primary" hidden>Load more</button>
    </dialog>
    <style>
      #bulk-picker{width:min(94vw,640px);max-height:90dvh;border:0;border-radius:18px;padding:24px;margin:auto}
      #bulk-picker::backdrop{background:#080d1899}
      #bulk-picker,#tour-studio-popup[open],#bulk-picker :is(.btn,input,.list-group,.list-group-item){border-radius:0}
      #bulk-options{overflow:auto;max-height:42dvh}
      #bulk-options a{overflow-wrap:anywhere}
      #bulk-options [hidden]{display:none}
      body:has(#bulk-picker[open]){overflow:hidden}
      .tour-list-new{background:#16a34a!important;color:#fff!important;border:1px solid #0f7a35;letter-spacing:.03em}
    </style>
    <script>
    (() => {
        const picker=document.getElementById('bulk-picker');
        const search=document.getElementById('bulk-search'), options=document.getElementById('bulk-options');
        const more=document.getElementById('more-masters'), status=document.getElementById('bulk-status');
        let page=0, timer, request;
        async function load(pageNumber){
            request?.abort();
            const controller=request=new AbortController();
            const timeout=setTimeout(()=>{if(request===controller){controller.abort();status.textContent='Loading timed out. Please retry.';more.textContent='Retry';more.hidden=false;page=pageNumber-1}},15000);
            if(pageNumber===1)options.replaceChildren();
            status.textContent='Loading published listings...';
            more.hidden=true;
            try{
                const url=new URL(@json(route('admin.manager-lists.tours')),location.href);
                url.search=new URLSearchParams({masters:1,q:search.value.trim(),page:pageNumber});
                const response=await fetch(url,{signal:controller.signal,cache:'no-store',headers:{Accept:'application/json'}});
                if(!response.ok)throw Error();
                const data=await response.json();
                if(controller.signal.aborted)return;
                for(const item of data.items){
                    const a=document.createElement('a');
                    a.className='list-group-item list-group-item-action';
                    a.href=item.url;a.textContent=item.title;options.append(a);
                }
                page=pageNumber;
                status.textContent=options.childElementCount?'':'No matching published listings. Try another title or prepare a new master.';
                more.textContent='Load more';more.hidden=!data.more;
            }catch(error){
                if(controller.signal.aborted)return;
                status.textContent='Could not load listings. Check your session and try again.';
                page=pageNumber-1;more.textContent='Retry';more.hidden=false;
            }finally{clearTimeout(timeout)}
        }
        document.getElementById('open-bulk-picker').onclick=()=>{picker.showModal();load(1)};
        document.getElementById('close-bulk-picker').onclick=()=>picker.close();
        picker.onclose=()=>{clearTimeout(timer);request?.abort()};
        search.oninput=()=>{
            request?.abort();clearTimeout(timer);more.hidden=true;
            timer=setTimeout(()=>load(1),350);
        };
        more.onclick=()=>load(page+1);
    })();
    </script>
    <dialog id="tour-studio-popup" aria-label="Tour List Assistant">
        <button type="button" aria-label="Close assistant" title="Close">&times;</button>
        <div id="studio-loading" role="status">
            <span>Opening the master listing editor...</span>
            <button type="button" class="btn btn-light" hidden>Retry</button>
            <a href="{{ route('admin.tour-ai.index') }}" target="_blank" rel="noopener" class="text-white">Open in new tab</a>
        </div>
        <iframe title="Tour List Assistant"></iframe>
    </dialog>
    <style>
      #tour-studio-popup{padding:0;margin:auto;border:1px solid #ffffff35;border-radius:22px;background:#050505;width:min(96vw,1550px);height:92dvh;max-width:100vw;max-height:100dvh;overflow:hidden}
      #tour-studio-popup::backdrop{background:#080d18b8;backdrop-filter:blur(5px)}
      #tour-studio-popup iframe{width:100%;height:100%;border:0;display:block}
      #studio-loading[hidden]{display:none!important;pointer-events:none}
      #studio-loading:not([hidden]){position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:18px;padding:24px;background:#16191e;color:white;text-align:center}
      #tour-studio-popup>button{z-index:2;position:absolute;right:12px;top:12px;background:#333;border:1px solid #666;color:white;border-radius:50%;width:36px;height:36px;font:26px/1 Arial}
      body:has(#tour-studio-popup[open]){overflow:hidden}
      @media(max-width:700px){#tour-studio-popup{width:100vw;height:100dvh;border:0;border-radius:0}}
    </style>
    <script>
    (() => {
        const popup=document.getElementById('tour-studio-popup'), frame=popup.querySelector('iframe');
        const launch=document.getElementById('open-tour-studio'), notice=document.getElementById('studio-loading');
        const message=notice.querySelector('span'), retry=notice.querySelector('button');
        let ready=false, timeout, currentUrl=launch.href;
        const fallback=notice.querySelector('a');
        function loadStudio(url=launch.href){
            currentUrl=url;fallback.href=url;ready=false;notice.hidden=false;retry.hidden=true;
            message.textContent='Opening the master listing editor...';
            clearTimeout(timeout);
            timeout=setTimeout(()=>{
                message.textContent='The editor is taking longer than expected.';
                retry.hidden=false;
            },12000);
            frame.src=url;
        }
        function focusEditor(){
            if(!popup.open || !ready)return;
            frame.focus();
            frame.contentWindow.dispatchEvent(new frame.contentWindow.Event('studio-focus'));
        }
        function checkEditor(){
            if(!frame.hasAttribute('src'))return;
            clearTimeout(timeout);
            try {ready=!!frame.contentDocument?.querySelector('#studio[data-ready="yes"],#bulkStudio[data-ready="yes"]')}catch{ready=false}
            notice.hidden=ready;
            if(ready)requestAnimationFrame(focusEditor);
            if(!ready){
                message.textContent='The editor could not start. Open it directly to check your session or retry.';
                retry.hidden=false;
            }
        }
        frame.addEventListener('load',checkEditor);
        frame.addEventListener('studio-ready',checkEditor);
        retry.onclick=()=>loadStudio(currentUrl);
        launch.onclick=function(event){
            if(event.ctrlKey || event.metaKey || event.shiftKey || !popup.showModal) return;
            event.preventDefault();
            document.getElementById('bulk-picker').close();
            popup.showModal();
            if(!ready || currentUrl!==launch.href)loadStudio();
            else requestAnimationFrame(focusEditor);
        };
        document.getElementById('bulk-options').addEventListener('click',event=>{
            const link=event.target.closest('a');
            if(!link || event.ctrlKey || event.metaKey || event.shiftKey)return;
            event.preventDefault();document.getElementById('bulk-picker').close();popup.showModal();loadStudio(link.href);
        });
        popup.querySelector('button').onclick=()=>popup.close();
        popup.onclose=()=>{if(popup.dataset.saved && !popup.dataset.pending) location.reload()};
        window.addEventListener('message',event=>{
            if(event.source!==frame.contentWindow || event.origin!==location.origin || event.data?.type!=='tour-bulk-complete')return;
            delete popup.dataset.saved;
            delete popup.dataset.pending;
            if(popup.open)popup.close();
            location.assign(@json(route('admin.manager-lists.tours')));
        });
    })();
    </script>
    @endif
    <a class="btn btn-primary" href="{{ route('admin.manager-lists.create', ['type' => $listType]) }}" data-manager-list-modal-url="{{ route('admin.manager-lists.create', ['type' => $listType]) }}" data-modal-title="Add {{ $listType === 'tours' ? 'Tour' : 'Page' }} List"><i class="bi bi-plus-lg"></i> Add {{ $listType === 'tours' ? 'Tour' : 'Page' }} List</a>
</div>
<section class="section"><div class="card"><div class="card-body">
    @if(session('success'))<div class="alert alert-success mt-3">{{ session('success') }}</div>@endif
    <div class="table-responsive mt-3"><table class="table table-hover align-middle">
        <thead><tr><th>Listing</th><th>Status</th><th>Public URL</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        @forelse($lists as $list)
            <tr>
                <td><strong>{{ $list->title }}</strong><div class="small text-muted">{{ $list->slug }}</div></td>
                <td><span class="badge {{ $list->status === 'published' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($list->status) }}</span>@if(!empty($list->is_new)) <span class="badge ms-1 tour-list-new" title="Newly created">NEW</span>@endif</td>
                <td>@if($list->status === 'published')<a href="{{ route('manager-lists.show', $list->slug) }}" target="_blank">/collections/{{ $list->slug }} <i class="bi bi-box-arrow-up-right"></i></a>@else<span class="text-muted">Not public</span>@endif</td>
                <td class="text-end{{ $listType === 'tours' ? ' text-nowrap' : '' }}">
                    @if($listType === 'tours')
                        <a class="btn btn-sm btn-info" title="View" aria-label="View" href="{{ $list->status === 'published' ? route('manager-lists.show', $list->slug) : route('admin.manager-lists.preview', $list) }}" target="_blank" rel="noopener"><i class="bi bi-eye" aria-hidden="true"></i></a>
                    @else
                        <a class="btn btn-sm btn-outline-info" href="{{ route('admin.manager-lists.preview', $list) }}" target="_blank" rel="noopener" title="Preview listing"><i class="bi bi-eye"></i> Preview</a>
                        @if($list->status === 'published')
                            <a class="btn btn-sm btn-info" href="{{ route('manager-lists.show', $list->slug) }}" target="_blank" rel="noopener" title="View live listing"><i class="bi bi-box-arrow-up-right"></i> View Live</a>
                        @endif
                    @endif
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.manager-lists.edit', $list) }}" data-manager-list-modal-url="{{ route('admin.manager-lists.edit', $list) }}" data-modal-title="Edit {{ $listType === 'tours' ? 'Tour' : 'Page' }} List" title="Edit" aria-label="Edit">@if($listType === 'tours')<i class="fas fa-edit" aria-hidden="true"></i>@else Edit @endif</a>
                    <form class="d-inline" method="POST" action="{{ route('admin.manager-lists.destroy', $list) }}" onsubmit="return confirm('Delete this listing?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit" title="Delete" aria-label="Delete">@if($listType === 'tours')<i class="fas fa-trash" aria-hidden="true"></i>@else Delete @endif</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-center text-muted py-5">No {{ $listType === 'tours' ? 'tour' : 'page' }} lists yet. Add your first list to get started.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $lists->links() }}
</div></div></section>
<div class="modal fade" id="manager-list-modal" tabindex="-1" aria-labelledby="manager-list-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="manager-list-modal-title">Manage Listing</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body"><div class="text-center py-5"><span class="spinner-border text-primary" aria-hidden="true"></span><span class="visually-hidden">Loading form</span></div></div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    @include('admin.manager-lists.match-check')
    const modalElement = document.getElementById('manager-list-modal');
    // Leave the original Add/Edit links functional when modal assets fail to load.
    if (!modalElement || !window.bootstrap?.Modal) return;
    const modal = window.bootstrap.Modal.getOrCreateInstance(modalElement);
    const modalBody = modalElement.querySelector('.modal-body');
    const modalTitle = document.getElementById('manager-list-modal-title');
    let formRequest;

    document.addEventListener('click', async function (event) {
        const trigger = event.target.closest('[data-manager-list-modal-url]');
        if (!trigger || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        formRequest?.abort();
        const controller = new AbortController();
        formRequest = controller;
        const timeout = setTimeout(() => controller.abort(), 15000);
        modalTitle.textContent = trigger.dataset.modalTitle || 'Manage Listing';
        modalBody.innerHTML = '<div class="text-center py-5"><span class="spinner-border text-primary" role="status"></span><div class="mt-2">Loading form…</div></div>';
        modal.show();
        try {
            const response = await fetch(trigger.dataset.managerListModalUrl, {signal: controller.signal, cache: 'no-store', headers: {'X-Requested-With': 'XMLHttpRequest'}});
            if (!response.ok) throw new Error('Could not load the form. Please try again.');
            const documentFragment = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (formRequest !== controller) return;
            const form = documentFragment.querySelector('#manager-list-form');
            if (!form) throw new Error('The listing form was not found.');
            modalBody.replaceChildren(form);
            watchTourMatches(form);
            const faqTemplate = documentFragment.querySelector('#faq-template');
            if (faqTemplate) modalBody.append(faqTemplate);
            if (window.tinymce) {
                tinymce.init(Object.assign({
                    selector: '#manager-list-modal .tinymce-editor',
                    setup: function (editor) { editor.on('change', function () { editor.save(); }); }
                }, @include('admin.partials.tinymce-notepad')));
            }
        } catch (error) {
            if (formRequest !== controller) return;
            const alert = document.createElement('div');
            alert.className = 'alert alert-danger mb-0';
            alert.textContent = error.name === 'AbortError' ? 'The form took too long to load. ' : error.message + ' ';
            const direct = document.createElement('a');
            direct.href = trigger.href;
            direct.textContent = 'Open form directly';
            alert.append(direct);
            modalBody.replaceChildren(alert);
        } finally {
            clearTimeout(timeout);
        }
    });

    modalElement.addEventListener('click', function (event) {
        if (event.target.closest('.remove-faq')) event.target.closest('.faq-row')?.remove();
        if (event.target.closest('#add-faq')) {
            const list = modalBody.querySelector('#faq-list');
            const template = modalBody.querySelector('#faq-template');
            const index = list.querySelectorAll('.faq-row').length;
            const row = template.content.firstElementChild.cloneNode(true);
            row.querySelectorAll('[data-name]').forEach(input => input.name = 'faqs[' + index + '][' + input.dataset.name + ']');
            list.append(row);
        }
        if (event.target.closest('a.btn-outline-secondary')) { event.preventDefault(); modal.hide(); }
    });

    modalBody.addEventListener('submit', async function (event) {
        const form = event.target.closest('#manager-list-form');
        if (!form) return;
        event.preventDefault();
        if (window.tinymce) tinymce.triggerSave();
        let submitButton = form.querySelector('[type="submit"]');
        submitButton.disabled = true;
        const buttonText = submitButton.textContent;
        submitButton.textContent = 'Saving…';
        modalBody.querySelector('.manager-list-validation-errors')?.remove();
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}
            });
            const result = await response.json();
            if (response.status === 422) {
                const messages = Object.values(result.errors || {}).flat();
                const alert = document.createElement('div');
                alert.className = 'alert alert-danger manager-list-validation-errors';
                alert.innerHTML = '<strong>Please fix these items:</strong><ul class="mb-0 mt-2">' + messages.map(message => '<li>' + String(message).replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char])) + '</li>').join('') + '</ul>';
                form.prepend(alert);
                alert.scrollIntoView({block: 'nearest'});
                return;
            }
            if (!response.ok) throw new Error(result.message || 'Could not save this listing.');
            window.location.href = result.redirect;
        } catch (error) {
            const alert = document.createElement('div');
            alert.className = 'alert alert-danger manager-list-validation-errors';
            alert.textContent = error.message;
            form.prepend(alert);
        } finally {
            submitButton.disabled = false;
            submitButton.textContent = buttonText;
        }
    });

    modalElement.addEventListener('hidden.bs.modal', function () {
        formRequest?.abort();
        formRequest = null;
        if (window.tinymce) tinymce.remove('#manager-list-modal .tinymce-editor');
        modalBody.innerHTML = '';
    });
});
</script>
@endsection
