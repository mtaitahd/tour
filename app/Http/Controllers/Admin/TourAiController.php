<?php

namespace App\Http\Controllers\Admin;

use App\Models\{Activity, Destination, ManagerList, Setting, TourCategory, TourPackage};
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

    public function assistant()
    {
        return view('admin.manager-lists.ai', $this->formData(new ManagerList(['content_type'=>'tours'])));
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
            $data = $this->listingData($request);
            $matches = (new ManagerList($data))->scopedTours()
                ->with(['destinations:id,name','activities:id,name','categories:id,name'])
                ->orderBy('id')->limit(8)->get();
            if ($matches->isEmpty()) {
                throw ValidationException::withMessages(['criteria'=>'No matching tours. Change criteria before generating.']);
            }
            $context['matching_tour_titles'] = $matches->pluck('title');
            $context['matching_packages'] = $matches->map(fn ($tour) => [
                'title'=>$tour->title, 'days'=>$tour->duration_days, 'level'=>$tour->tour_level,
                'start'=>$tour->starting_point, 'end'=>$tour->ending_point,
                'destinations'=>$tour->destinations->pluck('name')->take(12),
                'activities'=>$tour->activities->pluck('name')->take(12),
                'categories'=>$tour->categories->pluck('name')->take(12),
                'overview'=>Str::limit(strip_tags((string)$tour->overview), 320),
            ]);
            $context['previous'] = array_intersect_key($data, TourListWriter::FIELDS + ['faqs'=>true]);
            $context['criteria'] = [
                'destinations'=>Destination::whereIn('id',$data['destination_ids'])->pluck('name'),
                'categories'=>TourCategory::whereIn('id',$data['category_ids'])->get(['type','name']),
                'activities'=>Activity::whereIn('id',$data['activity_ids'])->pluck('name'),
                'months'=>array_values(array_intersect_key(TourPackage::MONTHS,array_flip($data['available_months']))),
                'days'=>$data['duration_days'], 'level'=>$data['tour_level'], 'rating'=>$data['physical_rating'],
            ];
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
        $context['avoid_titles'] = ManagerList::where('status','published')->latest('id')->limit(25)->pluck('title');
        $result = $writer->write($context, $full, (int)$request->user()->id);
        if (($result['action'] ?? null) !== 'generate') {
            return response()->json(['reply'=>Str::limit(trim(strip_tags((string)($result['reply'] ?? ''))),1200)
                ?: 'Which destination or type of tour should we focus on?']);
        }
        $rules = [];
        foreach (TourListWriter::FIELDS as $key=>$max) {
            if (!$full && str_starts_with($key, 'meta_')) continue;
            $rules[$key] = "required|string|max:$max";
        }
        if ($full) {
            $rules['faqs'] = 'present|array|size:'.$context['faq_count'];
            $rules['faqs.*.question'] = 'required|string|distinct:ignore_case|max:500';
            $rules['faqs.*.answer'] = 'required|string|max:5000';
        }
        $result = validator($result,$rules)->validate();
        array_walk_recursive($result, function (&$value) {
            $value = trim(strip_tags($value));
        });
        $result['slug'] = $this->uniqueSlug($result['slug'] ?: $result['title']);
        return response()->json($result);
    }

    private function listingData(Request $request): array
    {
        $request->merge(['content_type'=>'tours','status'=>'draft']);
        $data = $this->normaliseContent($this->validated($request));
        $data['slug'] = Str::slug($data['slug'] ?: $data['title']);
        $data['introduction'] = trim(strip_tags($data['introduction'] ?? ''));
        return $data;
    }

    private function checkCopy(array $data): void
    {
        foreach (['title','slug','caption','meta_title','meta_description','meta_keywords'] as $field) {
            if (ManagerList::where($field, $data[$field])->exists()) {
                throw ValidationException::withMessages([$field=>'This '.str_replace('_',' ',$field).' already exists. Request a new version.']);
            }
        }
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
        $review = $request->session()->get('tour_ai_review');
        abort_unless($review && $review['user'] === $request->user()->id && hash_equals($review['token'],$request->token),409,'Preview this list again.');
        $data = $review['data'];
        if ($request->status === 'published' && !(new ManagerList($data))->scopedTours()->exists()) {
            throw ValidationException::withMessages(['criteria'=>'No matching tours. Go back to review and change criteria or save a draft.']);
        }
        $this->checkCopy($data);
        $data['status'] = $request->status;
        $list = ManagerList::create($data);
        $request->session()->forget('tour_ai_review');
        return response()->json(['title'=>$list->title,'status'=>$list->status,'url'=>route('admin.manager-lists.preview',$list)]);
    }
}
