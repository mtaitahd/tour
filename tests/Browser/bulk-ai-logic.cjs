const {test}=require('node:test');
const assert=require('node:assert/strict'), fs=require('node:fs'), vm=require('node:vm');
const base='resources/views/admin/manager-lists/';
const source=fs.readFileSync(base+'ai.blade.php','utf8');
function extract(a,b){const start=source.indexOf(a),end=source.indexOf(b,start+a.length);assert.ok(start>=0&&end>start);return source.slice(start,end)}
function stripJson(body){let out='';for(let i=0;i<body.length;){if(!body.startsWith('@json(',i)){out+=body[i++];continue}let d=1,j=i+6;for(;j<body.length&&d;j++){if(body[j]==='(')d++;if(body[j]===')')d--}assert.equal(d,0);out+='null';i=j}return out}
test('all inline scripts parse',()=>{
    for(const n of ['index','ai','bulk']){
        const src=fs.readFileSync(base+n+'.blade.php','utf8').replace("@include('admin.manager-lists.match-check')",fs.readFileSync(base+'match-check.blade.php','utf8')).replace("@include('admin.partials.tinymce-notepad')",'{}');
        for(const [,script] of src.matchAll(/<script(?:\s[^>]*)?>([\s\S]*?)<\/script>/g))assert.doesNotThrow(()=>new vm.Script(stripJson(script)),n);
    }
});
test('revision rejects incomplete AI output without discarding the previous draft',async()=>{
    const copy={title:'Original title',slug:'original',caption:'Heading',introduction:'Intro',meta_title:'SEO title',meta_description:'Description',meta_keywords:'safari',faqs:Array.from({length:5},(_,i)=>({question:'Question '+i,answer:'Answer '+i}))};
    const ctx=vm.createContext({draft:copy,count:5,token:'old',urls:{generate:'/generate'},payload(){},el(){return {}},ready(){},async post(){return {title:'',faqs:[]}}});
    vm.runInContext(extract(' async function generate(',' function ready('),ctx);
    assert.equal(ctx.completeDraft(copy,5),true);
    assert.equal(ctx.completeDraft({...copy,faqs:[]},5),false);
    await assert.rejects(ctx.generate('revise','another title'),/previous draft is unchanged/);
    assert.equal(ctx.draft,copy);
    assert.equal(ctx.token,'old');
});
test('recover old master links safely',()=>{
    const ctx=vm.createContext({URL,location:{href:'http://localhost/tour/admin/tour-ai',origin:'http://localhost'}});
    vm.runInContext(extract(' function publishedMaster(',' function addLink('),ctx);
    assert.equal(ctx.publishedMaster({status:'published',bulk_url:'/tour/admin/tour-ai/bulk/42'}).id,42);
    assert.equal(ctx.publishedMaster({status:'published',url:'/tour/admin/manager-lists/43/preview'}).id,43);
    assert.equal(ctx.publishedMaster({status:'published',url:'https://other.example/admin/manager-lists/43/preview'}),null);
});
test('success uses actual published count; missing records are not retried',async()=>{
    const calls=[],options=[];
    const ctx=vm.createContext({location:{origin:'http://localhost'},popup:true,window:{parent:{postMessage:m=>calls.push(m.type)}},bulk:{},clearTimeout(){},updateBulk(){},remember(){},retryBulk(){calls.push('retry')},bulkSwal:o=>{options.push(o);return Promise.resolve({isConfirmed:true})}});
    vm.runInContext(extract('  function leaveBulk(','  async function bulkPost('),ctx);
    ctx.finishBulk({requested:5,created:5,published:5,failed:0});await Promise.resolve();
    assert.equal(options[0].icon,'success');assert.match(options[0].html,/Total: 5 tour listings/);assert.deepEqual(calls,['tour-bulk-complete']);
    calls.length=0;ctx.finishBulk({requested:5,created:5,published:4,failed:0});await Promise.resolve();
    assert.equal(options[1].showCancelButton,false);assert.deepEqual(calls,['tour-bulk-complete']);
    calls.length=0;ctx.finishBulk({requested:5,created:4,published:4,failed:1});await Promise.resolve();
    assert.equal(options[2].icon,'warning');assert.deepEqual(calls,['retry']);
});
test('unknown start recovers exact request rather than latest batch',async()=>{
    const els=new Map(),requests=[];const el=id=>{if(!els.has(id))els.set(id,{});return els.get(id)};
    const ctx=vm.createContext({FormData,el,clearTimeout(){},setTimeout(){return 1},updateBulk(){},remember(){},finishBulk(){assert.fail('Empty recovery must not show success')},bulk:{running:false,uncertain:true,batch:null,requestVersion:'original-version',version:'current-version',idempotency:'unique-key'},async bulkPost(data){requests.push(Object.fromEntries(data));return {batch:null,version:'current-version',stats:{requested:0},jobs:[]}}});
    vm.runInContext(extract('  async function pollBulk(','  async function retryBulk('),ctx);await ctx.pollBulk(true);
    assert.deepEqual(requests,[{command:'recover',version:'original-version',idempotency:'unique-key'}]);
    assert.equal(ctx.bulk.uncertain,false);assert.equal(ctx.bulk.batch,null);assert.equal(ctx.bulk.running,false);
});
