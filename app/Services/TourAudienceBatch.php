<?php

namespace App\Services;

use App\Models\{ManagerList, Setting, User};
use Illuminate\Support\Facades\{Cache, DB, Log, Schema};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TourAudienceBatch
{
    public const TABLE = 'tour_audience_jobs';
    public const MAX_QUANTITY = 50;
    public const MAX_AUTO_RETRIES = 1;

    public function __construct(private TourListWriter $writer) {}

    public function ensureSchema(): void
    {
        if (Schema::hasTable(self::TABLE) && Schema::hasColumn(self::TABLE,'batch_key') && Schema::hasColumn(self::TABLE,'retry_count') && Schema::hasColumn('manager_lists','is_new')) return;
        Cache::lock('tour-audience-schema',60)->block(10,function(){
            if (! Schema::hasTable(self::TABLE)) {
                (require database_path('migrations/2026_12_24_230000_create_tour_audience_jobs.php'))->up();
            }
            if (! Schema::hasColumn(self::TABLE, 'batch_key') || ! Schema::hasColumn('manager_lists', 'is_new')) {
                (require database_path('migrations/2026_12_25_000001_add_bulk_listing_fields.php'))->up();
            }
            if (!Schema::hasColumn(self::TABLE,'retry_count')) {
                (require database_path('migrations/2026_12_25_000002_add_tour_audience_retry_count.php'))->up();
            }
        });
    }

    public function points()
    {
        return collect(Setting::json('starting_points'))->filter(fn ($point)=>is_string($point))
            ->map(fn ($name)=>Str::squish($name))->filter()
            ->unique(fn ($name)=>Str::lower($name))->values();
    }

    public function version(ManagerList $master): string
    {
        return hash('sha256', json_encode($master->only($master->getFillable()), JSON_THROW_ON_ERROR));
    }

    public function isSource(ManagerList $master, string $point): bool
    {
        return TourAudienceName::isAudienceContext($master->title.' '.$master->caption, $point);
    }

    public function config(ManagerList $master): array
    {
        $this->ensureSchema();
        $master->refresh();
        $data = $master->only($master->getFillable());
        $query = (new ManagerList($data))->scopedTours();
        $count = $query->count();
        $examples = $count ? $query->limit(3)->pluck('title')->all() : [];
        $suggestions = $count ? [] : app(TourMatchAdvisor::class)->suggestions($data, []);
        return [
            'id' => $master->id,
            'title' => $master->title,
            'status' => $master->status,
            'version' => $this->version($master),
            'points' => $this->points()->reject(fn ($point) => $this->isSource($master, $point))->unique(fn ($point)=>TourAudienceName::canonical($point))->values()->all(),
            'matches' => $count,
            'examples' => $examples,
            'suggestions' => $suggestions,
            'has_key' => (bool)Setting::get('tour_ai_secret'),
            'max_quantity' => self::MAX_QUANTITY,
        ];
    }

    public function jobs(int $masterId, ?string $batchKey = null)
    {
        $query = DB::table(self::TABLE)->where('master_id', $masterId);
        if ($batchKey !== null && $batchKey !== '') $query->where('batch_key', $batchKey);
        return $query;
    }

    public function latestBatch(int $masterId, int $userId): ?string
    {
        if (! Schema::hasTable(self::TABLE)) return null;
        $this->ensureSchema();
        // Before batch_key existed, each master/user/version had one shared queue.
        $legacy = $this->jobs($masterId)->where('user_id', $userId)->whereNull('batch_key');
        foreach ((clone $legacy)->distinct()->pluck('version') as $version) {
            (clone $legacy)->where('version', $version)->update(['batch_key'=>hash('sha256', 'legacy|'.$masterId.'|'.$userId.'|'.$version)]);
        }
        return $this->activeBatch($masterId,$userId) ?? $this->jobs($masterId)->where('user_id', $userId)->whereNotNull('batch_key')
            ->orderByDesc('id')->value('batch_key');
    }

    public function activeBatch(int $masterId, int $userId): ?string
    {
        return $this->jobs($masterId)->where('user_id',$userId)->whereNotNull('batch_key')
            ->whereIn('state',['pending','processing','paused'])->orderByDesc('id')->value('batch_key');
    }

    public function batchKey(int $masterId,int $userId,string $version,string $idempotency): string
    {
        return hash('sha256',$idempotency.'|'.$masterId.'|'.$userId.'|'.$version);
    }

    public function enqueue(ManagerList $master, User $user, int $quantity, array $points, string $version, ?string $idempotency = null): string
    {
        if ($quantity < 1 || $quantity > self::MAX_QUANTITY) $this->fail('Choose between 1 and '.self::MAX_QUANTITY.' listings.');
        if (! $points) $this->fail('Select at least one Starting Point.');
        $points=array_values($points);
        if (count($points) > $quantity) $this->fail('Select no more Starting Points than listings.');
        if (count(array_unique(array_map(TourAudienceName::canonical(...),$points)))!==count($points)) $this->fail('Some selected Starting Points refer to the same country. Choose one name for each audience.');
        $batchKey = $this->batchKey($master->id,$user->id,$version,$idempotency ?: Str::random(40));
        if (! Setting::get('tour_ai_secret')) $this->fail('Configure OpenAI in Site Settings first.');
        $this->ensureSchema();
        DB::transaction(function () use ($master,$user,$points,$version,$quantity,$batchKey) {
            $locked = ManagerList::lockForUpdate()->findOrFail($master->id);
            $this->checkMaster($locked, $version);
            $allowed = $this->points();
            foreach ($points as $point) {
                if (! $allowed->containsStrict($point) || $this->isSource($locked, $point)) {
                    $this->fail('Starting Points changed. Reload the list.');
                }
            }
            $existing = $this->jobs($locked->id, $batchKey)->where('user_id', $user->id)->orderBy('id')->pluck('point')->all();
            $requestedPoints = array_map(fn ($i)=>$points[$i % count($points)], range(0,$quantity-1));
            if ($existing) {
                if ($existing !== $requestedPoints) $this->fail('This request already started with different selections. Resume the existing batch.');
                return;
            }
            if ($this->activeBatch($locked->id,$user->id)) $this->fail('A batch for this master is still active. Resume it before starting another.');
            $rows = [];
            $seen = [];
            for ($i = 0; $i < $quantity; $i++) {
                $point = $points[$i % count($points)];
                $occurrence = ($seen[$point] ?? 0) + 1;
                $seen[$point] = $occurrence;
                $key = hash('sha256', $batchKey.'|'.Str::lower($point).'|'.$occurrence);
                $rows[] = ['master_id'=>$locked->id, 'user_id'=>$user->id, 'point'=>$point,
                    'point_key'=>$key, 'batch_key'=>$batchKey, 'version'=>$version,
                    'created_at'=>now(), 'updated_at'=>now()];
            }
            foreach (array_chunk($rows, 100) as $chunk) DB::table(self::TABLE)->insert($chunk);
        });
        return $batchKey;
    }

    private function checkMaster(?ManagerList $master, string $version): void
    {
        if (!$master || $master->status!=='published' || $master->content_type!=='tours'
            || $version!==$this->version($master)) $this->fail('Master changed or unpublished. Review before retrying.');
        if (!$master->scopedTours()->exists()) $this->fail('No tours match the master criteria.');
    }

    // The dashboard and optional scheduler share a lock. Never hold a DB transaction across HTTP.
    public function tick(?int $masterId=null, ?int $owner=null, ?string $batchKey=null): bool
    {
        $this->ensureSchema();
        @set_time_limit(180);
        return (bool)Cache::lock('tour-audience-worker',180)->get(function () use ($masterId,$owner,$batchKey) {
            DB::table(self::TABLE)->where('state','processing')->where('updated_at','<',now()->subMinutes(6))
                ->update(['state'=>'failed','error'=>'Interrupted. Retry this listing.']);
            $job=DB::table(self::TABLE)->where('state','pending')
                ->when($masterId,fn($q)=>$q->where('master_id',$masterId))
                ->when($owner,fn($q)=>$q->where('user_id',$owner))
                ->when($batchKey,fn($q)=>$q->where('batch_key',$batchKey))
                ->orderBy('id')->cursor()->first(fn ($candidate)=>!Cache::has('tour-writer:'.$candidate->user_id.':busy') && !Cache::has('tour-writer:'.$candidate->user_id.':pause'));
            if (!$job) return false;
            $row=DB::table(self::TABLE)->where('id',$job->id);
            if (!(clone $row)->where('state','pending')->update(['state'=>'processing','updated_at'=>now()])) return false;
            try {
                $user=User::find($job->user_id);
                if (!$user?->isActive() || !$user->canAccess('manager-lists')) $this->fail('Publishing permission unavailable.');
                $master=ManagerList::find($job->master_id);
                $this->checkMaster($master,$job->version);
                if (!$this->points()->containsStrict($job->point)) $this->fail('Starting Point removed.');
                $copy=$this->generate($master,$job);
                DB::transaction(function () use ($job,$row,$copy) {
                    $source=ManagerList::lockForUpdate()->find($job->master_id);
                    $this->checkMaster($source,$job->version);
                    if ((clone $row)->lockForUpdate()->value('state')!=='processing') return;
                    foreach (array_keys(TourListWriter::FIELDS) as $field) {
                        if ($field==='slug') continue; // A unique title can safely use a suffixed slug.
                        if (ManagerList::where($field,$copy[$field])->exists()) $this->fail("Duplicate $field. Retry this listing.");
                    }
                    $copy['slug'] = $this->uniqueSlug($copy['slug'] ?: $copy['title']);
                    if (ManagerList::where('title',$copy['title'])->exists()) $this->fail('Duplicate title. Retry this listing.');
                    $attributes = $copy + $source->only($source->getFillable());
                    $attributes['status'] = 'published';
                    $attributes['content_type'] = 'tours';
                    $attributes['no_robots'] = false;
                    $attributes['is_new'] = true;
                    $listing=ManagerList::create($attributes);
                    $row->update(['listing_id'=>$listing->id,'state'=>'published','error'=>null,'updated_at'=>now()]);
                });
            } catch (\Throwable $e) {
                $error=$e instanceof ValidationException ? collect($e->errors())->flatten()->first() : 'Processing failed. Check the server log.';
                if (!$e instanceof ValidationException) report($e);
                // A provider cooldown is temporary. Keep the current job queued instead of
                // marking every remaining listing failed while the same limit is active.
                $cooldown = Cache::has('tour-writer:'.$job->user_id.':pause');
                $blocked=in_array($error,['OpenAI billing quota exhausted. Check billing before resuming.','Check the OpenAI key and model access.','Ask an administrator to set the OpenAI key in Site Settings.','Re-enter the OpenAI key in Site Settings.'],true);
                $recoverable=$e instanceof ValidationException && $this->canAutoRetry($error);
                $retry=!$blocked && !$cooldown && $recoverable && $job->retry_count<self::MAX_AUTO_RETRIES;
                $state=$blocked?'failed':(($cooldown || $retry)?'pending':'failed');
                $row->where('state','processing')->whereNull('listing_id')->update(['state'=>$state,'error'=>Str::limit($error,230),'retry_count'=>$job->retry_count+($retry?1:0),'updated_at'=>now()]);
                // Validation exceptions are normally not reported by Laravel. Record the precise job outcome without API credentials or generated content.
                Log::warning('Bulk tour listing generation did not complete', ['master_id'=>$job->master_id,'batch_key'=>$job->batch_key,'job_id'=>$job->id,'point'=>$job->point,'state'=>$state,'retry_count'=>$job->retry_count+($retry?1:0),'error'=>Str::limit($error,230)]);
                if ($blocked) {
                    $this->jobs($job->master_id,$job->batch_key)->where('user_id',$job->user_id)->where('state','pending')->update(['state'=>'paused','error'=>'Resolve the OpenAI configuration or billing problem before resuming.','updated_at'=>now()]);
                }
            }
            return true;
        });
    }

    private function canAutoRetry(string $error): bool
    {
        return Str::startsWith($error,['Duplicate ','Missing audience in ','Missing URL slug.','AI returned an incomplete listing','AI did not return a completed listing','AI could not adapt this master','The response was incomplete','OpenAI connection timed out or failed','Generation failed.','A request is already running.']);
    }

    public function summary(ManagerList $master, int $userId, ?string $batchKey = null, bool $fallback = true): array
    {
        if ($fallback) $batchKey = $batchKey ?: $this->latestBatch($master->id, $userId);
        $jobs = $batchKey ? $this->jobs($master->id, $batchKey)->where('user_id', $userId)->orderBy('id')->get() : collect();
        $counts = ['published'=>0, 'pending'=>0, 'processing'=>0, 'paused'=>0, 'failed'=>0];
        foreach ($jobs as $job) {
            if (isset($counts[$job->state])) $counts[$job->state]++;
        }
        $requested = $jobs->count();
        $created = $counts['published'];
        $remaining = $counts['pending'] + $counts['processing'] + $counts['paused'];
        $percentage = $requested ? (int) round(($created + $counts['failed']) * 100 / $requested) : 0;
        $published = ManagerList::whereIn('id', $jobs->where('state','published')->pluck('listing_id')->filter()->all())
            ->get(['id','title','slug','status'])->keyBy('id');
        $live = $published->where('status','published');
        $items = $jobs->map(fn ($job) => [
            'point' => $job->point,
            'state' => $job->state==='published' && !isset($live[$job->listing_id]) ? 'unavailable' : $job->state,
            'error' => $job->state==='published' && !isset($live[$job->listing_id]) ? 'Listing was removed or is no longer published.' : $job->error,
            'retry_count' => (int)$job->retry_count,
            'listing_id' => $job->listing_id,
            'title' => $job->listing_id ? ($published[$job->listing_id]->title ?? null) : null,
            'url' => $job->listing_id && isset($live[$job->listing_id])
                ? route('manager-lists.show', $live[$job->listing_id]->slug) : null,
        ])->values()->all();
        return [
            'batch' => $batchKey,
            'version' => $this->version($master),
            'stats' => [
                'requested' => $requested,
                'created' => $created,
                'published' => $live->count(),
                'unavailable' => $created - $live->count(),
                'cooldown' => Cache::has('tour-writer:'.$userId.':pause'),
                'failed' => $counts['failed'],
                'remaining' => $remaining,
                'pending' => $counts['pending'],
                'processing' => $counts['processing'],
                'paused' => $counts['paused'],
                'percentage' => $percentage,
                'complete' => $requested > 0 && $remaining === 0,
            ],
            'jobs' => $items,
        ];
    }

    private function generate(ManagerList $master, object $job): array
    {
        $data=$master->only($master->getFillable());
        foreach (['activity_ids','destination_ids','category_ids','available_months','faqs'] as $field) $data[$field]??=[];
        $context=$this->writer->packageContext($data);
        $count=count($data['faqs']);
        $context['previous']['introduction']=Str::limit(strip_tags((string)$master->introduction),6000);
        $context += $this->writer->existingCopyContext($context + ['brief'=>$master->title.' '.$job->point]);
        if ($job->error) $context['previous_error'] = $job->error;
        $context['audience_aliases']=TourAudienceName::aliases($job->point);
        $context['slot']=(int)DB::table(self::TABLE)->where('batch_key',$job->batch_key)->where('id','<=',$job->id)->count();
        $result=$this->writer->write($context+[
            'stage'=>'audience','audience'=>$job->point,'faq_count'=>$count,
            'brief'=>'Adapt the approved master to the target audience. Preserve the tour criteria.',
        ],true,$job->user_id);
        if (($result['action']??'')!=='generate') $this->fail('AI could not adapt this master.');
        $copy=$this->writer->validateCopy($result,true,$count);
        $copy['slug']=Str::slug($copy['slug'] ?: $copy['title']);
        foreach (['title','caption','introduction'] as $field) {
            if (!TourAudienceName::matches($copy[$field],$job->point)) $this->fail("Missing audience in $field.");
        }
        if ($count) {
            $faqText=collect($copy['faqs'])->map(fn($faq)=>$faq['question'].' '.$faq['answer'])->implode(' ');
            if (!TourAudienceName::matches($faqText,$job->point)) $this->fail('Missing audience in FAQs.');
        }
        if (!$copy['slug']) $this->fail('Missing URL slug.');
        $copy['faqs']=collect($copy['faqs'])->map(fn($faq)=>[
            'question'=>$faq['question'],'answer'=>$faq['answer'],
        ])->all();
        return $copy;
    }

    private function uniqueSlug(string $value): string
    {
        $base = Str::slug($value) ?: 'tour-listing';
        $slug = $base;
        $suffix = 2;
        while (ManagerList::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }
        return $slug;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['batch'=>$message]);
    }
}
