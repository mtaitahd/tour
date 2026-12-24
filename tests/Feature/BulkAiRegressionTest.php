<?php

namespace Tests\Feature;

use App\Models\{ManagerList, Setting, User};
use App\Services\{TourAudienceBatch, TourAudienceName, TourListWriter};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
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
        $this->getJson(route('admin.tour-bulk.config',$master))->assertOk()->assertJsonPath('matches',1)->assertJsonPath('points.0','Canada');
        $this->getJson(route('admin.manager-lists.tours',['masters'=>1,'q'=>'Approved']))->assertOk()->assertJsonPath('items.0.title','Approved master');
        $request=\Illuminate\Http\Request::create('http://localhost/tour/admin/manager-lists/tours','GET',[],[],[],['SCRIPT_NAME'=>'/tour/index.php','SCRIPT_FILENAME'=>'C:/xampp/htdocs/tour/index.php']);
        app('url')->setRequest($request);
        $this->assertStringContainsString('/tour/admin/tour-ai',route('admin.tour-ai.index'));
        $this->assertSame('/admin/tour-ai',route('admin.tour-ai.index',[],false));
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
        $result=$this->postJson($url,$input)->assertOk()->assertJsonPath('stats.requested',5)->assertJsonCount(5,'jobs');
        $this->postJson($url,$input)->assertOk()->assertJsonPath('batch',$result->json('batch'))->assertJsonCount(5,'jobs');
        $this->assertSame(5,DB::table('tour_audience_jobs')->count());
        $this->assertSame(1,ManagerList::count());
        $batch=$result->json('batch');
        for($i=0;$i<5;$i++) $this->postJson($url,['command'=>'tick','batch'=>$batch])->assertOk();
        $this->postJson($url,['command'=>'status','batch'=>$batch])->assertOk()->assertJsonPath('stats.requested',5)->assertJsonPath('stats.created',5)->assertJsonPath('stats.published',5)->assertJsonPath('stats.failed',0)->assertJsonPath('stats.complete',true);
        $this->assertSame(5,ManagerList::where('status','published')->where('is_new',true)->count());
        $this->assertSame(6,ManagerList::count());
        $view=app(\App\Http\Controllers\Admin\ManagerListController::class)->tours(request());
        $rows=$view->getData()['lists']->items();
        $this->assertCount(6,$rows);
        $this->assertSame($master->id,$rows[5]->id);
        foreach(array_slice($rows,0,5) as $row){$this->assertTrue($row->is_new);$this->assertSame('published',$row->status);}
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

