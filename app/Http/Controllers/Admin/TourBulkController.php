<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ManagerList;
use App\Services\TourAudienceBatch;
use Illuminate\Http\Request;

class TourBulkController extends Controller
{
    public function __construct(private TourAudienceBatch $batch) {}

    public function show(ManagerList $master)
    {
        abort_unless($master->content_type==='tours' && $master->status==='published',404);
        $config = $this->batch->config($master);
        $used = $this->batch->jobs($master->id)->whereNotNull('batch_key')->pluck('point');
        $points = collect($config['points'])->reject(fn ($p)=>$this->batch->isSource($master,$p))->values();
        return view('admin.manager-lists.bulk', [
            'master'=>$master, 'points'=>$points, 'config'=>$config,
            'version'=>$config['version'], 'used'=>$used,
            'matches'=>$config['matches'], 'examples'=>$config['examples'],
        ]);
    }

    public function config(ManagerList $master)
    {
        abort_unless($master->content_type==='tours' && $master->status==='published',404);
        return response()->json($this->batch->config($master))->header('Cache-Control','no-store');
    }

    public function process(Request $request, ManagerList $master)
    {
        abort_unless($master->content_type==='tours' && $master->status==='published',404);
        $user=$request->user();
        $command=$request->validate(['command'=>'required|in:start,status,tick,pause,resume,retry'])['command'];
        $batch=$request->validate(['batch'=>'nullable|string|size:64'])['batch'] ?? null;
        $batch ??= $this->batch->latestBatch($master->id,$user->id);
        if ($command==='start') {
            $input=$request->validate([
                'quantity'=>'required|integer|min:1|max:'.TourAudienceBatch::MAX_QUANTITY,
                'points'=>'required|array|min:1',
                'points.*'=>'required|string|distinct:ignore_case|max:255',
                'version'=>'required|string|size:64',
                'publish'=>'accepted',
                'idempotency'=>'nullable|string|max:100',
            ]);
            $batch=$this->batch->enqueue($master,$user,(int)$input['quantity'],$input['points'],$input['version'],$input['idempotency'] ?? null);
        }
        if ($command==='retry') {
            $request->validate(['version'=>'required|string|size:64','publish'=>'accepted']);
            abort_unless($this->batch->version($master)===$request->version,409,'Refresh the approved master first.');
            if ($batch) {
                $this->batch->jobs($master->id,$batch)->where('user_id',$user->id)
                    ->where('state','failed')->whereNull('listing_id')->update(['state'=>'pending','error'=>null,'version'=>$request->version]);
            }
        }
        if ($batch) {
            if ($command==='tick') $this->batch->tick($master->id,$user->id,$batch);
            if ($command==='pause') $this->batch->jobs($master->id,$batch)->where('user_id',$user->id)->where('state','pending')->update(['state'=>'paused']);
            if ($command==='resume') $this->batch->jobs($master->id,$batch)->where('user_id',$user->id)->where('state','paused')->update(['state'=>'pending']);
        }
        return response()->json($this->batch->summary($master,$user->id,$batch))->header('Cache-Control','no-store');
    }
}
