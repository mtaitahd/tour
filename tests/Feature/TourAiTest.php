<?php

namespace Tests\Feature;

use App\Models\{ManagerList, Setting, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TourAiTest extends TestCase
{
    use RefreshDatabase;

    public function test_assistant_requires_review_and_keeps_manual_creation_available(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        $this->get(route('admin.manager-lists.create', ['type'=>'tours']))->assertOk()->assertSee('Tour Package Criteria');
        $this->get(route('admin.manager-lists.pages'))->assertDontSee('Create with AI');
        $this->get(route('admin.manager-lists.tours'))->assertOk()
            ->assertSee('Bulk Create with AI')->assertSee('Prepare a new master')
            ->assertDontSee('> Create with AI</a>', false);
        $this->get(route('admin.tour-ai.index'))->assertOk()->assertSee('What should your master listing cover?');
        $input = ['stage'=>'start','position'=>1,'total'=>1,'brief'=>'Three day safaris','faq_count'=>0];
        $generate = route('admin.tour-ai.generate');
        Http::preventStrayRequests();
        $this->postJson($generate,['brief'=>'Hellow!']+$input)->assertOk()->assertJsonStructure(['reply']);
        Http::assertNothingSent();
        $this->postJson($generate,$input)->assertUnprocessable();
        $this->post(route('admin.tour-ai.configure'), ['password'=>'fake-secret-for-tests','ai_model'=>'gpt-4.1-mini'])->assertRedirect();
        $this->assertNotSame('fake-secret-for-tests',Setting::get('tour_ai_secret'));
        $copy = ['title'=>'Three day safaris','slug'=>'three-days','caption'=>'Short breaks','introduction'=>'Explore the parks.'];
        $full = $copy + ['meta_title'=>'Three days in Tanzania','meta_description'=>'Compare short trips','meta_keywords'=>'short safaris','faqs'=>[]];
        $response = fn($data)=>['status'=>'completed','output'=>[['type'=>'message','content'=>[['text'=>json_encode($data)]]]]];
        Http::fakeSequence()->push($response(['action'=>'reply','reply'=>'Which destination?']))
            ->push($response(['action'=>'generate','reply'=>'']+$copy))
            ->push($response(['action'=>'generate','reply'=>'']+$full));
        $this->postJson($generate,['brief'=>'Can you explain?']+$input)->assertOk()->assertJson(['reply'=>'Which destination?']);
        $this->postJson($generate,$input)->assertOk()->assertJson($copy);
        $this->postJson($generate,$input)->assertOk()->assertJson($copy);
        Http::assertSentCount(2);
        $input['stage']='finish';
        $this->postJson($generate,$input+$copy)->assertUnprocessable();
        $input['duration_days']=3;
        $matches = route('admin.manager-lists.matches');
        $this->postJson($matches,['duration_days'=>3])->assertOk()->assertJson(['count'=>0]);
        $this->postJson($generate,$input+$copy)->assertUnprocessable();
        \App\Models\TourPackage::create([
            'title'=>'Three day example','slug'=>'three-day-example','duration_days'=>3,
            'status'=>'published','no_robots'=>false,'pricing_source'=>'none',
        ]);
        $this->postJson($matches,['duration_days'=>3])->assertOk()->assertJson(['count'=>1]);
        $this->postJson($generate,$input+$copy)->assertOk()->assertJson($full);
        $save = route('admin.tour-ai.save');
        $this->postJson($save,['status'=>'published','approved'=>1,'token'=>'wrong'])->assertStatus(409);
        $token=$this->postJson(route('admin.tour-ai.review'),$input+$full)->assertOk()->json('token');
        $this->assertDatabaseMissing('manager_lists',['slug'=>'three-days']);
        $this->postJson($save,['status'=>'draft','approved'=>1,'token'=>$token])->assertOk();
        $this->assertDatabaseHas('manager_lists',['slug'=>'three-days','status'=>'draft','duration_days'=>3]);
    }
}
