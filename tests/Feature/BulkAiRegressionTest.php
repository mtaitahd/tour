<?php

namespace Tests\Feature;

use App\Models\{ManagerList, Setting, User};
use App\Services\{TourAudienceBatch, TourAudienceName, TourListWriter};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Cache, DB, Http, Schema};
use Tests\TestCase;

/** Isolated regression checks; intentionally no application/database reset. */
class BulkAiRegressionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:', 'cache.default'=>'array','session.driver'=>'array']);
        DB::purge('sqlite');
        foreach (['2014_10_12_000000_create_users_table.php','2026_08_30_000001_add_role_and_security_columns_to_users_table.php',
            '2026_02_11_061433_create_settings_table.php','2026_10_03_000001_create_manager_lists_table.php',
            '2026_12_04_100000_add_destination_ids_to_manager_lists_table.php','2026_12_04_120000_add_package_criteria_to_manager_lists_table.php',
            '2026_12_24_230000_create_tour_audience_jobs.php'] as $file) (require database_path('migrations/'.$file))->up();
        Schema::create('tour_packages', function (Blueprint $table) {
            $table->id(); $table->string('title'); $table->string('status'); $table->boolean('no_robots'); $table->integer('duration_days');
        });
        Schema::create('tour_categories', function (Blueprint $table) {$table->id(); $table->string('type');});
    }

    public function test_aliases_are_recognized_without_accepting_unrelated_names(): void
    {
        foreach (['British'=>'United Kingdom','Canadian'=>'Canada','American'=>'USA','Antiguan and Barbudan'=>'Antigua and Barbuda','Mexican'=>'Mexico','Côte d’Ivoire'=>'Ivory Coast','Türkiye'=>'Turkey','U.S.A.'=>'USA'] as $text=>$point) $this->assertTrue(TourAudienceName::matches('Safari for '.$text.' travellers',$point));
        $this->assertFalse(TourAudienceName::matches('Contact us for a safari','USA'));
        $this->assertFalse(TourAudienceName::matches('Canadian safari','USA'));
        $this->assertFalse(TourAudienceName::matches('Nigerian safari','Niger'));
        $this->assertFalse(TourAudienceName::matches('South Sudan safari','Sudan'));
        $this->assertFalse(TourAudienceName::matches('Papua New Guinea travellers','Guinea'));
        $this->assertFalse(TourAudienceName::matches('Contact us','us'));
        $this->assertSame(TourAudienceName::canonical('United States'),TourAudienceName::canonical('USA'));
        $this->assertFalse(TourAudienceName::isAudienceContext('Tanzania Northern Circuit Private Wildlife Safari Tours','Tanzania'));
        $this->assertTrue(TourAudienceName::isAudienceContext('Safari for travellers from Moshi','Moshi'));
        $this->assertTrue(TourAudienceName::isAudienceContext('Canadian travellers choose Tanzania','Canada'));
    }

    public function test_picker_editor_and_master_approval_routes(): void
    {
        $user=User::factory()->superAdmin()->create();
        $this->actingAs($user);
        Setting::set('starting_points',json_encode(['Canada','USA']));
        DB::table('tour_packages')->insert(['title'=>'Sample tour','status'=>'published','no_robots'=>false,'duration_days'=>3]);
        $this->get(route('admin.tour-ai.index'))->assertOk()->assertSee('id="answer"',false)->assertSee('Question ');
        $data=['title'=>'Approved master','slug'=>'approved-master','content_type'=>'tours','duration_days'=>3,'faqs'=>[], 'caption'=>'Three day safari','introduction'=>'Sample introduction','meta_title'=>'Approved safari','meta_description'=>'Sample meta description','meta_keywords'=>'safari, tours','status'=>'draft'];
        $saved=$this->withSession(['tour_ai_review'=>['token'=>'approved-token','user'=>$user->id,'data'=>$data]])
            ->postJson(route('admin.tour-ai.save'),['token'=>'approved-token','status'=>'published','approved'=>1])->assertOk();
        $master=ManagerList::findOrFail($saved->json('id'));
        $this->assertTrue($master->is_new);
        $this->assertSame('published',$master->status);
        $this->postJson(route('admin.tour-ai.save'),['token'=>'approved-token','status'=>'published','approved'=>1])->assertOk()->assertJsonPath('id',$master->id);
        $this->assertSame(1,ManagerList::count());
        $this->getJson(route('admin.tour-bulk.config',$master))->assertOk()->assertJsonPath('matches',1)->assertJsonPath('points.0','Canada');
        $this->getJson(route('admin.manager-lists.tours',['masters'=>1,'q'=>'Approved']))->assertOk()->assertJsonPath('items.0.title','Approved master');
        $request=\Illuminate\Http\Request::create('http://localhost/tour/admin/manager-lists/tours','GET',[],[],[],['SCRIPT_NAME'=>'/tour/index.php','SCRIPT_FILENAME'=>'C:/xampp/htdocs/tour/index.php']);
        app('url')->setRequest($request);
        $this->assertStringContainsString('/tour/admin/tour-ai',route('admin.tour-ai.index'));
        $this->assertSame('/admin/tour-ai',route('admin.tour-ai.index',[],false));
    }

    public function test_revision_recovers_duplicate_title_and_preserves_five_complete_faqs(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        Setting::set('tour_ai_secret',encrypt('test-only'));
        $faqs=collect(range(1,5))->map(fn($i)=>['question'=>'Safari planning question '.$i.'?', 'answer'=>'Useful planning answer '.$i.'.'])->all();
        $old=['title'=>'Tanzania Northern Circuit Private Wildlife Safari Tours','slug'=>'tanzania-northern-circuit','caption'=>'Northern Circuit safari tours','introduction'=>'Explore the northern parks.','meta_title'=>'Northern Circuit trips','meta_description'=>'Compare private safari trips','meta_keywords'=>'northern circuit safari','faqs'=>$faqs];
        ManagerList::create($old+['content_type'=>'tours','status'=>'draft','duration_days'=>3]);
        // Include an older draft, beyond the recent title sample.
        for($i=1;$i<=26;$i++) ManagerList::create(['title'=>'Other listing '.$i,'slug'=>'other-'.$i,'content_type'=>'tours','status'=>'published']);
        $new=['title'=>'Private Tanzania Safaris Across the Northern Parks','slug'=>'private-tanzania-northern-parks','caption'=>'Explore Tanzania on a private safari','introduction'=>'Choose a privately guided trip through the northern parks.','meta_title'=>'Private Northern Tanzania Safari Guide','meta_description'=>'Plan a wildlife journey with private tour options.','meta_keywords'=>'private Tanzania tours, northern wildlife','faqs'=>$faqs];
        $writer=\Mockery::mock(TourListWriter::class)->makePartial();
        $writer->shouldReceive('packageContext')->andReturnUsing(fn($data)=>['previous'=>array_intersect_key($data,TourListWriter::FIELDS+['faqs'=>true])]);
        $this->app->instance(TourListWriter::class,$writer);
        Http::preventStrayRequests();
        $response=fn($copy)=>['status'=>'completed','output'=>[['type'=>'message','content'=>[['type'=>'output_text','text'=>json_encode(['action'=>'generate']+$copy)]]]]];
        $empty=array_fill_keys(array_keys(TourListWriter::FIELDS),'')+['faqs'=>[]];
        Http::fakeSequence('https://api.openai.com/v1/responses')->push($response($empty))->push($response($old))->push($response($new));
        $url=route('admin.tour-ai.generate');
        $input=['stage'=>'revise','brief'=>'Tanzania Northern Circuit Private Wildlife Safari Tours','changes'=>'give me another tittle','position'=>1,'total'=>1,'faq_count'=>5,'duration_days'=>3]+$old;
        $this->postJson($url,$input)->assertUnprocessable()->assertJsonValidationErrors('ai');
        $this->postJson($url,$input)->assertOk()->assertJsonPath('title',$new['title'])->assertJsonPath('meta_description',$new['meta_description'])->assertJsonCount(5,'faqs');
        Http::assertSentCount(3);
        Http::assertSent(function($request) use($old){
            $context=json_decode($request['input'],true);
            return isset($context['duplicate_fields']['title'],$context['duplicate_fields']['meta_description']) && $context['duplicate_fields']['title']===$old['title'];
        });
        Http::assertSent(function($request){
            $schema=$request['text']['format']['schema']['properties'];
            return $schema['action']['enum']===['generate'] && $schema['faqs']['minItems']===5 && $schema['faqs']['maxItems']===5;
        });
        $this->assertSame(27,ManagerList::count());
        $this->assertSame($old['title'],ManagerList::where('slug',$old['slug'])->value('title'));
    }

    public function test_new_batch_quantity_and_idempotency(): void
    {
        $user=User::factory()->superAdmin()->create();$this->actingAs($user);
        Setting::set('tour_ai_secret',encrypt('test-only'));
        Setting::set('starting_points',json_encode(['Canada','USA']));
        DB::table('tour_packages')->insert(['title'=>'Sample tour','status'=>'published','no_robots'=>false,'duration_days'=>3]);
        $master=ManagerList::create(['title'=>'Three day safari','slug'=>'master','content_type'=>'tours','status'=>'published','duration_days'=>3,'faqs'=>[]])->refresh();
        $writer=\Mockery::mock(TourListWriter::class)->makePartial();
        $writer->shouldReceive('packageContext')->andReturn(['previous'=>[]]);
        $writer->shouldReceive('write')->times(5)->andReturnUsing(function($context){
            static $i=0; $i++; $name=$context['audience'];
            return ['action'=>'generate','title'=>'Safari '.$i.' for '.$name,'slug'=>'safari-'.$i,'caption'=>$name.' safari '.$i,'introduction'=>'Travel advice for '.$name.' visitors '.$i,'meta_title'=>$name.' trips '.$i,'meta_description'=>'Explore safari '.$i.' for '.$name,'meta_keywords'=>$name.', safari '.$i,'faqs'=>[]];
        });
        $this->app->instance(TourListWriter::class,$writer);
        $batchService=app(TourAudienceBatch::class);$batchService->ensureSchema();$master->refresh();
        $url=route('admin.tour-bulk.process',$master);
        $input=['command'=>'start','version'=>$batchService->version($master),'quantity'=>5,'points'=>['Canada','USA'],'idempotency'=>'new-batch','publish'=>1];
        $this->postJson($url,array_replace($input,['quantity'=>1]))->assertUnprocessable();
        $this->assertSame(0,DB::table('tour_audience_jobs')->count());
        $result=$this->postJson($url,$input)->assertOk()->assertJsonPath('stats.requested',5)->assertJsonCount(5,'jobs');
        $this->postJson($url,$input)->assertOk()->assertJsonPath('batch',$result->json('batch'))->assertJsonCount(5,'jobs');
        $this->assertSame(5,DB::table('tour_audience_jobs')->count());
        $this->assertSame(1,ManagerList::count());
        $batch=$result->json('batch');
        $recover=['command'=>'recover','idempotency'=>'new-batch','version'=>$input['version']];
        $this->postJson($url,$recover)->assertOk()->assertJsonPath('batch',$batch)->assertJsonPath('stats.requested',5);
        $this->postJson($url,array_replace($recover,['idempotency'=>'never-started']))->assertOk()->assertJsonPath('batch',null)->assertJsonPath('stats.requested',0);
        $this->postJson($url,array_replace($input,['quantity'=>4]))->assertUnprocessable();
        $this->postJson($url,array_replace($input,['idempotency'=>'duplicate-active']))->assertUnprocessable();
        $this->getJson(route('admin.tour-bulk.config',$master))->assertOk()->assertJsonPath('active_batch',$batch);
        $this->actingAs(User::factory()->superAdmin()->create());
        $this->postJson($url,['command'=>'status','batch'=>$batch])->assertNotFound();
        $this->actingAs($user);
        $this->postJson($url,['command'=>'pause','batch'=>$batch])->assertOk()->assertJsonPath('stats.paused',5);
        $this->postJson($url,['command'=>'tick','batch'=>$batch])->assertOk()->assertJsonPath('stats.paused',5);
        $this->postJson($url,['command'=>'resume','batch'=>$batch])->assertOk()->assertJsonPath('stats.pending',5);
        Cache::put('tour-writer:'.$user->id.':pause',true,60);
        $this->postJson($url,['command'=>'tick','batch'=>$batch])->assertOk()->assertJsonPath('stats.cooldown',true)->assertJsonPath('stats.pending',5)->assertJsonPath('stats.failed',0);
        Cache::forget('tour-writer:'.$user->id.':pause');
        for($i=0;$i<5;$i++) $this->postJson($url,['command'=>'tick','batch'=>$batch])->assertOk();
        $this->postJson($url,['command'=>'status','batch'=>$batch])->assertOk()->assertJsonPath('stats.requested',5)->assertJsonPath('stats.created',5)->assertJsonPath('stats.published',5)->assertJsonPath('stats.failed',0)->assertJsonPath('stats.complete',true);
        $this->assertSame(5,ManagerList::where('status','published')->where('is_new',true)->count());
        $this->assertSame(6,ManagerList::count());
        $view=app(\App\Http\Controllers\Admin\ManagerListController::class)->tours(request());
        $rows=$view->getData()['lists']->items();
        $this->assertCount(6,$rows);
        $this->assertSame($master->id,$rows[5]->id);
        foreach(array_slice($rows,0,5) as $row){$this->assertTrue($row->is_new);$this->assertSame('published',$row->status);}
        $rows[0]->update(['status'=>'draft']);
        $this->postJson($url,['command'=>'status','batch'=>$batch])->assertOk()->assertJsonPath('stats.created',5)->assertJsonPath('stats.published',4)->assertJsonPath('stats.unavailable',1)->assertJsonPath('stats.failed',0);
    }

    public function test_writer_response_and_quota_are_handled_without_real_api(): void
    {
        Http::preventStrayRequests();
        Setting::set('tour_ai_secret',encrypt('test-only'));
        $writer=app(TourListWriter::class);
        $data=['action'=>'generate','title'=>'Canadian safari','slug'=>'canadian-safari','caption'=>'Canada safari','introduction'=>'Tours for Canadians','meta_title'=>'Canada safari guide','meta_description'=>'Travel from Canada','meta_keywords'=>'Canada safaris','faqs'=>[]];
        Http::fakeSequence('https://api.openai.com/v1/responses')->push(['status'=>'completed','output'=>[['type'=>'message','content'=>[['type'=>'other'],['type'=>'output_text','text'=>json_encode($data)]]]]])->push(['error'=>['code'=>'insufficient_quota']],429);
        $context=['stage'=>'audience','faq_count'=>0,'audience'=>'Canada'];
        $this->assertSame($data,$writer->write($context,true,1));
        try{$writer->write($context,true,1);$this->fail('Quota should fail.');}
        catch(\Illuminate\Validation\ValidationException $e){$this->assertStringContainsString('billing quota',$e->errors()['ai'][0]);}
        $this->assertFalse(Cache::has('tour-writer:1:pause'));
        Http::assertSentCount(2);
    }

    public function test_six_requested_listings_auto_retry_only_the_failed_slot(): void
    {
        $user=User::factory()->superAdmin()->create();$this->actingAs($user);
        Setting::set('tour_ai_secret',encrypt('test-only'));
        Setting::set('starting_points',json_encode(['Canada']));
        DB::table('tour_packages')->insert(['title'=>'Sample tour','status'=>'published','no_robots'=>false,'duration_days'=>3]);
        $master=ManagerList::create(['title'=>'Three day safari','slug'=>'master','content_type'=>'tours','status'=>'published','duration_days'=>3,'faqs'=>[]]);
        $writer=\Mockery::mock(TourListWriter::class)->makePartial();
        $writer->shouldReceive('packageContext')->andReturn(['previous'=>[]]);
        $calls=[];
        $writer->shouldReceive('write')->times(7)->andReturnUsing(function($context) use (&$calls){
            $slot=$context['slot'];$calls[]=$slot;
            $i=$slot===6 && !isset($context['previous_error'])?5:$slot;
            return ['action'=>'generate','title'=>'Canada safari '.$i,'slug'=>'canada-'.$i,'caption'=>'Canada planning '.$i,'introduction'=>'Canada visitor advice '.$i,'meta_title'=>'Canada guide '.$i,'meta_description'=>'Canada travel '.$i,'meta_keywords'=>'Canada, safari '.$i,'faqs'=>[]];
        });
        $this->app->instance(TourListWriter::class,$writer);
        $service=app(TourAudienceBatch::class);$service->ensureSchema();$master->refresh();
        $url=route('admin.tour-bulk.process',$master);
        $batch=$this->postJson($url,['command'=>'start','version'=>$service->version($master),'quantity'=>6,'points'=>['Canada'],'idempotency'=>'six-test','publish'=>1])->assertOk()->assertJsonPath('stats.requested',6)->json('batch');
        for($i=0;$i<5;$i++) $this->postJson($url,['command'=>'tick','batch'=>$batch])->assertOk();
        $this->postJson($url,['command'=>'tick','batch'=>$batch])->assertOk()->assertJsonPath('stats.created',5)->assertJsonPath('stats.pending',1)->assertJsonPath('stats.failed',0)->assertJsonPath('stats.complete',false)->assertJsonPath('jobs.5.retry_count',1);
        $this->postJson($url,['command'=>'tick','batch'=>$batch])->assertOk()->assertJsonPath('stats.created',6)->assertJsonPath('stats.published',6)->assertJsonPath('stats.failed',0)->assertJsonPath('stats.complete',true);
        $this->assertSame([1,2,3,4,5,6,6],$calls);
        $this->assertSame(6,ManagerList::where('is_new',true)->count());
        $this->assertSame(7,ManagerList::count());
    }

    public function test_legacy_failed_jobs_are_recovered_and_only_four_retried(): void
    {
        $user = User::factory()->superAdmin()->create();
        $this->actingAs($user);
        Setting::set('tour_ai_secret', encrypt('test-only'));
        Setting::set('starting_points', json_encode(['Mexico','Antigua and Barbuda','United Kingdom','Canada','USA']));
        $master=ManagerList::create(['title'=>'Three day safari','slug'=>'master','content_type'=>'tours','status'=>'published','duration_days'=>3,'faqs'=>[]])->refresh();
        $mexico=ManagerList::create(['title'=>'Mexico safari','slug'=>'mexico-safari','content_type'=>'tours','status'=>'published','duration_days'=>3]);
        DB::table('tour_packages')->insert(['title'=>'Example safari','status'=>'published','no_robots'=>false,'duration_days'=>3]);
        foreach (['Mexico','Antigua and Barbuda','United Kingdom','Canada','USA'] as $point) DB::table('tour_audience_jobs')->insert(['master_id'=>$master->id,'user_id'=>$user->id,'point'=>$point,'point_key'=>hash('sha256',$point),'version'=>str_repeat('a',64),'state'=>$point==='Mexico'?'published':'failed','listing_id'=>$point==='Mexico'?$mexico->id:null,'created_at'=>now(),'updated_at'=>now()]);
        $writer=\Mockery::mock(TourListWriter::class)->makePartial();
        $writer->shouldReceive('packageContext')->andReturn(['previous'=>[]]);
        $writer->shouldReceive('write')->times(4)->andReturnUsing(function($context){
            $name=match($context['audience']){'Antigua and Barbuda'=>'Antiguan and Barbudan','United Kingdom'=>'British','Canada'=>'Canadian','USA'=>'American'};
            return ['action'=>'generate','title'=>'Safari for '.$name,'slug'=>strtolower(str_replace(' ','-',$name)).'-safari','caption'=>$name.' safari planning','introduction'=>'Travel advice for '.$name.' visitors','meta_title'=>$name.' trips','meta_description'=>'Explore safaris for '.$name,'meta_keywords'=>$name.', safaris','faqs'=>[]];
        });
        $this->app->instance(TourListWriter::class,$writer);
        $service=app(TourAudienceBatch::class);
        $batch=$service->latestBatch($master->id,$user->id);
        $this->assertNotNull($batch);
        $master->refresh();
        $url=route('admin.tour-bulk.process',$master);
        $this->postJson($url,['command'=>'status'])->assertOk()->assertJsonPath('stats.created',1)->assertJsonPath('stats.failed',4);
        $this->postJson($url,['command'=>'retry','batch'=>$batch,'version'=>$service->version($master),'publish'=>1])->assertOk()->assertJsonPath('stats.remaining',4);
        for($i=0;$i<4;$i++) $this->postJson($url,['command'=>'tick','batch'=>$batch])->assertOk();
        $this->postJson($url,['command'=>'status','batch'=>$batch])->assertOk()->assertJsonPath('stats.published',5)->assertJsonPath('stats.failed',0)->assertJsonPath('stats.complete',true);
        $this->assertSame(1,ManagerList::where('slug','mexico-safari')->count());
        $this->assertSame(4,ManagerList::where('is_new',true)->count());
        $this->assertSame(6,ManagerList::count());
    }
}

