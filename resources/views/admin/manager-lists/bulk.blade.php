@extends('admin.layouts.app')
@section('title','Bulk Create with AI')
@section('content')
<style>
body:has(#bulkStudio[open]){overflow:hidden}
#bulkStudio{width:min(96vw,1050px);max-width:100%;max-height:92dvh;margin:auto;border:0;padding:clamp(12px,3vw,28px);color:inherit;background:white;overflow:auto;overscroll-behavior:contain}
#bulkStudio::backdrop{background:#080d1899}
#bulkStudio,#bulkStudio :is(.card,.point,.btn,.form-control,.alert){border-radius:0}
#bulkStudio .btn-close{float:right}
#bulkStudio .points{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,205px),1fr));gap:8px;max-height:340px;overflow:auto}
#bulkStudio .point{border:1px solid #dee2e6;padding:12px;cursor:pointer;overflow-wrap:anywhere}
#bulkStudio .point:has(:checked){background:#edf8f0;border-color:#13824f}
#bulkStudio [hidden]{display:none!important}
#bulkStudio progress{width:100%;accent-color:#158554}
#bulkStudio .report{max-height:360px;overflow:auto}
</style>
<dialog id="bulkStudio" aria-labelledby="bulkHeading">
 <a class="btn-close" aria-label="Close" href="{{ route('admin.manager-lists.tours') }}"></a>
 <a href="{{ route('admin.manager-lists.tours') }}">Manager Tour Lists</a>
 <h1 id="bulkHeading" class="h3 mt-3 mb-4">Bulk Create with AI</h1>
 <section class="card p-4">
   <div class="small text-muted text-uppercase">Published master</div>
   <h2 class="h5 mt-2"><a href="{{ route('manager-lists.show',$master->slug) }}" target="_blank" rel="noopener">{{ $master->title }}</a></h2>
   <div><strong>{{ $matches }} packages in the master</strong> &middot; {{ count($master->faqs ?? []) }} FAQs</div>
   @if($matches)
     <ul class="mt-2 mb-0">@foreach($examples as $example)<li>{{ $example }}</li>@endforeach</ul>
   @else
     <div class="alert alert-warning mt-2">The master has zero matching packages before any Starting Points are selected. Choosing locations cannot change this.
       <a href="{{ route('admin.manager-lists.edit',$master) }}">Edit the master criteria</a> or <a href="{{ route('admin.manager-lists.tours') }}">choose another master</a>.
     </div>
   @endif
   <p class="mt-2 mb-0">Each new page uses the same tour filters. Starting Points change the audience and page content only. The master stays published and does not count towards your total.</p>
 </section>
 <form id="bulkForm" class="card p-4">
  <fieldset id="bulkFields">
    <label for="quantity" class="h5">1. Number of Listings to Create</label>
    <input type="number" min="1" max="{{ $config['max_quantity'] }}" required inputmode="numeric" id="quantity" name="quantity" class="form-control my-2" style="max-width:320px" placeholder="Enter a number">
    <p class="small text-muted">{{ count($points) }} available Starting Points. Locations identify readers, not tour departures.</p>
    <h2 class="h5 mt-4">2. Choose Starting Points</h2>
    <div id="selection" class="fw-bold mb-2" role="status"></div>
    <div class="d-flex flex-wrap gap-2 mb-3">
     <input id="searchPoints" class="form-control flex-grow-1" style="max-width:350px" placeholder="Search locations" aria-label="Search locations">
     <button id="pick" type="button" class="btn btn-outline-primary">Select All</button>
     <button id="clearPoints" type="button" class="btn btn-outline-secondary">Deselect All</button>
    </div>
   <div class="points">
    @forelse($points as $point)
     <label class="point"><input class="form-check-input me-1" type="checkbox" name="points[]" value="{{ $point }}"> {{ $point }}</label>
    @empty
     <span>No unused locations. Check Starting Points in Settings or review existing jobs below.</span>
    @endforelse
   </div>
    <p id="chosen" class="small my-3"></p>
    <p id="confirm" class="small fw-semibold my-2" role="status"></p>
    <p>Selected pages will go live automatically after validation. OpenAI charges apply for each generation. Keep this page open for continuous processing unless the Laravel scheduler runs on your server.</p>

    <button id="launch" type="submit" class="btn btn-success" disabled>Create &amp; Publish 1 Listing</button>
  </fieldset>
 </form>
 <p id="bulkError" role="alert" class="text-danger"></p>
 <button type="button" id="checkProgress" class="btn btn-outline-primary mb-2" hidden>Check progress</button>
 <section id="jobs" class="card p-4" hidden>
  <h2 class="h5">Publishing progress</h2>
  <progress value="0" max="1" aria-label="Processed listings"></progress>
  <p id="summary" role="status"></p>
  <div class="d-flex flex-wrap gap-2 mb-3">
   <button type="button" data-command="pause" class="btn btn-outline-secondary">Pause after current page</button>
   <button type="button" data-command="resume" class="btn btn-primary">Resume</button>
   <button type="button" data-command="retry" class="btn btn-outline-primary">Retry failed and publish</button>
  </div>
  <div class="report"><table class="table"><thead><tr><th>Audience</th><th>State</th><th>Details</th></tr></thead><tbody></tbody></table></div>
 </section>
</dialog>
<script>
(() => {
 const root=document.getElementById('bulkStudio'), el=s=>root.querySelector(s);
 root.addEventListener('cancel',event=>{event.preventDefault();location.assign(el('.btn-close').href)});
 root.showModal();
 const qty=el('#quantity'), launch=el('#launch'), boxes=[...root.querySelectorAll('.point input')];
 const matches=@json($matches), hasKey=@json($config['has_key']);let version=@json($version);const toursUrl=@json(route('admin.manager-lists.tours'));
 let timer, running=false, inFlight=false, firstStatus=true, revision=0, batch=null, finished=false, uncertainStart=false, idempotency=Date.now().toString(36)+'-'+Math.random().toString(36).slice(2);
 function update(){
    const n=qty.valueAsNumber, valid=qty.checkValidity(), selected=boxes.filter(b=>b.checked).length;
    const locked=running || inFlight || uncertainStart;
    qty.disabled=locked;boxes.forEach(b=>b.disabled=locked);
    el('#clearPoints').disabled=locked;
    el('#pick').disabled=locked || !boxes.length;
    root.querySelectorAll('[data-command]').forEach(b=>b.disabled=inFlight);
    el('#pick').textContent='Select up to quantity';
    el('#selection').textContent=!boxes.length?'No Starting Points available.'
      :!valid?selected+' selected. Enter a whole number from 1 to '+qty.max+'.'
      :!selected?'Select at least one Starting Point.'
      :selected+' Starting Point'+(selected===1?'':'s')+' selected. '+(matches?'All pages share the master packages.':'Fix the master criteria before publishing.');
    el('#chosen').textContent=boxes.filter(b=>b.checked).map(b=>b.value).join(' / ');
    el('#confirm').textContent=!hasKey?'Configure OpenAI in Site Settings first.':valid && selected ? selected>n?'Select no more Starting Points than listings.':'Ready to create and publish '+n+' '+(n===1?'listing':'listings')+' using '+selected+' Starting Point'+(selected===1?'':'s')+'.'+(n>selected?' Audiences will be reused for distinct listings.':'') : '';
    launch.disabled=!matches || !hasKey || !valid || !selected || selected>n || locked;
    launch.textContent=valid?'Create & Publish '+n+' '+(n===1?'Listing':'Listings'):'Create & Publish';
 }
 el('#searchPoints').oninput=e=>boxes.forEach(b=>b.parentElement.hidden=!b.value.toLowerCase().includes(e.target.value.toLowerCase().trim()));
 el('#pick').onclick=()=>{
    const limit=qty.valueAsNumber;
    if(!Number.isSafeInteger(limit) || limit<1){el('#bulkError').textContent='Enter a listing quantity first.';return;}
    let selected=boxes.filter(b=>b.checked).length;
    for(const b of boxes.filter(b=>!b.parentElement.hidden)){if(!b.checked && selected<limit){b.checked=true;selected++}}
    update();
 };
 el('#clearPoints').onclick=()=>{boxes.forEach(b=>b.checked=false);update()};
 el('#bulkForm').oninput=update;
 el('#bulkForm').onchange=update;
 function render(result,command){
    const initial=firstStatus && command==='status';firstStatus=false;
    const jobs=result.jobs||[], stats=result.stats||{};
    if(!jobs.length){running=false;uncertainStart=false;el('#bulkForm').hidden=false;update();return;}
    el('#jobs').hidden=false;
    const rows=document.createDocumentFragment();
    for(const job of jobs){
       const tr=document.createElement('tr');
       for(const value of [job.point,job.state==='pending' && job.retry_count>0?'Retrying automatically':job.state,job.error||job.title||'']){
          const td=document.createElement('td');td.textContent=value;tr.append(td);
       }
       if(job.url){const link=document.createElement('a');link.href=job.url;link.textContent=' View';link.target='_blank';link.rel='noopener';tr.lastElementChild.append(link);}
       rows.append(tr);
    }
    el('tbody').replaceChildren(rows);
    el('progress').max=stats.requested||jobs.length;
    el('progress').value=stats.created+stats.failed;
    el('progress').style.accentColor=stats.failed?'#b42318':'#158554';
    el('#summary').textContent=(stats.created+' of '+stats.requested+' listings completed. ')+(stats.percentage||0)+'% · '
      +'Created: '+stats.created+' · Published: '+stats.published+' · Remaining: '+stats.remaining+' · Failed: '+stats.failed+(stats.cooldown?' · Waiting for OpenAI rate limit':'');
    el('[data-command="pause"]').hidden=!stats.pending;
    el('[data-command="resume"]').hidden=!stats.paused;
    el('[data-command="retry"]').hidden=!stats.failed;
    running=!!stats.remaining;
    el('#bulkForm').hidden=running || !!stats.failed;
    update();
    if(initial && stats.complete && !stats.failed && !uncertainStart){
       batch=null;finished=false;idempotency=Date.now().toString(36)+'-'+Math.random().toString(36).slice(2);return;
    }
    if(stats.complete && !finished){
       finished=true;
       const ok=!stats.failed && stats.published===stats.requested && stats.created===stats.requested && stats.requested>0;
       const html='<ul class="list-group list-group-flush text-start mt-3">'
         +'<li class="list-group-item">Requested: '+stats.requested+'</li>'
         +'<li class="list-group-item">Created: '+stats.created+'</li>'
         +'<li class="list-group-item">Published: '+stats.published+'</li>'
         +'<li class="list-group-item">Failed: '+stats.failed+'</li></ul>';
       const options=ok?{
          title:'Successfully Created and Published!',
          html:'<p><strong>Total: '+stats.published+' tour listings</strong></p><p>All requested listings are now published.</p>'+html,
          icon:'success',confirmButtonText:'OK – View Tour Listings'
       }:{
          title:stats.published?'Some Listings Are Not Published':'Publishing Incomplete',
          html:'<p>'+stats.published+' of '+stats.requested+' listings are published. '+stats.failed+' failed.</p>'+html,
          icon:'warning',showCancelButton:!!stats.failed,confirmButtonText:stats.failed?'Retry failed listings':'OK - View Tour Listings',cancelButtonText:'OK - View Tour Listings'
       };
       const show=window.Swal?.fire ? window.Swal.fire({...options,target:root,allowOutsideClick:false,allowEscapeKey:false}) : Promise.resolve({isConfirmed:ok || !stats.failed ? (alert(options.title+'\nPublished: '+stats.published),true) : confirm(options.title+'\nRetry failed listings?')});
       show.then(result=>{
          if(ok || !stats.failed || !result.isConfirmed){if(window.frameElement){window.parent.postMessage({type:'tour-bulk-complete'},location.origin)}else location.assign(toursUrl);return}
          finished=false;send('retry');
       });
       return;
    }
    if(stats.pending || stats.processing) timer=setTimeout(()=>send('tick'),stats.cooldown?10000:2500);
 }
 async function send(command){
    if(inFlight || (command==='start' && (running || uncertainStart || launch.disabled)))return;
    if(command==='retry')finished=false;
    const current=++revision;
    clearTimeout(timer);
    const data=command==='start'?new FormData(el('#bulkForm')):new FormData();
    inFlight=true;
    if(command==='recover')data.set('idempotency',idempotency);
    data.set('command',command);data.set('version',version);
    if(batch)data.set('batch',batch);
    if(command==='start'){data.set('idempotency',idempotency);running=true;uncertainStart=true;}
    update();
    if(['start','retry'].includes(command))data.set('publish','1');
    el('#bulkError').textContent='';el('#checkProgress').hidden=true;
    const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),110000);
    try{
       const res=await fetch(@json(route('admin.tour-bulk.process',$master)),{
          method:'POST',signal:controller.signal,headers:{Accept:'application/json','X-CSRF-TOKEN':@json(csrf_token())},body:data
       });
       const result=await res.json();
       if(!res.ok)throw Error(res.status>=500?'Server error. Check the log.':Object.values(result.errors||{}).flat().join(' ')||result.message);
       if(current!==revision)return;
       batch=result.batch||batch;version=result.version||version;
       inFlight=false;
       if(command==='start'||command==='recover')uncertainStart=false;
       render(result,command);
    }catch(error){
       if(current===revision){
          el('#bulkError').textContent=error.message+' Check progress or retry.';
          inFlight=false;running=!!batch;update();el('#checkProgress').hidden=false;
          if(batch && command==='tick')timer=setTimeout(()=>send('tick'),5000);
       }
    }finally{clearTimeout(timeout);inFlight=false;update()}
 }
 el('#checkProgress').onclick=()=>send(uncertainStart?'recover':'status');
 el('#bulkForm').onsubmit=e=>{e.preventDefault();if(!launch.disabled)send('start')};
 root.querySelectorAll('[data-command]').forEach(b=>b.onclick=()=>send(b.dataset.command));
 update();send('status');root.dataset.ready='yes';window.frameElement?.dispatchEvent(new Event('studio-ready'));
})();
</script>
@endsection
