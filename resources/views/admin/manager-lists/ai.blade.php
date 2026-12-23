@extends('admin.layouts.app')
@section('title', 'Tour List Assistant')
@section('content')
<style>
#studio{max-width:1040px;margin:auto}
#studio .thread{max-height:43vh;overflow:auto;padding:1rem;background:#f6f8fb;border-radius:14px}
#studio .thread p{width:fit-content;max-width:90%;white-space:pre-wrap;overflow-wrap:anywhere;padding:12px 16px;background:white;border:1px solid #dde5ee;border-radius:14px 14px 14px 2px}
#studio .thread .reply{margin-left:auto;color:white;background:#17486b;border-radius:14px 14px 2px}
#studio dialog{width:min(960px,96vw);max-height:90vh;overflow:auto;border:0;border-radius:16px;padding:24px}
#studio dialog::backdrop{background:#0b213a88}
#studio [data-list-add-category]{display:none}
#studio iframe{width:100%;height:65vh;border:1px solid #dde5ee;border-radius:10px}
#studio .destination-checkbox-dropdown.open .destination-checkbox-panel{position:static}
</style>
<div id="studio">
  <a href="{{ route('admin.manager-lists.tours') }}">← Manager Tour Lists</a>
  <div class="card mt-3 p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="h4 mb-0"><i class="bi bi-stars text-primary"></i> Tour List Assistant</h1>
      <span id="position" class="badge bg-primary"></span>
    </div>
    <div id="saved"></div>
    <div class="thread" role="log" aria-live="polite"></div>
    <div id="review" hidden class="my-3">
      <div id="seo" class="p-3 bg-light mb-2" style="white-space:pre-wrap;overflow-wrap:anywhere"></div>
      <details class="mb-2"><summary>Review all generated text and FAQs</summary><div id="copyReview" class="p-2" style="white-space:pre-wrap;overflow-wrap:anywhere"></div></details>
      <iframe sandbox="" title="Public layout preview"></iframe>
    </div>
    <div id="problem" role="alert" class="text-danger my-2"></div>
    <form id="composer">
      <textarea aria-label="Your answer" class="form-control" maxlength="2000" rows="2" placeholder="Type your answer…"></textarea>
      <div class="d-flex flex-wrap gap-2 mt-2" id="actions"></div>
    </form>
    <small class="text-muted mt-3">Only approved lists are saved. Check details before publishing. Prompts and listing details are sent to OpenAI.</small>
  </div>
  <dialog aria-labelledby="criteria-title">
    <form id="filters">
      <h2 class="h5" id="criteria-title">Choose matching packages</h2>
      @include('admin.manager-lists.criteria', [
          'selectedDestinations'=>[], 'selectedCategoryByType'=>collect(), 'selectedLegacyCategories'=>collect(),
          'selectedMonths'=>[], 'selectedActivities'=>[]
      ])
      <div class="text-danger mb-2" role="alert" id="filterError"></div>
      <button class="btn btn-primary">Use these criteria</button>
      <button class="btn btn-outline-secondary" type="button" id="closeFilters">Cancel</button>
    </form>
  </dialog>
