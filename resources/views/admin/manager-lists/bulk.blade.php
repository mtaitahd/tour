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
   <label for="quantity" class="h5">1. How many new listings do you want?</label>
   <input type="number" min="1" max="{{ count($points) }}" required inputmode="numeric" id="quantity" name="quantity" class="form-control my-2" style="max-width:320px" placeholder="Enter a number">
   <p class="small text-muted">{{ count($points) }} available Starting Points. Locations already used for this master are excluded.</p>
   <h2 class="h5 mt-4">2. Choose one Starting Point per new listing</h2>
   <p>The number of locations can exceed the number of packages. Locations identify readers, not tour departures.</p>
   <div id="selection" class="fw-bold mb-2" role="status"></div>
   <div class="d-flex flex-wrap gap-2 mb-3">
    <input id="searchPoints" class="form-control flex-grow-1" style="max-width:350px" placeholder="Search locations" aria-label="Search locations">
    <button id="pick" type="button" class="btn btn-outline-primary">Select remaining</button>
    <button id="clearPoints" type="button" class="btn btn-outline-secondary">Clear</button>
   </div>
   <div class="points">
    @forelse($points as $point)
     <label class="point"><input class="form-check-input me-1" type="checkbox" name="points[]" value="{{ $point }}"> {{ $point }}</label>
    @empty
     <span>No unused locations. Check Starting Points in Settings or review existing jobs below.</span>
    @endforelse
   </div>
   <p id="chosen" class="small my-3"></p>
   <p>Selected pages will go live automatically after validation. OpenAI charges apply for each generation. Keep this page open for continuous processing unless the Laravel scheduler runs on your server.</p>

   <button id="launch" type="submit" class="btn btn-success" disabled>Generate and publish</button>
  </fieldset>
 </form>
 <p id="bulkError" role="alert" class="text-danger"></p>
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
 const matches=@json($matches), version=@json($version);
 let timer, running=false, revision=0;
 function update(){
    const n=qty.valueAsNumber, valid=qty.checkValidity(), selected=boxes.filter(b=>b.checked).length;
    boxes.forEach(b=>b.disabled=valid && !b.checked && selected>=n);
    el('#pick').disabled=!valid || selected>=n;
    el('#pick').textContent=n===boxes.length?'Select all':'Select remaining';
    el('#selection').textContent=!boxes.length?'No unused Starting Points available.'
      :!valid?selected+' selected. Enter a page count from 1 to '+boxes.length+'.'
      :selected<n?selected+' of '+n+' selected. Choose '+(n-selected)+' more.'
      :selected>n?'Uncheck '+(selected-n)+' locations or increase the page count.'
      :n+' of '+n+' selected. '+(matches?'All pages share the master packages.':'Fix the master criteria before publishing.');
    el('#chosen').textContent=boxes.filter(b=>b.checked).map(b=>b.value).join(' / ');
    launch.disabled=!matches || !valid || selected!==n || running;
    launch.textContent=valid?'Generate and publish '+n+' new listings':'Generate and publish';
 }
 el('#searchPoints').oninput=e=>boxes.forEach(b=>b.parentElement.hidden=!b.value.toLowerCase().includes(e.target.value.toLowerCase().trim()));
 el('#pick').onclick=()=>{
    let remaining=qty.valueAsNumber-boxes.filter(b=>b.checked).length;
    for(const b of boxes) if(!b.checked && !b.parentElement.hidden && remaining>0){b.checked=true;remaining--}
    update();
 };
 el('#clearPoints').onclick=()=>{boxes.forEach(b=>b.checked=false);update()};
 el('#bulkForm').oninput=update;
 el('#bulkForm').onchange=update;
 function render(jobs){
    if(!jobs.length)return;
    el('#jobs').hidden=false;
    const counts={published:0,pending:0,processing:0,paused:0,failed:0};
    const rows=document.createDocumentFragment();
    for(const job of jobs){
       counts[job.state]++;
       const tr=document.createElement('tr');
       for(const value of [job.point,job.state,job.error||'']){
          const td=document.createElement('td');td.textContent=value;tr.append(td);
       }
       rows.append(tr);
    }
    el('tbody').replaceChildren(rows);
    el('progress').max=jobs.length;el('progress').value=counts.published+counts.failed;
    el('progress').style.accentColor=counts.failed?'#b42318':'#158554';
    el('#summary').textContent=Object.entries(counts).map(([key,n])=>n+' '+key).join(' / ');
    el('[data-command="pause"]').hidden=!counts.pending;
    el('[data-command="resume"]').hidden=!counts.paused;
    el('[data-command="retry"]').hidden=!counts.failed;
    running=!!(counts.pending || counts.processing || counts.paused);
    el('#bulkForm').hidden=running;
    update();
    if(counts.pending || counts.processing) timer=setTimeout(()=>send('tick'),5500);
 }
 async function send(command){
    const current=++revision;
    clearTimeout(timer);
    const data=command==='start'?new FormData(el('#bulkForm')):new FormData();
    data.set('command',command);data.set('version',version);
    if(['start','retry'].includes(command))data.set('publish','1');
    el('#bulkError').textContent='';
    if(command==='start')el('#bulkFields').disabled=true;
    try{
       const res=await fetch(@json(route('admin.tour-bulk.process',$master)),{
          method:'POST',headers:{Accept:'application/json','X-CSRF-TOKEN':@json(csrf_token())},body:data
       });
       const result=await res.json();
       if(!res.ok)throw Error(res.status>=500?'Server error. Check the log.':Object.values(result.errors||{}).flat().join(' ')||result.message);
       if(current!==revision)return;
       if(command==='start'){
          location.reload();return;
       }
       render(result.jobs);
    }catch(error){
       if(current===revision)el('#bulkError').textContent=error.message+' Reload to check progress.';
    }finally{
       el('#bulkFields').disabled=false;
    }
 }
 el('#bulkForm').onsubmit=e=>{e.preventDefault();if(!launch.disabled)send('start')};
 root.querySelectorAll('[data-command]').forEach(b=>b.onclick=()=>send(b.dataset.command));
 update();send('status');
})();
</script>
@endsection
