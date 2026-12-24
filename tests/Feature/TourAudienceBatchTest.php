<?php

namespace Tests\Feature;

use App\Models\{ManagerList, Setting, TourPackage, User};
use App\Services\TourAudienceBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TourAudienceBatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_quantity_and_audience_do_not_change_package_scope(): void
    {
        Http::preventStrayRequests();
        $this->actingAs(User::factory()->superAdmin()->create());
        Setting::set('tour_ai_secret',encrypt('test-only-key'));
        Setting::set('starting_points',json_encode(['Moshi','Canada','Germany']));
        TourPackage::create(['title'=>'Serengeti safari','slug'=>'serengeti-test','duration_days'=>3,
            'pricing_source'=>'none','status'=>'published','no_robots'=>false,'starting_point'=>'Arusha']);
        $master=ManagerList::create(['content_type'=>'tours','status'=>'published','duration_days'=>3,
            'title'=>'Safari for travellers from Moshi','slug'=>'moshi-safari','caption'=>'Moshi safari','faqs'=>[]])->refresh();
        $url=route('admin.tour-bulk.process',$master);
        $data=['command'=>'start','version'=>app(TourAudienceBatch::class)->version($master),
            'quantity'=>1,'points'=>['Canada'],'publish'=>1];
        $this->postJson($url,['quantity'=>2]+$data)->assertUnprocessable();
        $this->postJson($url,['points'=>['Moshi']]+$data)->assertUnprocessable();
        $this->postJson($url,$data)->assertOk()->assertJsonCount(1,'jobs');
        $this->postJson($url,$data)->assertUnprocessable();
        $this->postJson($url,['command'=>'pause'])->assertJsonPath('jobs.0.state','paused');
        $this->postJson($url,['command'=>'resume'])->assertJsonPath('jobs.0.state','pending');
        Http::assertNothingSent();
        $copy=['action'=>'generate','reply'=>'','title'=>'Safari from Canada','slug'=>'canada-safari',
            'caption'=>'Canada to Serengeti','introduction'=>'For guests from Canada.',
            'meta_title'=>'Canada safari planning','meta_description'=>'Plan from Canada.',
            'meta_keywords'=>'Canada, Serengeti','faqs'=>[]];
        Http::fakeSequence()->push(['status'=>'completed','output'=>[['type'=>'message','content'=>[['text'=>json_encode($copy)]]]]]);
        $this->postJson($url,['command'=>'tick'])->assertJsonPath('jobs.0.state','published');
        $listing=ManagerList::where('slug','canada-safari')->firstOrFail();
        $this->assertSame('published',$listing->status);
        $this->assertSame($master->scopedTours()->pluck('id')->all(),$listing->scopedTours()->pluck('id')->all());
        Http::assertSentCount(1);
    }
}