</div>
<script>
(() => {
 const el = s => document.querySelector('#studio '+s);
 const chat=el('.thread'), box=el('textarea'), actions=el('#actions'), modal=el('dialog'), filters=el('#filters');
 const urls = {
    generate: @json(route('admin.tour-ai.generate')),
    review: @json(route('admin.tour-ai.review')),
    save: @json(route('admin.tour-ai.save'))
 };
 let total, position=1, brief, draft={}, count=0, topics='', token, send, busy=false;
 function say(text, reply=false) {
    const p=document.createElement('p');
    p.textContent=text;
    if(reply) p.className='reply';
    chat.append(p);
    chat.scrollTop=chat.scrollHeight;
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
    box.disabled=true;
    const info=document.createElement('span');
    info.textContent='Working…'; info.className='spinner-border spinner-border-sm mt-2';
    actions.append(info);
    actions.querySelectorAll('button').forEach(b=>b.disabled=true);
    try {await fn()} catch(e) {el('#problem').textContent=e.message}
    finally {
      busy=false; info.remove(); box.disabled=false;
      actions.querySelectorAll('button').forEach(b=>b.disabled=false);
    }
 }
 function ask(question, callback=null, label='Send', placeholder='Type your answer…') {
    say(question);
    send=callback; actions.replaceChildren(); box.value=''; box.hidden=!send; box.placeholder=placeholder;
    if(send) action(label,submit,true);
 }
 async function submit() {
    const value=box.value.trim();
    if(value) say(value,true);
    await send(value);
 }
 el('#composer').onsubmit=e=>{e.preventDefault(); if(send)run(submit)};
 box.onkeydown=e=>{if(e.key==='Enter'&&!e.shiftKey&&!e.isComposing){e.preventDefault();run(submit)}};
 async function post(url, data) {
    const res=await fetch(url,{method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':@json(csrf_token())},body:data});
    const json=await res.json().catch(()=>null);
    if(!res.ok||!json) throw Error(Object.values(json?.errors||{}).flat().join(' ') || (res.status<500 && json?.message) || 'Unable to complete this step. Check your session and try again.');
    return json;
 }
 function payload(stage,changes='') {
    const data=new FormData(filters);
    for(const [key,value] of Object.entries({...draft,stage,brief,position,total,faq_count:count,topics,changes})) {
      if(key==='faqs') value.forEach((faq,i)=>['question','answer'].forEach(k=>data.set('faqs['+i+']['+k+']',faq[k])));
      else data.set(key,value);
    }
    return data;
 }
 function next() {
    filters.reset(); filters.dispatchEvent(new Event("change")); filters.querySelector(".destination-checkbox-dropdown").classList.remove("open"); draft={}; count=0; topics=''; token=null;
    el('#position').textContent='List '+position+' of '+total;
    ask('What should this list cover? Include a destination, travel style or audience.',async value=>{
      if(!value) throw Error('Describe your tour list first.');
      brief=value;
      draft=await post(urls.generate,payload('start'));
      say([draft.title,'/collections/'+draft.slug,draft.caption,draft.introduction].join('\n\n'));
      ask('Which tour packages should appear here?');
      action('Choose criteria',()=>modal.showModal(),true);
      modal.showModal();
    },'Generate introduction','Example: Family safaris in Tarangire for first-time visitors');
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
    e.preventDefault();
    if(![...new FormData(filters).values()].some(Boolean)){
       el('#filterError').textContent='Choose at least one criterion.';return;
    }
    el('#filterError').textContent='';
    modal.close(); el('#review').hidden=true;
    ask('How many FAQs do you need? Enter 0 to 20.',value=>{
      if(!/^\d+$/.test(value)||Number(value)>20) throw Error('Enter a whole number from 0 to 20.');
      count=Number(value);
      ask(count?'Which questions or topics should the FAQs cover? Leave blank for suggestions.':'Any extra instructions for the listing and SEO?',async value=>{
        if(value.length>1200) throw Error('Use up to 1,200 characters.');
        topics=value;
        await generate('finish');
      },'Generate list and SEO');
      action('Change criteria',()=>modal.showModal());
    });
    action('Change criteria',()=>modal.showModal());
 };
 async function generate(stage,changes='') {
    draft=await post(urls.generate,payload(stage,changes));
    el('#review').hidden=true;
    ask('Your list is ready with '+draft.faqs.length+' FAQs. Preview it or describe a change.',revise,'Revise');
    action('Preview list',preview,true);
    action('Change criteria',()=>modal.showModal());
 }
 async function revise(value){
    if(!value) throw Error('Describe what to change.');
    if(value.length>1500) throw Error('Use up to 1,500 characters.');
    await generate('revise',value);
 }
 async function preview(){
    const result=await post(urls.review,payload('review'));
    token=result.token;
    el('iframe').srcdoc=result.html;
    el('#copyReview').textContent=[draft.title,draft.caption,draft.introduction,...draft.faqs.map(f=>f.question+'\n'+f.answer)].join('\n\n');
    el('#seo').textContent=[draft.meta_title,'/collections/'+draft.slug,draft.meta_description,'Keywords: '+draft.meta_keywords].join('\n');
    el('#review').hidden=false;
    ask('Does anything need changing? Describe it below or approve this preview.',revise,'Revise');
    action('Change criteria',()=>modal.showModal());
    action('Approve preview',()=>{
      ask('How would you like to save this list?');
      action('Save draft',()=>save('draft'),true);
      action('Publish',()=>save('published'));
      action('Back to review',preview);
    },true);
    el('#review').scrollIntoView({block:'start'});
 }
 async function save(status){
    const data=new FormData();
    data.set('token',token);data.set('status',status);data.set('approved','1');
    const result=await post(urls.save,data);
    const a=document.createElement('a');
    a.href=result.url;a.target='_blank';a.rel='noopener';a.className='d-block mb-2';
    a.textContent=result.title+' · '+result.status;
    el('#saved').append(a); el('#review').hidden=true; chat.replaceChildren();
    if(++position<=total) next();
    else ask('All '+total+' lists saved. Use the links above to review them.');
 }
 ask('How many tour lists would you like to create?',value=>{
    if(!/^[1-9]\d*$/.test(value)||!Number.isSafeInteger(Number(value))) throw Error('Enter a positive whole number.');
    total=Number(value);next();
 },'Start','Enter a number, for example 3');
})();
</script>
@endsection
