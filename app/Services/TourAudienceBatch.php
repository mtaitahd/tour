<?php

namespace App\Services;

use App\Models\{ManagerList, Setting, User};
use Illuminate\Support\Facades\{Cache, DB, Schema};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TourAudienceBatch
{
    public const TABLE = 'tour_audience_jobs';

    public function __construct(private TourListWriter $writer) {}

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
        return (bool)preg_match('/(?<![\pL\pN])'.preg_quote($point,'/').'(?![\pL\pN])/iu', $master->title.' '.$master->caption);
    }

    public function jobs(int $masterId)
    {
        return DB::table(self::TABLE)->where('master_id',$masterId);
    }

    public function enqueue(ManagerList $master, User $user, array $points, string $version): void
    {
        if (!Setting::get('tour_ai_secret')) $this->fail('Configure OpenAI in Site Settings first.');
        if (!Schema::hasTable(self::TABLE)) {
            (require database_path('migrations/2026_12_24_230000_create_tour_audience_jobs.php'))->up();
        }
        DB::transaction(function () use ($master,$user,$points,$version) {
            $master = ManagerList::lockForUpdate()->findOrFail($master->id);
            $this->checkMaster($master,$version);
            $allowed = $this->points();
            $existing = $this->jobs($master->id)->pluck('point_key');
            $rows = [];
            foreach ($points as $point) {
                if (!$allowed->containsStrict($point)) $this->fail('Starting Points changed. Reload the list.');
                $key = hash('sha256',Str::lower($point));
                if ($existing->contains($key) || $this->isSource($master,$point)) continue;
                $rows[$key] = ['master_id'=>$master->id,'user_id'=>$user->id,'point'=>$point,
                    'point_key'=>$key,'version'=>$version,'created_at'=>now(),'updated_at'=>now()];
            }
            if (count($rows)!==count($points)) $this->fail('Those locations are already covered or queued.');
            foreach (array_chunk($rows,100) as $chunk) DB::table(self::TABLE)->insert($chunk);
        });
    }

    private function checkMaster(?ManagerList $master, string $version): void
    {
        if (!$master || $master->status!=='published' || $master->content_type!=='tours'
            || $version!==$this->version($master)) $this->fail('Master changed or unpublished. Review before retrying.');
        if (!$master->scopedTours()->exists()) $this->fail('No tours match the master criteria.');
    }

    // The dashboard and optional scheduler share a lock. Never hold a DB transaction across HTTP.
    public function tick(?int $masterId=null, ?int $owner=null): bool
    {
        if (!Schema::hasTable(self::TABLE)) return false;
        return (bool)Cache::lock('tour-audience-worker',120)->get(function () use ($masterId,$owner) {
            DB::table(self::TABLE)->where('state','processing')->where('updated_at','<',now()->subMinutes(4))
                ->update(['state'=>'failed','error'=>'Interrupted. Retry this location.']);
            if (Cache::has('tour-audience-rest') || DB::table(self::TABLE)->where('state','processing')->exists()) return false;
            $job=DB::table(self::TABLE)->where('state','pending')
                ->when($masterId,fn($q)=>$q->where('master_id',$masterId))
                ->when($owner,fn($q)=>$q->where('user_id',$owner))->orderBy('id')->first();
            if (!$job || Cache::has('tour-writer:'.$job->user_id.':busy') || Cache::has('tour-writer:'.$job->user_id.':pause')) return false;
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
                        if (ManagerList::where($field,$copy[$field])->exists()) $this->fail("Duplicate $field. Retry this location.");
                    }
                    $listing=ManagerList::create($copy + $source->only($source->getFillable()));
                    $row->update(['listing_id'=>$listing->id,'state'=>'published','error'=>null,'updated_at'=>now()]);
                });
            } catch (\Throwable $e) {
                $error=$e instanceof ValidationException ? collect($e->errors())->flatten()->first() : 'Processing failed. Check the server log.';
                if (!$e instanceof ValidationException) report($e);
                $row->where('state','processing')->update(['state'=>'failed','error'=>Str::limit($error,230),'updated_at'=>now()]);
                if (!$e instanceof ValidationException || isset($e->errors()['ai']) || isset($e->errors()['criteria'])) {
                    $this->jobs($job->master_id)->where('user_id',$job->user_id)->where('state','pending')->update(['state'=>'paused']);
                }
            } finally {
                Cache::put('tour-audience-rest',true,5);
            }
            return true;
        });
    }

    private function generate(ManagerList $master, object $job): array
    {
        $data=$master->only($master->getFillable());
        foreach (['activity_ids','destination_ids','category_ids','available_months','faqs'] as $field) $data[$field]??=[];
        $context=$this->writer->packageContext($data);
        $count=count($data['faqs']);
        $context['previous']['introduction']=Str::limit(strip_tags((string)$master->introduction),6000);
        $result=$this->writer->write($context+[
            'stage'=>'audience','audience'=>$job->point,'faq_count'=>$count,
            'brief'=>'Adapt the approved master to the target audience. Preserve the tour criteria.',
        ],true,$job->user_id);
        if (($result['action']??'')!=='generate') $this->fail('AI could not adapt this master.');
        $copy=$this->writer->validateCopy($result,true,$count);
        $copy['slug']=Str::slug($copy['slug']);
        $fields=['title','caption','introduction','meta_title','meta_description','meta_keywords'];
        if ($count) $fields[]='faqs';
        foreach ($fields as $field) {
            $text=$field==='faqs'?json_encode($copy[$field],JSON_UNESCAPED_UNICODE):$copy[$field];
            if (!Str::contains($text,$job->point,true)) $this->fail("Missing audience in $field.");
        }
        if (!$copy['slug']) $this->fail('Missing URL slug.');
        $copy['faqs']=collect($copy['faqs'])->map(fn($faq)=>[
            'question'=>$faq['question'],'answer'=>$faq['answer'],
        ])->all();
        return $copy;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['batch'=>$message]);
    }
}
