<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ManagerList;
use App\Models\Page;
use App\Models\Destination;
use App\Models\Activity;
use App\Models\TourCategory;
use App\Services\TourMatchAdvisor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class ManagerListController extends Controller
{
    public function index()
    {
        return redirect()->route('admin.manager-lists.tours');
    }

    public function tours(Request $request)
    {
        if ($request->boolean('masters')) {
            $input = $request->validate(['q'=>'nullable|string|max:255','page'=>'nullable|integer|min:1']);
            $term = trim($input['q'] ?? '');
            $masters = ManagerList::where('content_type', 'tours')->where('status', 'published')
                ->when($term !== '', fn ($query)=>$query->where('title', 'like', '%'.$term.'%'))
                ->latest('id')->simplePaginate(25, ['id','title'], 'page', (int) ($input['page'] ?? 1));
            return response()->json([
                'items'=>$masters->map(fn ($master)=>[
                    'title'=>$master->title,'url'=>route('admin.tour-bulk.show',$master),
                ])->values(),
                'more'=>$masters->hasMorePages(),
            ]);
        }
        return $this->listing('tours');
    }

    public function pages()
    {
        return $this->listing('pages');
    }

    private function listing(string $type)
    {
        $hasNew = Schema::hasColumn('manager_lists', 'is_new');
        $columns = ['id','title','slug','status','order','created_at'];
        if ($hasNew) $columns[] = 'is_new';
        $query = ManagerList::where('content_type', $type);
        if ($hasNew) {
            $query->orderByRaw('CASE WHEN is_new = 1 THEN 0 ELSE 1 END ASC')
                ->orderByRaw('CASE WHEN is_new = 1 THEN created_at END DESC')->orderByRaw('CASE WHEN is_new = 1 THEN id END DESC');
        }
        $lists = $query->orderBy('order')->orderBy('title')->paginate(25, $columns);
        return view('admin.manager-lists.index', ['lists' => $lists, 'listType' => $type]);
    }

    public function create(Request $request)
    {
        $type = $request->query('type') === 'pages' ? 'pages' : 'tours';
        return view('admin.manager-lists.form', $this->formData(new ManagerList(['content_type' => $type, 'status' => 'draft'])));
    }

    public function matches(Request $request)
    {
        // Use only the filters, even when editing an existing slug.
        $request->replace($request->only([
            'category_ids', 'group_category', 'destination_ids', 'duration_days',
            'physical_rating', 'tour_level', 'available_months', 'activity_ids',
        ]) + ['title'=>'Preview', 'content_type'=>'tours', 'status'=>'draft']);
        $data = $this->normaliseContent($this->validated($request));
        $query = (new ManagerList($data))->scopedTours();
        $count = $query->count();
        $examples = $count ? $query->limit(3)->pluck('title') : [];
        $suggestions = $count ? [] : $this->matchSuggestions($data, $request->input('group_category') ?? []);
        return response()->json(compact('count', 'examples', 'suggestions'));
    }

    private function matchSuggestions(array $data, array $groups): array
    {
        return app(TourMatchAdvisor::class)->suggestions($data, $groups);
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);
        $validated['slug'] = $this->uniqueSlug(($validated['slug'] ?? '') ?: $validated['title']);
        $validated = $this->normaliseContent($validated);
        ManagerList::create($validated);

        $redirect = route($validated['content_type'] === 'pages' ? 'admin.manager-lists.pages' : 'admin.manager-lists.tours');
        return $request->expectsJson()
            ? response()->json(['message' => 'Listing created successfully.', 'redirect' => $redirect])
            : redirect($redirect)->with('success', 'Listing created successfully.');
    }

    public function edit(ManagerList $managerList)
    {
        return view('admin.manager-lists.form', $this->formData($managerList));
    }

    public function update(Request $request, ManagerList $managerList)
    {
        $validated = $this->validated($request, $managerList);
        $validated['slug'] = $this->uniqueSlug(($validated['slug'] ?? '') ?: $validated['title'], $managerList->id);
        $managerList->update($this->normaliseContent($validated));

        $redirect = route($managerList->content_type === 'pages' ? 'admin.manager-lists.pages' : 'admin.manager-lists.tours');
        return $request->expectsJson()
            ? response()->json(['message' => 'Listing updated successfully.', 'redirect' => $redirect])
            : redirect($redirect)->with('success', 'Listing updated successfully.');
    }

    public function destroy(ManagerList $managerList)
    {
        $type = $managerList->content_type;
        $managerList->delete();

        return redirect()->route($type === 'pages' ? 'admin.manager-lists.pages' : 'admin.manager-lists.tours')->with('success', 'Listing deleted.');
    }

    protected function validated(Request $request, ?ManagerList $list = null, bool $generation = false): array
    {
        $data = $request->validate([
            'title' => [$generation ? 'nullable' : 'required', 'string', 'max:255'],
            'slug' => $generation ? ['nullable', 'string', 'max:255'] : ['nullable', 'string', 'max:255', Rule::unique('manager_lists', 'slug')->ignore($list?->id)],
            'content_type' => ['required', $list ? Rule::in([$list->content_type]) : Rule::in(['tours', 'pages'])],
            'caption' => ['nullable', 'string', 'max:500'],
            'introduction' => ['nullable', 'string'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'distinct', 'exists:tour_categories,id'],
            'group_category' => ['nullable', 'array'],
            'group_category.*' => ['nullable', 'integer', 'exists:tour_categories,id'],
            'destination_ids' => ['nullable', 'array'],
            'destination_ids.*' => ['integer', 'distinct', 'exists:destinations,id'],
            'duration_days' => ['nullable', 'integer', 'min:1'],
            'physical_rating' => ['nullable', Rule::in(['relaxing', 'easy', 'moderate', 'complex', 'super_complex'])],
            'tour_level' => ['nullable', Rule::in(['budget_camping', 'budget_lodge', 'mid_range', 'luxury'])],
            'available_months' => ['nullable', 'array'],
            'available_months.*' => ['integer', 'between:1,12', 'distinct'],
            'activity_ids' => ['nullable', 'array'],
            'activity_ids.*' => ['integer', 'distinct', 'exists:activities,id'],
            'page_ids' => ['required_if:content_type,pages', 'array', 'min:1'],
            'page_ids.*' => ['integer', 'distinct', 'exists:pages,id'],
            'faqs' => ['nullable', 'array'],
            'faqs.*.question' => ['nullable', 'string', 'max:500'],
            'faqs.*.answer' => ['nullable', 'string', 'max:5000'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'meta_keywords' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'order' => ['nullable', 'integer', 'min:0'],
            'no_robots' => ['nullable', 'boolean'],
        ], [
        ]);

        foreach (($data['group_category'] ?? []) as $type => $categoryId) {
            if (! array_key_exists($type, TourCategory::FORM_GROUPS)) {
                throw ValidationException::withMessages([
                    "group_category.{$type}" => 'Choose one of the available tour category groups.',
                ]);
            }
            if ($categoryId && ! TourCategory::whereKey($categoryId)->where('type', $type)->exists()) {
                throw ValidationException::withMessages([
                    "group_category.{$type}" => 'Choose an option from the matching tour category group.',
                ]);
            }
        }

        if (($data['content_type'] ?? null) === 'tours'
            && empty(array_filter($data['group_category'] ?? []))
            && empty($data['category_ids'])
            && empty($data['destination_ids'])
            && empty($data['duration_days'])
            && empty($data['physical_rating'])
            && empty($data['tour_level'])
            && empty($data['available_months'])
            && empty($data['activity_ids'])) {
            throw ValidationException::withMessages([
                'category_ids' => 'Choose at least one tour category or destination/park to scope this listing.',
            ]);
        }

        return $data + ['no_robots' => false, 'order' => 0];
    }

    protected function normaliseContent(array $data): array
    {
        $data['order'] = (int) ($data['order'] ?? 0);
        $data['no_robots'] = (bool) ($data['no_robots'] ?? false);
        $data['category_ids'] = $data['content_type'] === 'tours'
            ? array_values(array_unique(array_merge(array_values(array_filter($data['category_ids'] ?? [])), array_values(array_filter($data['group_category'] ?? [])))))
            : [];
        unset($data['group_category']);
        $data['destination_ids'] = $data['content_type'] === 'tours' ? array_values($data['destination_ids'] ?? []) : [];
        $data['duration_days'] = $data['content_type'] === 'tours' ? ($data['duration_days'] ?? null) : null;
        $data['physical_rating'] = $data['content_type'] === 'tours' ? ($data['physical_rating'] ?? null) : null;
        $data['tour_level'] = $data['content_type'] === 'tours' ? ($data['tour_level'] ?? null) : null;
        $data['available_months'] = $data['content_type'] === 'tours' ? array_values($data['available_months'] ?? []) : [];
        $data['activity_ids'] = $data['content_type'] === 'tours' ? array_values($data['activity_ids'] ?? []) : [];
        $data['page_ids'] = $data['content_type'] === 'pages' ? array_values($data['page_ids'] ?? []) : [];
        $data['faqs'] = collect($data['faqs'] ?? [])
            ->map(fn ($faq) => ['question' => trim((string) ($faq['question'] ?? '')), 'answer' => trim((string) ($faq['answer'] ?? ''))])
            ->filter(fn ($faq) => $faq['question'] !== '' && $faq['answer'] !== '')
            ->values()->all();
        return $data;
    }

    protected function uniqueSlug(string $value, ?int $ignoreId = null): string
    {
        $base = Str::slug($value) ?: 'listing';
        $slug = $base;
        $suffix = 2;
        while (ManagerList::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base . '-' . $suffix++;
        }
        return $slug;
    }

    protected function formData(ManagerList $managerList): array
    {
        // Every tour taxonomy, including legacy Listing Categories, lives in
        // tour_categories and can be used to narrow a collection. Rows are offered
        // regardless of status so an option deactivated after being ticked
        // still shows on edit instead of vanishing.
        $categoryGroups = TourCategory::whereIn('type', array_keys(TourCategory::FORM_GROUPS + [TourCategory::TYPE_CATEGORY => 'Listing Categories']))
            ->orderBy('order')->orderBy('name')->get(['id','type','name','status'])->groupBy('type');

        return [
            'managerList' => $managerList,
            'listType' => $managerList->content_type,
            'categoryGroups' => $categoryGroups,
            'destinations' => Destination::orderBy('name')->get(['id', 'name', 'country_code', 'type']),
            'activities' => Activity::where('is_active', true)->orderBy('order')->orderBy('name')->get(['id', 'name']),
            'pages' => $managerList->content_type === 'pages'
                ? Page::where('status', 'published')->whereNotIn('slug', Page::siteInfoSlugs())->orderBy('title')->get(['id', 'title', 'slug'])
                : collect(),
        ];
    }
}
