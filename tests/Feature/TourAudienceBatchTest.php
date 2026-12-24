<?php

namespace Tests\Feature;

use App\Models\{ManagerList, Setting, TourPackage, User};
use App\Services\TourAudienceBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class TourAudienceBatchTest extends TestCase
{
    use RefreshDatabase;

    private function seedMaster(array $points = ['Moshi','Canada','Germany','Kenya']): array
    {
        Http::preventStrayRequests();
        $this->actingAs(User::factory()->superAdmin()->create());
        Setting::set('tour_ai_secret', encrypt('test-only-key'));
        Setting::set('starting_points', json_encode($points));
        TourPackage::create(['title'=>'Serengeti safari','slug'=>'serengeti-test','duration_days'=>3,
            'pricing_source'=>'none','status'=>'published','no_robots'=>false,'starting_point'=>'Arusha']);
        $master = ManagerList::create(['content_type'=>'tours','status'=>'published','duration_days'=>3,
            'title'=>'Safari for travellers from Moshi','slug'=>'moshi-safari','caption'=>'Moshi safari','faqs'=>[]])->refresh();
        return [$master, route('admin.tour-bulk.process', $master), app(TourAudienceBatch::class)->version($master)];
    }

    private function fakeCopy(string $audience, int $slot): array
    {
        return ['action'=>'generate','reply'=>'',
            'title'=>'Safari for '.$audience.' '.$slot,
            'slug'=>Str::slug('safari-'.$audience.'-'.$slot),
            'caption'=>$audience.' safari '.$slot,
            'introduction'=>'Practical planning advice for '.$audience.' travellers '.$slot.'.',
            'meta_title'=>$audience.' safari planning '.$slot,
            'meta_description'=>'Plan your safari from '.$audience.' '.$slot.'.',
            'meta_keywords'=>$audience.', safari, '.$slot,
            'faqs'=>[]];
    }

    private function pushCopies(array $audiences): void
    {
        $sequence = Http::fakeSequence();
        foreach ($audiences as $slot => $audience) {
            $sequence->push(['status'=>'completed','output'=>[['type'=>'message','content'=>[['text'=>json_encode($this->fakeCopy($audience, $slot + 1))]]]]]);
        }
    }

    public function test_custom_quantity_and_audience_do_not_change_package_scope(): void
    {
        [$master,$url,$version] = $this->seedMaster();
        $data = ['command'=>'start','version'=>$version,'quantity'=>1,'points'=>['Canada'],'publish'=>1,'idempotency'=>'one'];
        $this->postJson($url, ['points'=>['Moshi']]+$data)->assertUnprocessable();
        $this->postJson($url, ['quantity'=>0]+$data)->assertUnprocessable();
        $first = $this->postJson($url, $data)->assertOk()->assertJsonPath('stats.requested',1);
        $this->postJson($url, $data)->assertOk()->assertJsonPath('batch',$first->json('batch'))->assertJsonCount(1,'jobs');
        $this->postJson($url, ['command'=>'pause'])->assertJsonPath('jobs.0.state','paused');
        $this->postJson($url, ['command'=>'resume'])->assertJsonPath('jobs.0.state','pending');
        Http::assertNothingSent();
        $this->pushCopies(['Canada']);
        $this->postJson($url, ['command'=>'tick'])->assertJsonPath('jobs.0.state','published')
            ->assertJsonPath('stats.created',1)->assertJsonPath('stats.complete',true);
        $listing = ManagerList::where('slug','safari-canada-1')->firstOrFail();
        $this->assertSame('published',$listing->status);
        $this->assertTrue($listing->is_new);
        $this->assertSame($master->scopedTours()->pluck('id')->all(),$listing->scopedTours()->pluck('id')->all());
        $this->get(route('manager-lists.show',$listing->slug))->assertOk();
        Http::assertSentCount(1);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('quantityProvider')]
    public function test_bulk_quantities_with_multiple_starting_points(int $quantity): void
    {
        [$master,$url,$version] = $this->seedMaster();
        $points = ['Canada','Germany','Kenya'];
        $config = $this->getJson(route('admin.tour-bulk.config',$master))->assertOk();
        $config->assertJsonPath('matches',1)->assertJsonPath('version',$version);
        foreach ($points as $point) $config->assertJsonFragment([$point]);

        $data = ['command'=>'start','version'=>$version,'quantity'=>$quantity,'publish'=>1,
            'idempotency'=>'bulk-'.$quantity];
        foreach ($points as $point) $data['points'][] = $point;
        $response = $this->postJson($url, $data)->assertOk();
        $batch = $response->json('batch');
        $this->assertSame($quantity, $response->json('stats.requested'));
        $this->assertSame($quantity, $response->json('stats.remaining'));
        $this->assertCount($quantity, $response->json('jobs'));
        foreach ($response->json('jobs') as $job) {
            $this->assertContains($job['point'], $points);
        }

        $audiences = array_map(fn ($job)=>$job['point'], $response->json('jobs'));
        $this->pushCopies($audiences);
        for ($i = 0; $i < $quantity; $i++) {
            $tick = $this->postJson($url, ['command'=>'tick','batch'=>$batch])->assertOk();
        }
        $final = $this->postJson($url, ['command'=>'status','batch'=>$batch])->assertOk();
        $final->assertJsonPath('stats.requested',$quantity)
            ->assertJsonPath('stats.created',$quantity)
            ->assertJsonPath('stats.published',$quantity)
            ->assertJsonPath('stats.failed',0)
            ->assertJsonPath('stats.remaining',0)
            ->assertJsonPath('stats.percentage',100)
            ->assertJsonPath('stats.complete',true);
        $this->assertSame($quantity + 1, ManagerList::where('content_type','tours')->where('status','published')->count());
        $created = ManagerList::where('content_type','tours')->where('is_new',true)->get();
        $this->assertCount($quantity, $created);
        $this->assertSame($quantity, $created->pluck('slug')->unique()->count());
        $this->assertSame($quantity, $created->pluck('title')->unique()->count());
        foreach ($final->json('jobs') as $job) {
            $this->assertNotNull($job['url']);
            $this->get($job['url'])->assertOk();
        }
        $index = $this->get(route('admin.manager-lists.tours'))->assertOk();
        $index->assertSee('NEW');
        $listed = $index->viewData('lists')->pluck('id')->all();
        foreach ($created->pluck('id')->all() as $id) {
            $this->assertLessThan(array_search($master->id, $listed), array_search($id, $listed));
        }
    }

    public static function quantityProvider(): array
    {
        return [[1],[5],[10]];
    }

    public function test_partial_failure_reports_failed_count_and_retry_only_failed_listings(): void
    {
        [$master,$url,$version] = $this->seedMaster();
        $batch = $this->postJson($url, ['command'=>'start','version'=>$version,'quantity'=>3,
            'points'=>['Canada','Germany','Kenya'],'publish'=>1,'idempotency'=>'partial'])->assertOk()->json('batch');
        Http::fakeSequence()
            ->push(['status'=>'incomplete','output'=>[]])
            ->push(['status'=>'completed','output'=>[['type'=>'message','content'=>[['text'=>json_encode($this->fakeCopy('Germany',2))]]]]])
            ->push(['status'=>'completed','output'=>[['type'=>'message','content'=>[['text'=>json_encode($this->fakeCopy('Kenya',3))]]]]])
            ->push(['status'=>'completed','output'=>[['type'=>'message','content'=>[['text'=>json_encode($this->fakeCopy('Canada',4))]]]]]);
        for ($i = 0; $i < 3; $i++) {
            $this->postJson($url, ['command'=>'tick','batch'=>$batch])->assertOk();
        }
        $failed = $this->postJson($url, ['command'=>'status','batch'=>$batch])->assertOk();
        $failed->assertJsonPath('stats.created',2)->assertJsonPath('stats.failed',1)
            ->assertJsonPath('stats.remaining',0)->assertJsonPath('stats.complete',true)
            ->assertJsonPath('stats.percentage',100);
        $this->assertSame('failed', collect($failed->json('jobs'))->firstWhere('point','Canada')['state']);
        $this->assertSame(2, ManagerList::where('content_type','tours')->where('is_new',true)->count());

        $this->postJson($url, ['command'=>'retry','batch'=>$batch,'version'=>$version,'publish'=>1])
            ->assertOk()->assertJsonPath('stats.failed',0)->assertJsonPath('stats.remaining',1);
        for ($i = 0; $i < 3; $i++) {
            $this->postJson($url, ['command'=>'tick','batch'=>$batch])->assertOk();
        }
        $this->postJson($url, ['command'=>'status','batch'=>$batch])->assertOk()
            ->assertJsonPath('stats.created',3)->assertJsonPath('stats.failed',0)
            ->assertJsonPath('stats.complete',true);
        Http::assertSentCount(4);
    }

    public function test_config_suggests_criteria_when_no_tours_match(): void
    {
        [$master] = $this->seedMaster();
        $noMatch = ManagerList::create(['content_type'=>'tours','status'=>'published',
            'title'=>'Rubondo escapes','slug'=>'rubondo-escapes','caption'=>'Rubondo escapes',
            'duration_days'=>99,'faqs'=>[]])->refresh();
        $config = $this->getJson(route('admin.tour-bulk.config',$noMatch))->assertOk();
        $config->assertJsonPath('matches',0)->assertJsonPath('has_key',true);
        $config->assertJsonStructure(['points','suggestions','max_quantity']);
    }
}
