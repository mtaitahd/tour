<?php

namespace App\Http\Controllers\Admin;

use App\Models\{Destination, ManagerList, Setting, TourPackage};
use App\Services\TourListWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TourAiController extends ManagerListController
{
    public function configure(Request $request)
    {
        $request->validate([
            'ai_model'=>['required','regex:/^[a-zA-Z0-9._:-]{1,100}$/'],
            'password'=>['nullable','string','min:12','max:512','regex:/^\S+$/'],
        ]);
        DB::transaction(function () use ($request) {
            Setting::set('tour_ai_model', $request->ai_model);
            if ($request->boolean('remove_key')) {
                Setting::where('key', 'tour_ai_secret')->delete();
            } elseif ($request->filled('password')) {
                Setting::set('tour_ai_secret', encrypt(trim($request->password)));
            }
        });
        return back()->with('ai_saved', true);
    }

    public function assistant(Request $request)
    {
        if ($request->boolean('criteria')) {
            return view('admin.manager-lists.criteria', $this->formData(new ManagerList(['content_type'=>'tours'])) + [
                'selectedDestinations'=>[], 'selectedCategoryByType'=>collect(), 'selectedLegacyCategories'=>collect(),
                'selectedMonths'=>[], 'selectedActivities'=>[],
            ]);
        }
        return view('admin.manager-lists.ai');
    }

    public function generate(Request $request, TourListWriter $writer)
    {
        $context = $request->validate([
            'brief'=>'required|string|max:2000', 'stage'=>'required|in:start,finish,revise',
            'faq_count'=>'required|integer|between:0,20', 'topics'=>'nullable|string|max:1200',
            'changes'=>'nullable|required_if:stage,revise|string|max:1500',
            'position'=>'required|integer|min:1', 'total'=>'required|integer|min:1',
            'recent'=>'nullable|string|max:1500',
        ]);
        $message = match ($context['stage']) {
            'start'=>$context['brief'], 'finish'=>$context['topics'] ?? '', 'revise'=>$context['changes'],
        };
        if (preg_match('/^\s*(?:hi+|hey+|he+l+o+w*|habari|mambo|jambo|salama|hujambo|good (?:morning|afternoon|evening))(?:\s+(?:ai|there|yako|vipi))?[\s\p{P}\p{S}]*$/iu', $message)) {
            return response()->json(['reply'=>'Hello! I can help with tour lists. What would you like to know?']);
        }
        $full = $context['stage'] !== 'start';
        if ($full) {
            $data = $this->listingData($request, true);
            $context += $writer->packageContext($data);
        } else {
            $terms = collect(preg_split('/[^\pL\pN]+/u', $context['brief']))
                ->filter(fn ($term)=>mb_strlen($term)>=3)
                ->reject(fn ($term)=>in_array(mb_strtolower($term), ['the','and','for','tour','tours','list','create','please','show','what','can','you','are']))
                ->unique()->take(6);
            $context['site_examples'] = TourPackage::where('status','published')->where('no_robots',false)
                ->when($terms->isNotEmpty(), fn ($q)=>$q->where(function ($sub) use ($terms) {
                    foreach ($terms as $term) $sub->orWhere('title','like','%'.$term.'%');
                }))->latest('id')->limit(8)->get(['title','duration_days','starting_point','tour_level']);
            $context['destination_examples'] = Destination::whereHas('tours', fn ($q)=>$q
                ->where('tour_packages.status','published')->where('tour_packages.no_robots',false))
                ->orderBy('name')->limit(40)->pluck('name');
        }
        $context += $writer->existingCopyContext($context);
        // Check the whole database, not just the examples included in the AI prompt.
        // One bounded repair attempt avoids an endless chain of chargeable requests.
        for ($attempt=0; $attempt<2; $attempt++) {
            $result = $writer->write($context, $full, (int)$request->user()->id);
            if (($result['action'] ?? null) !== 'generate') {
                return response()->json(['reply'=>Str::limit(trim(strip_tags((string)($result['reply'] ?? ''))),1200)
                    ?: 'Which destination or type of tour should we focus on?']);
            }
            $copy = $writer->validateCopy($result, $full, (int)$context['faq_count']);
            $copy['slug'] = $this->uniqueSlug($copy['slug'] ?: $copy['title']);
            $duplicates = $writer->duplicateCopy($copy);
            if (!$duplicates) return response()->json($copy);
            $context['previous'] = $copy;
            $context['duplicate_fields'] = $duplicates;
            $context['previous_error'] = 'Existing listing content conflicts with these fields. Rewrite the conflicting fields with original text: '.implode(', ',array_keys($duplicates));
        }
        throw ValidationException::withMessages(['ai'=>'AI returned content that already exists ('.implode(', ',array_keys($duplicates)).'). Your previous draft is preserved. Request a different version.']);
    }

    private function listingData(Request $request, bool $generation = false): array
    {
        $request->merge(['content_type'=>'tours','status'=>'draft']);
        $data = $this->normaliseContent($this->validated($request, null, $generation));
        $data['slug'] = Str::slug(($data['slug'] ?? '') ?: ($data['title'] ?? ''));
        $data['introduction'] = trim(strip_tags($data['introduction'] ?? ''));
        return $data;
    }

    private function checkCopy(array $data): void
    {
        $duplicates = app(TourListWriter::class)->duplicateCopy($data);
        if ($duplicates) throw ValidationException::withMessages(collect($duplicates)->mapWithKeys(fn ($value,$field)=>[$field=>'This '.str_replace('_',' ',$field).' already exists. Request a new version.'])->all());
    }

    public function review(Request $request)
    {
        $data = $this->listingData($request);
        $request->validate(['faq_count'=>'required|integer|between:0,20']);
        validator($data, array_fill_keys(array_keys(TourListWriter::FIELDS), 'required|string') + [
            'faqs'=>'present|array|size:'.$request->faq_count,
        ])->validate();
        $this->checkCopy($data);
        $html = app(\App\Http\Controllers\ManagerListController::class)->preview(new ManagerList($data))->render();
        $token = Str::random(40);
        $request->session()->put('tour_ai_review', compact('token','data') + ['user'=>$request->user()->id]);
        return response()->json(compact('token','html'))->header('Cache-Control','no-store');
    }

    public function save(Request $request)
    {
        $request->validate(['token'=>'required|string','status'=>'required|in:draft,published','approved'=>'accepted']);
        $receipt = $request->session()->get('tour_ai_saved');
        if ($receipt && $receipt['user'] === $request->user()->id && hash_equals($receipt['token'],$request->token)) {
            abort_unless($receipt['status']===$request->status,409,'This preview has already been saved with another status.');
            $existing=ManagerList::find($receipt['id']);
            abort_unless($existing && $existing->status===$receipt['status'],409,'The saved listing has changed. Review it in Manager Tour Lists.');
            return $this->savedResponse($existing);
        }
        $review = $request->session()->get('tour_ai_review');
        abort_unless($review && $review['user'] === $request->user()->id && hash_equals($review['token'],$request->token),409,'Preview this list again.');
        $data = $review['data'];
        if ($request->status === 'published' && !(new ManagerList($data))->scopedTours()->exists()) {
            throw ValidationException::withMessages(['criteria'=>'No matching tours. Go back to review and change criteria or save a draft.']);
        }
        $this->checkCopy($data);
        $data['status'] = $request->status;
        if ($request->status === 'published') {
            app(\App\Services\TourAudienceBatch::class)->ensureSchema();
            $data['is_new'] = true;
        }
        $list = ManagerList::create($data);
        $request->session()->put('tour_ai_saved',['token'=>$request->token,'user'=>$request->user()->id,'status'=>$list->status,'id'=>$list->id]);
        $request->session()->forget('tour_ai_review');
        return $this->savedResponse($list);
    }

    private function savedResponse(ManagerList $list)
    {
        return response()->json(['id'=>$list->id,'title'=>$list->title,'status'=>$list->status,'url'=>route('admin.manager-lists.preview',$list), 'bulk_url'=>route('admin.tour-bulk.show',$list)]);
    }
}
