<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Bulk AI - Master Listing</title>
<link rel="stylesheet" href="{{ asset('asset/vendor/bootstrap/css/bootstrap.min.css') }}">
<link rel="stylesheet" href="{{ asset('asset/vendor/bootstrap-icons/bootstrap-icons.css') }}">
<script defer src="{{ asset('assets/libs/sweetalert2/dist/sweetalert2.all.min.js') }}" onerror="this.onerror=null;this.src='{{ asset('public/assets/libs/sweetalert2/dist/sweetalert2.all.min.js') }}'"></script>
<style>
*{box-sizing:border-box}
body{margin:0;font:16px/1.55 system-ui,sans-serif}
#studio{--bg:#030303;--surface:#1c1c1c;--line:#2e2e2e;--ink:#f6f6f6;--muted:#aaa;--blue:#326aca;color-scheme:dark;background:var(--bg);color:var(--ink);height:100vh;height:100dvh;display:grid;grid-template-columns:80px minmax(0,1fr)}
#studio.light{--bg:#fff;--surface:#f3f4f6;--line:#dedfe3;--ink:#191a1d;--muted:#63656b;color-scheme:light}
#studio button{cursor:pointer}
#studio aside{border-right:1px solid var(--line);display:flex;flex-direction:column;align-items:center;padding:12px 0;gap:16px}
#studio .brand{width:56px;height:56px;object-fit:contain;background:white;border-radius:50%;padding:3px;margin-bottom:18px}
#studio .tool{width:44px;height:44px;border-radius:50%;display:grid;place-items:center;background:transparent;color:var(--ink);border:0;font-size:21px;text-decoration:none}
#studio .tool:hover,#studio #restart{background:var(--surface)}
#studio #theme{margin-top:auto}
#studio main{min-height:0;display:flex;flex-direction:column;padding:0 clamp(14px,5vw,80px) 14px}
#studio header{display:flex;gap:12px;align-items:center;min-height:60px;padding-right:46px;color:var(--muted);font-size:14px}
#studio #position{margin-left:auto}
#studio #history{overflow:auto;min-height:0;flex:1;scrollbar-width:thin}
#studio .thread,#studio #saved,#studio #composer,#studio #problem{width:min(100%,900px);margin:auto}
#studio .thread p{white-space:pre-wrap;overflow-wrap:anywhere;margin:20px 0;line-height:1.7}
#studio .thread .reply{margin-left:auto;width:fit-content;max-width:88%;background:var(--surface);padding:10px 18px;border-radius:22px}
#studio #saved a{color:#6099f6}
#studio.welcome main{justify-content:center;position:relative}
#studio.welcome header{position:absolute;top:0}
#studio.welcome #history{flex:0 1 auto}
#studio.welcome .thread p:first-child{font-size:clamp(24px,2.6vw,36px);text-align:center;line-height:1.25;letter-spacing:-.03em;margin:12px 0 30px;font-weight:450}
#studio #problem{color:#e65b54;text-align:center;margin:5px auto}
#studio #composer{margin:0 auto}
#studio .bar{display:flex;align-items:center;gap:10px;background:var(--surface);border:1px solid var(--line);padding:9px 10px 9px 20px;border-radius:36px}
#studio .bar:focus-within{border-color:#8888}
#studio .bar:has(textarea[hidden]),#studio #actions:empty{display:none}
#studio #answer{display:block;flex:1 1 auto;width:100%;min-width:0;min-height:48px;max-height:144px;resize:none;outline:0;border:0;background:transparent;color:var(--ink);caret-color:var(--ink);font:inherit;line-height:24px;padding:12px 0;cursor:text}
#studio #composer .bar{cursor:text;padding-block:4px}
#studio #composer .bar:focus-within{border-color:#558cf2}
#studio .model{max-width:28%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
#studio textarea::placeholder{color:var(--muted)}
#studio .model{font-size:14px;color:var(--muted)}
#studio #send[hidden]{display:none}
#studio #send{background:var(--blue);color:white;font-size:23px;flex:none}
#studio #actions{display:flex;justify-content:center;flex-wrap:wrap;gap:8px;margin-top:12px}
#studio .btn{border-radius:24px;padding:8px 16px}
#studio .btn-outline-primary,#studio .btn-outline-secondary{color:var(--ink);border-color:var(--line);background:var(--surface)}
#studio .btn:hover{border-color:var(--blue)}
#studio footer{font-size:12px;color:var(--muted);text-align:center;margin-top:14px}
#studio dialog{width:min(960px,96vw);max-height:90vh;margin:auto;overflow:auto;border:1px solid var(--line);border-radius:18px;padding:22px;background:var(--bg);color:var(--ink)}
#studio dialog::backdrop{background:#111a;backdrop-filter:blur(6px)}
#studio dialog :is(.form-control,.form-select,.destination-checkbox-panel),#studio #seo{background-color:var(--surface);color:var(--ink);border-color:var(--line)}
#studio dialog .text-muted,#studio dialog .card-title{color:var(--muted)!important}
#studio dialog .form-select{background-image:none;appearance:auto;padding-right:10px}
#studio [data-list-add-category]{display:none}
#studio iframe{width:100%;height:58vh;border:1px solid var(--line);border-radius:12px;background:white}
#studio .destination-checkbox-dropdown.open .destination-checkbox-panel{position:static}
@media(max-width:700px){
 #studio{grid-template-columns:100%;grid-template-rows:auto minmax(0,1fr)}
 #studio aside{flex-direction:row;padding:8px 56px 8px 12px;border:0;border-bottom:1px solid var(--line);gap:8px}
 #studio .brand{width:42px;height:42px;margin:0 auto 0 0}
 #studio #theme{margin:0}
 #studio header{min-height:40px;padding:0}
 #studio .model,#studio.welcome header{display:none}
 #studio dialog{padding:15px}
 #studio .bar{padding:6px 6px 6px 14px}
}
#studio{grid-template-columns:256px minmax(0,1fr)}
#studio aside{background:var(--surface);padding:14px;gap:10px;align-items:stretch;min-height:0}
#studio aside .brand{margin:0 auto 10px}
#studio aside .tool{display:flex;width:100%;gap:12px;justify-content:flex-start;padding:0 12px;font-size:14px;flex-shrink:0;border-radius:12px}
#studio aside .tool i{font-size:19px}
#studio aside .tool:hover,#studio aside #restart,.conversation.active{background:var(--bg)}
#studio #chats{overflow:auto;flex:1;min-height:0;scrollbar-width:thin}
#studio .history-label{color:var(--muted);font-size:12px;padding:8px 10px 0}
#studio .conversation{display:flex;align-items:center;border-radius:12px;margin-bottom:4px}
#studio .conversation:hover{background:#8882}
#studio .conversation button{background:none;color:inherit;border:0;padding:9px 10px;text-align:left;font-size:14px}
#studio .conversation button:first-child{flex:1;min-width:0;white-space:nowrap;text-overflow:ellipsis;overflow:hidden}
#studio .conversation small{display:block;font-size:11px;color:var(--muted)}
#studio .conversation button:last-child:hover{color:#ef6464}
#studio #toggleChats,#studio #hideChats{display:none}
#studio #storageWarning{font-size:12px;color:#e65b54}
@media(max-width:850px){
 #studio{grid-template-columns:100%;grid-template-rows:100%}
 #studio aside{position:fixed;inset:0 auto 0 0;width:min(300px,85vw);display:none;flex-direction:column;z-index:4;box-shadow:0 0 0 100vw #0008;border-right:1px solid var(--line)}
 #studio.showChats aside{display:flex}
 #studio #toggleChats,#studio #hideChats{display:grid;position:absolute;left:10px;top:8px;width:44px;z-index:2}
 #studio header{padding-left:48px;min-height:60px}
 #studio.welcome header{display:none}
}
@media(max-height:500px){#studio aside .brand{display:none}#studio aside{gap:2px}}
#studio #thinking{width:min(100%,900px);margin:12px auto 20px;color:var(--muted);font-size:15px}
#studio #thinking .spinner-border{color:#558cf2;vertical-align:middle;margin-right:9px}
#studio #questionCard{position:relative;width:min(100%,800px);flex:none;margin:10px auto 0;padding:18px 22px;border:1px solid var(--line);border-radius:22px;background:var(--bg);box-shadow:0 8px 32px #0002;max-height:52dvh;overflow:auto}
#studio.welcome #questionCard{max-height:72dvh}
#studio.welcome #history{display:none}
#studio #stepNo{color:var(--muted);font-weight:600;font-size:13px}
#studio #questionTitle{font-size:clamp(16px,1.5vw,21px);line-height:1.35;margin:6px 30px 14px 0;font-weight:500}
#studio #quick{display:flex;gap:8px;flex-wrap:wrap}
#studio #quick button,#studio #resumeQuestion{color:var(--ink);border:1px solid var(--line);background:var(--surface);border-radius:22px;min-width:46px;padding:6px 16px;margin-bottom:12px}
#studio #quick button:hover{border-color:var(--blue)}
#studio #resumeQuestion{margin:12px auto}
#studio #hideQuestion{position:absolute;right:8px;top:6px}
#studio #questionCard [hidden],#studio #resumeQuestion[hidden]{display:none}
#studio #questionCard .bar{min-height:60px}
#studio #questionCard #problem:empty{display:none}
#studio #questionCard #problem{font-size:14px}
#studio #criteria-title small{display:block;color:var(--muted);font-size:13px;margin-bottom:8px}
@media(max-width:700px){#studio #questionCard{padding:14px}#studio footer{font-size:10px}}
@media(max-height:500px){#studio #questionCard{max-height:63dvh}#studio footer{display:none}}
#studio :is(dialog,#questionCard),#studio #questionCard .bar{border-radius:0}
#studio #bulkPanel{padding-right:4px;scrollbar-width:thin}
#studio #bulkPanel [hidden]{display:none!important}
#studio #bulkPanel .bulk-points{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr));gap:6px;max-height:190px;overflow:auto;border:1px solid var(--line);padding:10px}
#studio #bulkPanel .bulk-points label{display:flex;align-items:center;gap:6px;margin:0;padding:6px 8px;border:1px solid var(--line);cursor:pointer;overflow-wrap:anywhere;font-size:14px}
#studio #bulkPanel .bulk-points label:has(:checked){background:var(--surface);border-color:var(--blue)}
#studio #bulkPanel .bulk-points label[hidden]{display:none}
#studio #bulkPanel .question-number{color:var(--muted);font-weight:600;font-size:13px}
#studio #bulkPanel :is(input,button,.bulk-points){border-radius:0}
#studio #bulkPanel .btn-sm{padding:4px 10px;font-size:13px}
#studio #bulkPanel .progress{height:10px;background:var(--surface);border-radius:0}
#studio #bulkPanel .progress-bar{background:#16a34a}
@media(max-height:500px){#studio #bulkPoints{max-height:120px}}
</style>
</head>
<body>
<div id="studio" class="welcome" data-user="{{ auth()->id() }}">
  <button class="tool" id="toggleChats" aria-label="Open chat history" aria-expanded="false"><i class="bi bi-layout-sidebar"></i></button>
  <aside aria-label="Chat history">
    <button class="tool" id="hideChats" aria-label="Close chat history"><i class="bi bi-x-lg"></i></button>
    <img class="brand" src="{{ \App\Models\Setting::logoUrlOrDefault() }}" alt="{{ \App\Models\Setting::get('site_name','Tour Lists') }}">
    <button class="tool" id="restart" title="New conversation" aria-label="New conversation"><i class="bi bi-pencil-square"></i> New chat</button>
    <a class="tool" id="back" href="{{ route('admin.manager-lists.tours') }}" title="Manager Tour Lists" aria-label="Manager Tour Lists"><i class="bi bi-list-ul"></i> Tour lists</a>
    <div class="history-label">Chats on this browser</div>
    <div id="chats"></div>
    <button class="tool" id="audioToggle" type="button"><i></i><span>Sound on</span></button>
    <audio id="cue" preload="none" src="{{ asset('asset/tour-question.wav') }}"></audio>
    <button class="tool" id="theme" aria-label="Switch theme"><i></i> Switch theme</button>
  </aside>
  <main>
    <header>Bulk AI - Master Listing <span id="position"></span></header>
    <div id="history">
      <div id="saved"></div>
      <div class="thread" role="log" aria-live="polite"></div>
      <div id="thinking" role="status" aria-live="polite" hidden>
        <span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span id="thinkingText"></span>
      </div>
      <div id="review" hidden class="my-3">
        <div id="seo" class="p-3 rounded mb-2" style="white-space:pre-wrap;overflow-wrap:anywhere"></div>
        <details class="mb-2"><summary>Review all generated text and FAQs</summary><div id="copyReview" class="p-2" style="white-space:pre-wrap;overflow-wrap:anywhere"></div></details>
        <iframe sandbox="" title="Public layout preview"></iframe>
      </div>
    </div>
    <div id="storageWarning" role="status"></div>
    <button type="button" id="resumeQuestion" hidden>Resume question</button>
    <section id="questionCard" role="dialog" aria-labelledby="questionTitle">
      <button type="button" class="tool" id="hideQuestion" aria-label="Minimize question"><i class="bi bi-chevron-down"></i></button>
      <div id="stepNo"></div>
      <h2 id="questionTitle" aria-live="polite"></h2>
      <div id="quick"></div>
      <div id="bulkPanel" hidden>
        <div class="question-number" id="bulkStep">Bulk creation</div>
        <div id="bulkMaster" class="small text-muted mt-1"></div>
        <div id="bulkMatches" class="small my-2" role="status" aria-live="polite"></div>
        <div id="bulkSuggestions" class="mb-3"></div>
        <label for="bulkQuantity" class="form-label fw-semibold d-block mb-1">Number of Listings to Create</label>
        <input id="bulkQuantity" name="quantity" type="number" min="1" max="50" step="1" required inputmode="numeric" class="form-control" style="max-width:220px" placeholder="Enter a number">
        <div class="small text-muted mt-1">Enter the exact quantity. It is never changed automatically.</div>
        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mt-3 mb-2">
          <label class="form-label fw-semibold mb-0">Starting Points <span id="bulkSelectedCount" class="badge bg-secondary">0 selected</span></label>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-secondary btn-sm" id="bulkSelectAll">Select All</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="bulkDeselectAll">Deselect All</button>
          </div>
        </div>
        <input id="bulkPointSearch" type="search" class="form-control mb-2" placeholder="Search Starting Points" aria-label="Search Starting Points">
        <div id="bulkPoints" class="bulk-points" role="group" aria-label="Starting Points"></div>
        <div id="bulkChosen" class="small text-muted my-2" style="overflow-wrap:anywhere"></div>
        <div id="bulkConfirm" class="small fw-semibold my-2" role="status" aria-live="polite"></div>
        <div id="bulkError" class="text-danger small my-2" role="alert"></div>
        <div class="d-flex flex-wrap gap-2 mb-2"><button type="button" class="btn btn-outline-secondary btn-sm" id="bulkPause" hidden>Pause</button><button type="button" class="btn btn-outline-primary btn-sm" id="bulkResume" hidden>Resume</button><button type="button" class="btn btn-outline-primary btn-sm" id="bulkRetry" hidden>Retry failed</button><button type="button" class="btn btn-outline-primary btn-sm" id="bulkRefresh" hidden>Check progress</button></div>
        <div id="bulkProgress" hidden class="my-3" role="status" aria-live="polite">
          <span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span><span id="bulkProgressTitle">Creating and publishing listings...</span>
          <div id="bulkProgressLine" class="fw-semibold my-1"></div>
          <div class="progress"><div id="bulkProgressBar" class="progress-bar" style="width:0%"></div></div>
          <div id="bulkProgressCounts" class="small text-muted mt-2"></div>
          <div id="bulkCreatedList" class="small mt-2"></div>
        </div>
        <div id="bulkActions" class="d-flex flex-wrap gap-2 mt-3">
          <button type="button" id="bulkLaunch" class="btn btn-success" disabled>Create &amp; Publish 1 Listing</button>
        </div>
      </div>
    <div id="problem" role="alert"></div>
    <form id="composer">
      <div class="bar">
        <textarea id="answer" aria-label="Your answer" maxlength="2000" rows="1" autocomplete="off"></textarea>
        <span class="model">{{ \App\Models\Setting::get('tour_ai_model') ?: 'gpt-4.1-mini' }}</span>
        <button type="submit" id="send" class="tool" hidden disabled><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20V4M5 11l7-7 7 7"/></svg></button>
      </div>
      <div id="actions"></div>
    </form>
    </section>
    <footer>Prompts and listing details go to OpenAI. Only approved lists are saved.</footer>
  </main>
  <dialog aria-labelledby="criteria-title">
    <form id="filters">
      <h2 class="h5" id="criteria-title"><small>Question 2 of 7</small>Choose matching packages</h2>
      <div id="criteriaFields" role="status"></div>
      <div class="text-danger mb-2" role="alert" id="filterError"></div>
      <button class="btn btn-primary">Use these criteria</button>
      <button class="btn btn-outline-secondary" type="button" id="closeFilters">Cancel</button>
    </form>
  </dialog>
</div>
<script>
(() => {
 const el = s => document.querySelector('#studio '+s);
 const chat=el('.thread'), box=el('#answer'), actions=el('#actions'), modal=el('dialog'), filters=el('#filters');
 @include('admin.manager-lists.match-check')
 let refreshMatches, loadingCriteria, savedCriteria=[];
 function applyCriteria(){
    if(!refreshMatches)return;
    filters.reset();
    const values=new URLSearchParams(savedCriteria);
    for(const field of filters.elements){
       if(!field.name)continue;
       if(field.type==='checkbox')field.checked=values.getAll(field.name).includes(field.value);
       else field.value=values.get(field.name)||'';
    }
    filters.querySelector('.destination-checkbox-dropdown')?.classList.remove('open');
    filters.dispatchEvent(new Event('change'));
 }
 async function ensureCriteria(){
    if(refreshMatches)return;
    if(!loadingCriteria){
       loadingCriteria=(async()=>{
          const controller=new AbortController(), timeout=setTimeout(()=>controller.abort(),15000);
          const res=await fetch(@json(route('admin.tour-ai.index',['criteria'=>1])),{signal:controller.signal,cache:'no-store',headers:{'X-Requested-With':'XMLHttpRequest'}}).finally(()=>clearTimeout(timeout));
          const html=await res.text();
          if(!res.ok || !html.includes('data-tour-matches'))throw Error('Unable to load criteria. Check your session and try again.');
          el('#criteriaFields').innerHTML=html;
          refreshMatches=watchTourMatches(filters);
          applyCriteria();
       })().finally(()=>{loadingCriteria=null});
    }
    await loadingCriteria;
 }
 async function openCriteria(){
    modal.showModal();
    if(refreshMatches){refreshMatches();return}
    filters.querySelector('button.btn-primary').disabled=true;
    el('#criteriaFields').textContent='Loading tour criteria...';
    try{await ensureCriteria()}catch(error){
       el('#criteriaFields').textContent=error.message;
       const retry=document.createElement('button');
       retry.type='button';retry.className='btn btn-outline-secondary ms-2';retry.textContent='Retry';
       retry.onclick=()=>{modal.close();openCriteria()};
       el('#criteriaFields').append(retry);
    }
 }
  const urls = {
     generate: @json(route('admin.tour-ai.generate')),
     review: @json(route('admin.tour-ai.review')),
     save: @json(route('admin.tour-ai.save')),
     matches: @json(route('admin.manager-lists.matches')),
     bulkConfig: @json(route('admin.tour-bulk.config', ['master'=>'__MASTER__'])),
     bulkProcess: @json(route('admin.tour-bulk.process', ['master'=>'__MASTER__'])),
     tours: @json(route('admin.manager-lists.tours')),
     editMaster: @json(route('admin.manager-lists.edit', ['manager_list'=>'__MASTER__'])),
     csrf: @json(csrf_token())
  };
  const masterUrl=(template,id)=>new URL(template.replace('__MASTER__',id),location.href).href;
  let total, position=1, brief, draft={}, count=0, topics='', token, send, busy=false;
 const studio=document.getElementById('studio'), theme=el('#theme'), historyPanel=el('#history');
 const popup=window.frameElement?.closest('#tour-studio-popup');
 function setTheme(light){
    studio.classList.toggle('light',light);
    theme.title=light?'Use dark mode':'Use light mode';
    theme.setAttribute('aria-label',theme.title);
    theme.firstElementChild.className=light?'bi bi-moon':'bi bi-sun';
    try {localStorage.setItem('tour-studio-theme',light?'light':'dark')} catch {}
 }
 let light=false;
 try {light=localStorage.getItem('tour-studio-theme')==='light'} catch {}
 setTheme(light);
 theme.onclick=()=>setTheme(!studio.classList.contains('light'));
 if(popup) el('#back').onclick=e=>{e.preventDefault();popup.close()};
 const key='tour-ai:v1:'+location.pathname+':'+studio.dataset.user;
 const list=el('#chats');
  let records=[],active=null,step='description',restoring=false,links=[];
  let bulk={master:null,version:'',config:null,batch:null,idempotency:null,running:false,timer:null,done:false};
 function warning(){
    el('#storageWarning').textContent='Chat storage unavailable. Keep this tab open to retain your work.';
 }
 try {
    const stored=JSON.parse(localStorage.getItem(key)||'[]');
    if(Array.isArray(stored)) records=stored;
 } catch {warning()}
 function persist(){
    try {localStorage.setItem(key,JSON.stringify(records));el('#storageWarning').textContent=''}
    catch {warning()}
 }
 function showChats(open){
    studio.classList.toggle('showChats',open);
    el('#toggleChats').setAttribute('aria-expanded',String(open));
 }
 el('#toggleChats').onclick=()=>showChats(true);
 el('#hideChats').onclick=()=>showChats(false);
 function batchActive(){return bulk.running || bulk.uncertain || (!!bulk.batch && !bulk.done)}
 function renderChats(){
    list.replaceChildren();
    if(!records.length) list.textContent='No chats yet';
    for(const item of records){
       const row=document.createElement('div'), open=document.createElement('button'), del=document.createElement('button');
       row.className='conversation'+(item.id===active?' active':'');
       open.textContent=item.title;
       open.title=item.title;
       const status=document.createElement('small');
       status.textContent=(item.step==='done'?'Completed':'In progress')+' · '+new Date(item.time).toLocaleDateString();
       open.append(status);
       open.onclick=()=>{if(!busy && !batchActive()){if(item.id!==active) restore(item);showChats(false)}};
       del.innerHTML='<i class="bi bi-trash"></i>';
       del.title='Delete chat';
       del.setAttribute('aria-label','Delete chat '+item.title);
       del.onclick=()=>{
          if(busy || batchActive() || !confirm('Delete this conversation and its unsaved work? Saved tour lists will remain.'))return;
          records=records.filter(r=>r.id!==item.id);
          persist();
          if(active===item.id) restore(null);
          else renderChats();
       };
       row.append(open,del);list.append(row);
    }
 }
 function remember(){
    if(restoring || (!active && !total && !box.value.trim()))return;
    active ||= Date.now().toString(36)+'-'+Math.random().toString(36).slice(2);
    const title=(draft.title || brief || (total? 'Tour lists · '+total:'New tour list')).slice(0,100);
     const state={id:active,title,time:Date.now(),step,total,position,brief,draft,count,topics,links:[...links],
        input:box.value,criteria:refreshMatches?[...new FormData(filters)]:savedCriteria,
        bulk:bulk.master?{master:bulk.master,idempotency:bulk.idempotency,batch:bulk.batch,done:bulk.done,uncertain:!!bulk.uncertain,requestVersion:bulk.requestVersion,
            quantity:el('#bulkQuantity').value,points:bulkBoxes().filter(b=>b.checked).map(b=>b.value)}:null,
        messages:Array.from(chat.children,p=>[p.textContent,p.classList.contains('reply')])};
    const redraw=records[0]?.id!==active || records[0]?.title!==title || records[0]?.step!==step;
    records=[state,...records.filter(r=>r.id!==active)];
    persist();
    if(redraw)renderChats();
 }
 function publishedMaster(result){
    if(!result || result.status!=='published')return null;
    let id=String(result.id??'');
    if(!/^\d+$/.test(id)){
       for(const [value,pattern] of [[result.bulk_url,/\/tour-ai\/bulk\/(\d+)\/?$/],[result.url,/\/manager-lists\/(\d+)\/preview\/?$/]]){
          if(!value)continue;
          try{const url=new URL(value,location.href);if(url.origin===location.origin){const match=url.pathname.match(pattern);if(match){id=match[1];break}}}catch{}
       }
    }
    return /^\d+$/.test(id) && Number(id)>0 ? {...result,id:Number(id)} : null;
 }
 function addLink(result){
    const url=new URL(result.url,location.href);
    if(url.origin!==location.origin)return;
    const a=document.createElement('a');
    a.href=url.href;a.target='_blank';a.rel='noopener';a.className='d-block mb-2';
    a.textContent=result.title+' / '+result.status;
    el('#saved').append(a);
    if(result.status==='published' && result.bulk_url){
       const bulk=new URL(result.bulk_url,location.href);
       if(bulk.origin!==location.origin)return;
       const link=document.createElement('a');
       link.href=bulk.href;link.target='_top';
       link.onclick=e=>{const master=publishedMaster(result);if(master){e.preventDefault();if(!batchActive() && !bulk.batch)bulkSetup(master)}};
       link.className='btn btn-outline-primary mb-3';
       link.textContent='Bulk Create with AI';
       el('#saved').append(link);
    }
 }
  function restore(item){
     restoring=true;
     clearTimeout(bulk.timer);
     el('#bulkPanel').hidden=true;
     bulk={master:null,version:'',config:null,batch:null,idempotency:null,running:false,timer:null,done:false};
     active=item?.id || null;
    total=item?.total; position=item?.position||1; brief=item?.brief||'';
    draft=item?.draft||{};count=item?.count||0;topics=item?.topics||'';token=null;
    links=[...(item?.links||[])];
    chat.replaceChildren();el('#saved').replaceChildren();links.forEach(addLink);
    el('#review').hidden=true;el('iframe').removeAttribute('srcdoc');
    el('#problem').textContent='';el('#filterError').textContent='';
    savedCriteria=item?.criteria||[];
    applyCriteria();
    studio.classList.toggle('welcome',!total && !(item?.messages?.length>1));
    el('#position').textContent=total && position<=total?'List '+position+' of '+total:'';
    const steps={start,description,criteria,faq,details,ready,done};
    // Approval belongs to the last server preview. Never replay a save or generation.
    const resume=['preview','approval'].includes(item?.step)?'ready':item?.step;
    const savedMaster=publishedMaster(item?.bulk?.master || links.at(-1));
    if(resume==='done' && savedMaster){step='done'}else (steps[resume]||start)();
    if(item?.messages?.length && item.step!=='start'){
       chat.replaceChildren();
       for(const [text,reply] of item.messages)say(text,reply);
       if(resume!==item.step)say('Preview this list again to approve it.');
    }
     box.value=item?.input||'';box.oninput();
     restoring=false;renderChats();
     historyPanel.scrollTop=historyPanel.scrollHeight;
     if(resume==='done' && savedMaster)bulkSetup(savedMaster,item.bulk||{});
  }
 el('#restart').onclick=()=>{if(!busy && !batchActive()){restore(null);showChats(false)}};

 filters.addEventListener('input',remember);
 filters.addEventListener('change',remember);
 const questionCard=el('#questionCard'), questionTitle=el('#questionTitle'), quick=el('#quick');
 const cue=el('#cue'), audioToggle=el('#audioToggle');
 let sound=true;
 try {sound=localStorage.getItem('tour-question-sound')!=='off'} catch {}
 function soundLabel(){
    audioToggle.setAttribute('aria-pressed',String(sound));
    audioToggle.title=sound?'Mute question sound':'Enable question sound';
    audioToggle.querySelector('i').className=sound?'bi bi-volume-up':'bi bi-volume-mute';
    audioToggle.querySelector('span').textContent=sound?'Sound on':'Sound off';
 }
 function beep(){
    if(!sound || document.hidden || (popup && !popup.open))return;
    cue.volume=0.35;
    cue.currentTime=0;
    cue.play().catch(()=>{audioToggle.title='Click to enable question sound'});
 }
 soundLabel();
 audioToggle.onclick=()=>{
    sound=!sound;
    try {localStorage.setItem('tour-question-sound',sound?'on':'off')} catch {}
    soundLabel();
    if(sound)beep();else cue.pause();
 };
 function questionNumber(){
    const index={description:1,criteria:2,faq:3,details:4,ready:5,preview:6,approval:7}[step];
    return index ? 'Question '+index+' of 7' : 'Complete';
 }
 function showQuestion(text){
    questionTitle.textContent=text;
    el('#stepNo').textContent=questionNumber();
    quick.replaceChildren();
    const values=step==='faq'?[0,3,5,10]:[];
    values.forEach(n=>{
       const chip=document.createElement('button');
       chip.type='button';chip.textContent=String(n);
       chip.onclick=()=>{if(!busy){box.value=String(n);box.oninput();run(submit)}};
       quick.append(chip);
    });
    questionCard.hidden=false;
    el('#resumeQuestion').hidden=true;
    questionCard.getAnimations?.().forEach(a=>a.cancel());
    if(!matchMedia('(prefers-reduced-motion: reduce)').matches){
       questionCard.animate?.([{opacity:0,transform:'translateY(12px)'},{opacity:1,transform:'none'}],{duration:200});
    }
    if(!restoring && step!=='done')beep();
 }
 el('#hideQuestion').onclick=()=>{
    questionCard.hidden=true;el('#resumeQuestion').hidden=false;
 };
 el('#resumeQuestion').onclick=()=>{
    questionCard.hidden=false;el('#resumeQuestion').hidden=true;
    if(send)box.focus();
 };
 function syncSend(){
    const button=el('#send');
    button.hidden=!send || !box.value.trim();
    button.disabled=busy || button.hidden;
 }
 function focusAnswer(){
    if(!send || busy || modal.open || questionCard.hidden)return;
    box.disabled=false;
    box.focus({preventScroll:true});
 }
 el('#composer .bar').onclick=e=>{
    if(!e.target.closest('button'))focusAnswer();
 };
 window.addEventListener('studio-focus',focusAnswer);
 box.oninput=()=>{
    syncSend();
    box.style.height='auto';
    box.style.height=Math.max(48,box.scrollHeight)+'px';
    remember();
 };
 document.addEventListener('keydown',e=>{
   if(window.Swal?.isVisible?.())return;
   if(e.key==='Escape' && studio.classList.contains('showChats')){showChats(false);return}
   if(e.key==='Escape' && popup && !modal.open){e.preventDefault();popup.close()}
 });

 function say(text, reply=false) {
    const p=document.createElement('p');
    p.textContent=text;
    if(reply) p.className='reply';
    chat.append(p);
    historyPanel.scrollTop=historyPanel.scrollHeight;
 }
 function action(label,fn,primary=false) {
    const b=document.createElement('button');
    b.type='button'; b.className='btn '+(primary?'btn-primary':'btn-outline-primary');
    b.textContent=label;
    b.onclick=()=>run(fn);
    actions.append(b);
 }
 async function run(fn) {
    if(busy) return;
    busy=true;
    el('#problem').textContent='';
    box.disabled=true; el('#send').disabled=true;
    actions.querySelectorAll('button').forEach(b=>b.disabled=true);
    try {await fn()} catch(e) {el('#problem').textContent=e.message}
    finally {
      busy=false; box.disabled=false; syncSend(); focusAnswer();
      actions.querySelectorAll('button').forEach(b=>b.disabled=false);
      remember();
    }
 }
 function ask(question, callback=null, label='Send', placeholder='Type your answer…') {
    showQuestion(question);
    say(step==='done'?question:questionNumber()+' - '+question);
    send=callback; actions.replaceChildren(); box.value=''; box.hidden=!send; box.placeholder=placeholder; syncSend();
        box.style.height='auto';
    box.inputMode=question.startsWith('How many')?'numeric':'text';
    el('#send').title=label;
    el('#send').setAttribute('aria-label',label);
    focusAnswer();
 }
 function respond(text){
    studio.classList.remove('welcome');
    say(text);
    box.value='';box.style.height='auto';syncSend();
    questionTitle.textContent=text;
    beep();
 }
 function smallTalk(value){
    const words=value.toLowerCase().replace(/[^\p{L}\p{N}]+/gu,' ').trim();
    const sw=/^(habari|mambo|hujambo|salama|jambo|niaje|shikamoo)( (yako|vipi|gani|za leo|ai))?$/.test(words);
    const hello=/^(hi+|hey+|he+l+o+w*|good (morning|afternoon|evening)|how are you)( (ai|there|assistant))?$/.test(words);
    const thanks=/^(thanks|thank you|asante|asante sana)$/.test(words);
    const help=/^(help|msaada|what can you do|how does this work|unafanyaje kazi)$/.test(words);
    if(!sw && !hello && !thanks && !help && words) return false;
    const prompts={
       description:['Which destination or tour style should we cover? For example, family safaris in Tarangire.','Unahitaji list ya eneo au aina gani ya safari? Mfano, safari za familia Tarangire.'],
       faq:['How many FAQs would you like, from 0 to 20?','Unahitaji maswali mangapi ya FAQ, kuanzia 0 hadi 20?'],
       details:['Which topics should I cover? You can also skip this step.','Nizungumzie mada gani? Unaweza pia kuruka hatua hii.'],
       ready:['Preview the list or tell me what to change.','Angalia preview au nieleze cha kubadilisha.'],
       preview:['What should I change before approval?','Nirekebishe nini kabla ya kuidhinisha?']
    };
    const kiswahili=sw || /^(asante|msaada|unafanyaje)/.test(words);
    const greeting=thanks?(kiswahili?'Karibu! ':'You’re welcome! '):sw?'Habari! ':hello?'Hello! ':'';
    say(value,true);
    respond(greeting+prompts[step][kiswahili?1:0]);
    return true;
 }
 async function submit() {
    const value=box.value.trim();
    if(smallTalk(value))return;
    if(step==='faq' && (!/^\d+$/.test(value)||Number(value)>20)) throw Error('Enter a whole number from 0 to 20.');
    studio.classList.remove('welcome');
    if(value) say(value,true);
    await send(value);
 }
 el('#composer').onsubmit=e=>{e.preventDefault(); if(send && box.value.trim())run(submit)};
 box.onkeydown=e=>{if(e.key==='Enter'&&!e.shiftKey&&!e.isComposing){e.preventDefault();if(send && box.value.trim())run(submit)}};
 async function post(url, data) {
    const status=el('#thinking');
    const label=url===urls.save?'Saving':url===urls.review?'Preparing preview':'Thinking';
    el('#thinkingText').textContent=label+'\u2026  \u00b7  List '+position+' of '+total;
    questionCard.hidden=true;
    status.hidden=false;
    status.scrollIntoView({block:'nearest'});
    try {
       const controller=new AbortController(), timeout=setTimeout(()=>controller.abort(),url===urls.generate?170000:110000);
       const res=await fetch(url,{method:'POST',signal:controller.signal,headers:{Accept:'application/json','X-CSRF-TOKEN':@json(csrf_token())},body:data}).finally(()=>clearTimeout(timeout));
       const json=await res.json().catch(()=>null);
       if(!res.ok||!json) throw Error(Object.values(json?.errors||{}).flat().join(' ') || (res.status<500 && json?.message) || 'Unable to complete this step. Check your session and try again.');
       return json;
    } finally {
       questionCard.hidden=false;
       status.hidden=true;
       el('#thinkingText').textContent='';
    }
 }
 function payload(stage,changes='') {
    const data=new FormData(filters);
    if(!refreshMatches)for(const [name,value] of savedCriteria)data.append(name,value);
    const recent=Array.from(chat.children).slice(0,-1).slice(-3)
       .map(p=>(p.classList.contains('reply')?'User: ':'Assistant: ')+p.textContent).join('\n');
    data.set('recent',Array.from(recent).slice(-1200).join(''));
    for(const [key,value] of Object.entries({...draft,stage,brief,position,total,faq_count:count,topics,changes})) {
      if(key==='faqs') (Array.isArray(value)?value:[]).forEach((faq,i)=>['question','answer'].forEach(k=>data.set('faqs['+i+']['+k+']',faq?.[k]??'')));
      else data.set(key,value);
    }
    return data;
 }
 function next() {
    if(popup) popup.dataset.pending='1';
    savedCriteria=[];applyCriteria();draft={}; count=0; topics=''; token=null;
    el('#position').textContent='Master listing';
    brief=''; description();
 }
 function description(){
    step='description';
    ask('What should your master listing cover? Include a destination, travel style or audience.',async value=>{
      if(!value) throw Error('Describe your tour list first.');
      const data=payload('start');
      data.set('brief',value);
      const result=await post(urls.generate,data);
      if(result.reply)return respond(result.reply);
      brief=value;
      draft=result;
      say([draft.title,'/collections/'+draft.slug,draft.caption,draft.introduction].join('\n\n'));
      criteria();
      openCriteria();
    },'Generate introduction','Example: Family safaris in Tarangire for first-time visitors');
 }
 function criteria(){
      step='criteria';
      ask('Which tour packages should appear here?');
      action('Choose criteria',()=>openCriteria(),true);
 }
 el('#closeFilters').onclick=()=>modal.close();
 filters.onchange=event=>{
    for(const [attr,name] of [['months','available_months'],['activities','activity_ids']]){
      const all=filters.querySelector('[data-select-all-list-'+attr+']');
      const items=[...filters.querySelectorAll('[name="'+name+'[]"]')];
      if(event.target===all) items.forEach(i=>i.checked=all.checked);
      all.checked=items.length>0&&items.every(i=>i.checked);
    }
    filters.querySelector('.destination-checkbox-dropdown button span').textContent=
      [...filters.querySelectorAll('[name="destination_ids[]"]:checked')].map(i=>i.parentElement.innerText.trim()).join(', ')||'Select destinations…';
 };
 filters.onsubmit=e=>{
    if(filters.querySelector('button.btn-primary:not([type])').disabled){e.preventDefault();return}
    e.preventDefault();
    if(![...new FormData(filters).values()].some(Boolean)){
       el('#filterError').textContent='Choose at least one criterion.';return;
    }
    el('#filterError').textContent='';
    modal.close(); el('#review').hidden=true;
    say(filters.querySelector('[data-tour-matches]').textContent,true);
    faq();remember();
 };
 function faq(){
    step='faq';
    ask('How many FAQs do you need? Enter 0 to 20.',value=>{
      count=Number(value);
      details();
    });
    action('Change criteria',()=>openCriteria());
 }
 function details(){
      step='details';
      ask(count?'Which questions or topics should the FAQs cover? Skip to use AI suggestions.':'Any extra instructions for the listing and SEO?',async value=>{
        if(value.length>1200) throw Error('Use up to 1,200 characters.');
        topics=value;
        await generate('finish');
      },'Generate list and SEO');
      action('Skip and generate',()=>{say('Use AI suggestions',true);return send('')});
      action('Change criteria',()=>openCriteria());
 }
 async function generate(stage,changes='') {
    const result=await post(urls.generate,payload(stage,changes));
    if(result.reply)return respond(result.reply);
    if(!completeDraft(result,count))throw Error('AI did not return a complete listing. Your previous draft is unchanged. Please retry.');
    draft=result;
    token=null;
    el('#review').hidden=true;
    ready();
 }
 function completeDraft(copy,expected){
    const text=value=>typeof value==='string' && value.trim().length>0;
    return !!copy && ['title','slug','caption','introduction','meta_title','meta_description','meta_keywords'].every(k=>text(copy[k]))
      && Array.isArray(copy.faqs) && copy.faqs.length===Number(expected) && copy.faqs.every(f=>text(f?.question)&&text(f?.answer));
 }
 function ready(){
    step='ready';
    if(!completeDraft(draft,count)){
      ask('This draft is incomplete. Regenerate it or describe what to change.',revise,'Regenerate');
      action('Regenerate complete listing',()=>generate('finish'),true);
      action('Change criteria',()=>openCriteria());
      return;
    }
    ask('Your list is ready with '+draft.faqs.length+' FAQs. Preview it or describe a change.',revise,'Revise');
    action('Preview list',preview,true);
    action('Change criteria',()=>openCriteria());
 }
 async function revise(value){
    if(!value) throw Error('Describe what to change.');
    if(value.length>1500) throw Error('Use up to 1,500 characters.');
    await generate('revise',value);
 }
 async function preview(){
    if(!completeDraft(draft,count)){ready();throw Error('Generate a complete listing before previewing.');}
    const result=await post(urls.review,payload('review'));
    token=result.token;step='preview';
    el('iframe').srcdoc=result.html;
    el('#copyReview').textContent=[draft.title,draft.caption,draft.introduction,...draft.faqs.map(f=>f.question+'\n'+f.answer)].join('\n\n');
    el('#seo').textContent=[draft.meta_title,'/collections/'+draft.slug,draft.meta_description,'Keywords: '+draft.meta_keywords].join('\n');
    el('#review').hidden=false;
    ask('Does anything need changing? Describe it below or approve this preview.',revise,'Revise');
    action('Change criteria',()=>openCriteria());
    action('Approve preview',()=>{
      say('Preview approved',true);
      step='approval';
      ask('How would you like to save this list?');
      action('Save draft',()=>save('draft'),true);
      action('Publish',()=>save('published'));
      action('Back to review',preview);
    },true);
    historyPanel.scrollTop=el('#review').getBoundingClientRect().top-historyPanel.getBoundingClientRect().top+historyPanel.scrollTop;
 }
 async function save(status){
    const data=new FormData();
    data.set('token',token);data.set('status',status);data.set('approved','1');
    const result=await post(urls.save,data);
    links.push(result);addLink(result);say(result.title+' saved as '+result.status+'.');
    if(popup) popup.dataset.saved='1';
    el('#review').hidden=true;
    if(popup) delete popup.dataset.pending;
    if(result.status==='published')await bulkSetup(result);
    else done();
  }
  function done(){
     step='done';el('#position').textContent='';
     const last=links.at(-1);
     if(last?.status==='published'){bulkSetup(last);return}
     ask('Draft saved. Publish it in Manager Tour Lists before starting bulk creation.');
  }
  function bulkBoxes(){return [...el('#bulkPoints').querySelectorAll('input[type="checkbox"]')]}
  function bulkVisibleBoxes(){return bulkBoxes().filter(b=>!b.parentElement.hidden)}
  function bulkSwal(options){
     const api=window.Swal;
     if(api?.fire)return api.fire(options);
     const text=String(options.html||'').replace(/<[^>]+>/g,' ');
     if(options.showCancelButton)return Promise.resolve({isConfirmed:confirm(options.title+'\n\n'+text)});
     alert(options.title+'\n\n'+text);
     return Promise.resolve({isConfirmed:true});
  }
  function showBulkPanel(text){
     send=null;syncSend();
     actions.replaceChildren();
     box.value='';box.hidden=true;box.disabled=true;
     quick.replaceChildren();
     el('#problem').textContent='';
     showQuestion(text);
     questionTitle.textContent=text;
     el('#stepNo').textContent='Bulk creation';
     el('#bulkPanel').hidden=false;
     questionCard.scrollTop=0;
     questionCard.scrollIntoView({block:'nearest'});
     historyPanel.scrollTop=historyPanel.scrollHeight;
     if(!restoring)beep();
  }
  function enableBulkInputs(){
     const running=bulk.running || !!bulk.batch || !!bulk.uncertain;
     el('#bulkQuantity').disabled=running || bulk.done || !bulk.config;
     bulkBoxes().forEach(b=>b.disabled=running || bulk.done);
     el('#bulkSelectAll').disabled=running || bulk.done || !bulkBoxes().length;
     el('#bulkDeselectAll').disabled=running || bulk.done || !bulkBoxes().length;
     el('#bulkPointSearch').disabled=running || bulk.done;
  }
  function updateBulk(){
     const cfg=bulk.config;
     if(!cfg)return;
     const qty=el('#bulkQuantity'), n=qty.valueAsNumber;
     const valid=Number.isSafeInteger(n) && n>=1 && n<=cfg.max_quantity && qty.checkValidity();
     const boxes=bulkBoxes(), selected=boxes.filter(b=>b.checked).length;
     el('#bulkSelectedCount').textContent=selected+' selected';
     el('#bulkChosen').textContent=boxes.filter(b=>b.checked).map(b=>b.value).join(' / ');
     el('#bulkSelectAll').textContent='Select up to quantity';
     const ready=valid && !bulk.uncertain && !bulk.batch && selected>0 && selected<=n && cfg.matches>0 && cfg.has_key && !bulk.running && !bulk.done;
     el('#bulkConfirm').textContent=valid && selected
        ? selected>n?'Choose at most '+n+' Starting Points so none are silently omitted.':'Ready to create and publish '+n+' '+(n===1?'listing':'listings')+' using '+selected+' Starting Point'+(selected===1?'':'s')+'.'+(n>selected?' Audiences will be reused for distinct listings.':'')
        : '';
     const launch=el('#bulkLaunch');
     launch.disabled=!ready;
     launch.textContent='Create & Publish '+(valid?n+' '+(n===1?'Listing':'Listings'):'Listings');
     enableBulkInputs();
  }
  function renderBulkStats(stats, jobs){
     stats=stats||{};
     const requested=stats.requested||0, created=stats.created||0, failed=stats.failed||0;
     const remaining=stats.remaining||0, published=stats.published||0, pct=stats.percentage||0;
     el('#bulkProgress').hidden=false;
     el('#bulkProgressTitle').textContent=stats.complete?'Creation finished':stats.cooldown?'Waiting for OpenAI rate limit to clear':stats.paused && !stats.pending && !stats.processing?'Batch paused':'Creating and publishing listings...';
     el('#bulkPause').hidden=!stats.pending;
     el('#bulkResume').hidden=!stats.paused;
     el('#bulkRetry').hidden=!stats.failed;
     el('#bulkRefresh').hidden=!!stats.complete;
     el('#bulkProgressLine').textContent=created+' of '+requested+' listings completed.';
     el('#bulkProgressBar').style.width=pct+'%';
     el('#bulkProgressBar').style.background=failed?'#b42318':'#16a34a';
     el('#bulkProgressCounts').textContent='Total: '+requested+' · Created: '+created+' · Published: '+published+' · Remaining: '+remaining+' · Failed: '+failed+' · '+pct+'%';
     const list=el('#bulkCreatedList');
     list.replaceChildren();
     for(const job of (jobs||[]).filter(j=>['published','failed','paused','unavailable'].includes(j.state) || (j.state==='pending' && j.retry_count>0))){
        const row=document.createElement('div');
        if(job.url){
           const a=document.createElement('a');
           a.href=job.url;a.target='_blank';a.rel='noopener';a.className='d-block';a.textContent=job.title;
           row.append(a);
        }else row.textContent=(job.title||job.point)+': '+(job.state==='pending' && job.retry_count>0?'Retrying automatically — ':'')+(job.error||job.state);
        list.append(row);
     }
     updateBulk();
  }
  function leaveBulk(){
     clearTimeout(bulk.timer);
     bulk.running=false;
     if(popup){
        window.parent.postMessage({type:'tour-bulk-complete'},location.origin);
     }else location.assign(urls.tours);
  }
  function finishBulk(stats){
     clearTimeout(bulk.timer);
     bulk.running=false;bulk.done=true;
     updateBulk();remember();
     const ok=!stats.failed && stats.published===stats.requested && stats.created===stats.requested && stats.requested>0;
     const rows='<ul class="list-group list-group-flush text-start mt-3">'
        +'<li class="list-group-item">Requested: '+stats.requested+'</li>'
        +'<li class="list-group-item">Created: '+stats.created+'</li>'
        +'<li class="list-group-item">Published: '+stats.published+'</li>'
        +'<li class="list-group-item">Failed: '+stats.failed+'</li></ul>';
     const options=ok?{
        title:'Successfully Created and Published!',
        html:'<p><strong>Total: '+stats.published+' tour listings</strong></p><p>All requested listings are now published.</p>'+rows,
        icon:'success',confirmButtonText:'OK – View Tour Listings'
     }:{
        title:stats.published?'Some Listings Are Not Published':'Publishing Incomplete',
        html:'<p>'+stats.published+' of '+stats.requested+' listings are published. '+stats.failed+' failed.</p>'+rows,
        icon:'warning',showCancelButton:!!stats.failed,confirmButtonText:stats.failed?'Retry failed listings':'OK - View Tour Listings',cancelButtonText:'OK - View Tour Listings'
     };
     bulkSwal({...options,allowOutsideClick:false,allowEscapeKey:false}).then(result=>{
        if(ok || !stats.failed || !result?.isConfirmed){leaveBulk();return}
        retryBulk();
     });
  }
  async function bulkPost(data){
     const controller=new AbortController(), timeout=setTimeout(()=>controller.abort(),110000);
     let res;
     try{res=await fetch(masterUrl(urls.bulkProcess,bulk.master.id),{
        method:'POST',signal:controller.signal,headers:{Accept:'application/json','X-CSRF-TOKEN':urls.csrf},body:data
     })}finally{clearTimeout(timeout)}
     const json=await res.json().catch(()=>null);
     if(!res.ok || !json){const error=Error(res.status===429?'Too many requests. Wait a moment and retry.'
        :res.status>=500?'Server error. Check the log and retry.'
        :Object.values(json?.errors||{}).flat().join(' ') || json?.message || 'Bulk creation failed. Retry.');error.status=res.status;throw error;}
     return json;
  }
  async function startBulk(){
     if(bulk.running || bulk.done || bulk.batch || bulk.uncertain || !bulk.config)return;
     const cfg=bulk.config, qty=el('#bulkQuantity'), n=qty.valueAsNumber;
     if(!Number.isSafeInteger(n) || n<1 || n>cfg.max_quantity){
        el('#bulkError').textContent='Enter a whole number from 1 to '+cfg.max_quantity+'.';return;
     }
     const points=bulkBoxes().filter(b=>b.checked).map(b=>b.value);
     if(!points.length){el('#bulkError').textContent='Select at least one Starting Point.';return}
     if(points.length>n){el('#bulkError').textContent='Select no more Starting Points than listings.';return}
     if(!cfg.matches){el('#bulkError').textContent='No matching tour packages. Adjust the master criteria first.';return}
     if(!cfg.has_key){el('#bulkError').textContent='OpenAI credentials are missing. Configure them in Site Settings.';return}
     bulk.running=true;bulk.done=false;bulk.batch=null;bulk.uncertain=true;bulk.requestVersion=bulk.version;
     remember();
     el('#bulkError').textContent='';
     renderBulkStats({requested:n,created:0,published:0,failed:0,remaining:n,percentage:0,complete:false},[]);
     try{
        const data=new FormData();
        data.set('command','start');data.set('quantity',String(n));data.set('version',bulk.version);
        data.set('publish','1');data.set('idempotency',bulk.idempotency);
        points.forEach(p=>data.append('points[]',p));
        const result=await bulkPost(data);
        bulk.batch=result.batch||bulk.batch;bulk.version=result.version||bulk.version;bulk.uncertain=false;
        renderBulkStats(result.stats,result.jobs);
        remember();
        if(result.stats.complete){finishBulk(result.stats);return}
        bulk.running=false;updateBulk();pollBulk();
     }catch(e){
        bulk.running=false;updateBulk();
        el('#bulkError').textContent=e.message+' Check progress before starting again.';
        el('#bulkRefresh').hidden=false;
     }
  }
  async function pollBulk(resuming=false){
     if(bulk.running)return;
     clearTimeout(bulk.timer);bulk.running=true;updateBulk();
     try{
        const data=new FormData();
        data.set('command',!bulk.batch?'recover':resuming?'status':'tick');
        data.set('version',!bulk.batch?(bulk.requestVersion||bulk.version):bulk.version);
        if(!bulk.batch)data.set('idempotency',bulk.idempotency);
        if(bulk.batch)data.set('batch',bulk.batch);
        const result=await bulkPost(data);
        bulk.batch=result.batch||bulk.batch;bulk.version=result.version||bulk.version;bulk.uncertain=false;
        if(!result.stats.requested){bulk.running=false;bulk.batch=null;bulk.done=false;el('#bulkError').textContent='No batch was created. You can safely select and publish again.';el('#bulkProgress').hidden=true;el('#bulkRefresh').hidden=true;updateBulk();remember();return;}
        el('#bulkError').textContent='';
        renderBulkStats(result.stats,result.jobs);
        if(result.stats.complete){finishBulk(result.stats);return}
        bulk.running=false;updateBulk();remember();
        if(result.stats.paused && !result.stats.pending && !result.stats.processing){el('#bulkError').textContent='Batch paused. Resolve any error, then click Resume.';return;}
        bulk.timer=setTimeout(()=>pollBulk(),result.stats.cooldown?10000:2500);
     }catch(e){
        bulk.running=false;updateBulk();
        el('#bulkRefresh').hidden=false;
        if([401,403,404,419,422].includes(e.status)){el('#bulkError').textContent=e.message+' Open the editor again or check progress.';return;}
        el('#bulkError').textContent=e.message+' Checking progress again...';
        bulk.timer=setTimeout(()=>pollBulk(true),5000);
     }
  }
  async function retryBulk(){
     if(bulk.running || !bulk.batch)return;
     clearTimeout(bulk.timer);bulk.running=true;bulk.done=false;
     el('#bulkProgress').hidden=false;updateBulk();
     try{
        const data=new FormData();
        data.set('command','retry');data.set('version',bulk.version);data.set('publish','1');
        if(bulk.batch)data.set('batch',bulk.batch);
        const result=await bulkPost(data);
        bulk.batch=result.batch||bulk.batch;bulk.version=result.version||bulk.version;
        renderBulkStats(result.stats,result.jobs);
        if(result.stats.complete){finishBulk(result.stats);return}
        bulk.running=false;updateBulk();pollBulk();
     }catch(e){
        bulk.running=false;updateBulk();
        el('#bulkError').textContent=e.message;
     }
  }
  function masterCriteriaData(){
     const data=new FormData();
     for(const [name,value] of payload('review')){
        if(/^(category_ids|group_category|destination_ids|duration_days|physical_rating|tour_level|available_months|activity_ids)(\[|$)/.test(name))data.append(name,value);
     }
     return data;
  }
  function renderBulkConfig(cfg,saved={}){
     bulk.config=cfg;bulk.version=cfg.version;
     const matches=el('#bulkMatches');
     matches.className='small my-2 '+(cfg.matches?'text-success':'text-danger');
     matches.textContent=cfg.matches
        ? cfg.matches+' matching tour packages'+(cfg.examples?.length?' · '+cfg.examples.join(' / '):'')
        : 'No existing tour packages match the master criteria. Bulk creation is paused.';
     const suggestions=el('#bulkSuggestions');
     suggestions.replaceChildren();
     if(!cfg.matches && cfg.suggestions?.length){
        const label=document.createElement('div');label.className='small fw-semibold mb-1';label.textContent='Try adjusting the criteria:';
        suggestions.append(label);
        for(const s of cfg.suggestions){
           const btn=document.createElement('button');
           btn.type='button';btn.className='btn btn-outline-secondary btn-sm me-2 mb-1';
           btn.textContent=s.label+' ('+s.count+' tours)';
           btn.onclick=async()=>{
              const data=masterCriteriaData();
              for(const [key,value] of Object.entries(s.changes||{})){
                 data.delete(key);data.delete(key+'[]');
                 if(value!==null && value!==undefined)data.set(key,value);
              }
              try{
                 const res=await fetch(urls.matches,{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':urls.csrf},body:data});
                 const json=await res.json();
                 suggestions.querySelectorAll('button').forEach(b=>b.classList.remove('btn-primary','active'));
                 btn.classList.add('btn-primary','active');
                 btn.textContent=s.label+' ('+json.count+' tours)';
              }catch{}
           };
           suggestions.append(btn);
        }
     }
     if(!cfg.matches){
        const edit=document.createElement('a');
        edit.href=masterUrl(urls.editMaster,bulk.master.id);
        edit.target='_top';edit.className='d-inline-block small mt-1';edit.textContent='Edit master criteria';
        suggestions.append(edit);
     }
     if(!cfg.has_key){
        const warn=document.createElement('div');warn.className='small text-danger mt-2';
        warn.textContent='OpenAI credentials are missing. Configure them in Site Settings before bulk creation.';
        suggestions.append(warn);
     }
     const qty=el('#bulkQuantity');
     qty.max=String(cfg.max_quantity||50);
     qty.value=saved.quantity && Number(saved.quantity)<=qty.max ? saved.quantity : '1';
     const container=el('#bulkPoints');
     container.replaceChildren();
     for(const point of cfg.points||[]){
        const label=document.createElement('label');
        const input=document.createElement('input');
        input.type='checkbox';input.value=point;
        input.checked=saved.points ? saved.points.includes(point) : false;
        label.append(input,document.createTextNode(' '+point));
        container.append(label);
     }
     el('#bulkPointSearch').value='';
     bulkVisibleBoxes();
     el('#bulkProgress').hidden=!saved.batch;
     updateBulk();remember();
  }
  async function bulkSetup(result,saved={}){
     const master=publishedMaster(result);
     clearTimeout(bulk.timer);
     if(!master){
        step='done';showBulkPanel('Master already published');
        el('#bulkError').textContent='The saved chat has no valid master ID. Choose this published master from Manager Tour Lists.';
        el('#bulkLaunch').disabled=true;return;
     }
     result=master;
     bulk={master:{id:result.id,title:result.title,status:result.status},version:result.version||'',
        config:null,batch:saved.batch||null,
        idempotency:saved.idempotency||(Date.now().toString(36)+'-'+Math.random().toString(36).slice(2)),
        running:false,timer:null,done:!!saved.done,uncertain:!!saved.uncertain,requestVersion:saved.requestVersion};
     step='done';
     showBulkPanel('Number of Listings to Create');
     el('#bulkMaster').textContent='Master: '+result.title;
     el('#bulkLaunch').disabled=true;
     el('#bulkError').textContent='';
     for(const id of ['bulkPause','bulkResume','bulkRetry','bulkRefresh'])el('#'+id).hidden=true;
     el('#bulkMatches').textContent='Loading quantity and Starting Points...';
     el('#bulkPoints').replaceChildren();
     el('#bulkProgress').hidden=true;
     el('#bulkQuantity').disabled=true;
     const current=bulk,controller=new AbortController();
     const timeout=setTimeout(()=>controller.abort(),20000);
     try{
        const res=await fetch(masterUrl(urls.bulkConfig,result.id),{signal:controller.signal,cache:'no-store',headers:{Accept:'application/json'}});
        const cfg=await res.json();
        if(!res.ok)throw Error(cfg.message||'Unable to load Starting Points.');
        if(bulk!==current)return;
        if(cfg.active_batch){bulk.batch=cfg.active_batch;bulk.done=false;}
        else if(!bulk.batch && !bulk.uncertain && cfg.recoverable_batch){bulk.batch=cfg.recoverable_batch;bulk.done=false;}
        renderBulkConfig(cfg,saved);
        if(bulk.batch || bulk.uncertain)pollBulk(true);
     }catch(e){
        if(bulk!==current)return;
        el('#bulkMatches').textContent='';
        const error=el('#bulkError');error.textContent=e.message+' ';
        const retry=document.createElement('button');retry.type='button';retry.className='btn btn-sm btn-outline-primary';retry.textContent='Retry loading';retry.onclick=()=>bulkSetup(result,saved);error.append(retry);
     }finally{clearTimeout(timeout)}
  }
  el('#bulkQuantity').oninput=()=>{el('#bulkError').textContent='';updateBulk();remember()};
  el('#bulkPoints').onchange=()=>{el('#bulkError').textContent='';updateBulk();remember()};
  el('#bulkSelectAll').onclick=()=>{
     const all=bulkVisibleBoxes(), limit=el('#bulkQuantity').valueAsNumber;
     if(!Number.isSafeInteger(limit) || limit<1){el('#bulkError').textContent='Enter a listing quantity first.';return;}
     let selected=bulkBoxes().filter(b=>b.checked).length;
     for(const b of all){if(!b.checked && selected<limit){b.checked=true;selected++}}
     updateBulk();remember();
  };
  el('#bulkDeselectAll').onclick=()=>{bulkBoxes().forEach(b=>b.checked=false);updateBulk();remember()};
  el('#bulkPointSearch').oninput=e=>{
     const term=e.target.value.toLowerCase().trim();
     bulkBoxes().forEach(b=>b.parentElement.hidden=!b.value.toLowerCase().includes(term));
  };
  async function changeBulkState(command){
     if(bulk.running || !bulk.batch)return;
     clearTimeout(bulk.timer);bulk.running=true;updateBulk();
     try{
        const data=new FormData();data.set('command',command);data.set('batch',bulk.batch);
        const result=await bulkPost(data);renderBulkStats(result.stats,result.jobs);
        bulk.running=false;remember();pollBulk(true);
     }catch(e){bulk.running=false;el('#bulkError').textContent=e.message;el('#bulkRefresh').hidden=false;updateBulk();}
  }
  el('#bulkPause').onclick=()=>changeBulkState('pause');
  el('#bulkResume').onclick=()=>changeBulkState('resume');
  el('#bulkRetry').onclick=()=>retryBulk();
  el('#bulkRefresh').onclick=()=>pollBulk(true);
  el('#bulkLaunch').onclick=()=>startBulk();
  function start(){
    total=1;
    position=1;
    studio.classList.remove('welcome');
    next();
  }
  restore(null);
 studio.dataset.ready='yes';
 window.frameElement?.dispatchEvent(new Event('studio-ready'));
 if(!records.length)beep();
})();
</script>
</body></html>
