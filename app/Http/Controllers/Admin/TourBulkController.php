<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ManagerList;
use App\Services\TourAudienceBatch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class TourBulkController extends Controller
{
    public function __construct(private TourAudienceBatch $batch) {}

    public function show(ManagerList $master)
    {
        abort_unless($master->content_type==='tours' && $master->status==='published',404);
        $used=Schema::hasTable(TourAudienceBatch::TABLE) ? $this->batch->jobs($master->id)->pluck('point') : collect();
        $points=$this->batch->points()->reject(fn($p)=>$used->contains($p)||$this->batch->isSource($master,$p))->values();
        return view('admin.manager-lists.bulk', [
            'master'=>$master,'points'=>$points,'version'=>$this->batch->version($master),
            'matches'=>$master->scopedTours()->count(),
            'examples'=>$master->scopedTours()->limit(3)->pluck('title'),
        ]);
    }

    public function process(Request $request, ManagerList $master)
    {
        abort_unless($master->content_type==='tours' && $master->status==='published',404);
        $user=$request->user();
        $command=$request->validate(['command'=>'required|in:start,status,tick,pause,resume,retry'])['command'];
        if ($command==='start') {
            $request->validate([
                'quantity'=>'required|integer|min:1','points'=>'required|array|min:1',
                'points.*'=>'required|string|distinct:ignore_case|max:255',
                'version'=>'required|string|size:64','publish'=>'accepted',
            ]);
            abort_unless(count($request->points)===(int)$request->quantity,422,'You requested '.$request->quantity.' pages and selected '.count($request->points).' locations. Choose one Starting Point per new page.');
            $this->batch->enqueue($master,$user,$request->points,$request->version);
        }
        if (!Schema::hasTable(TourAudienceBatch::TABLE)) return response()->json(['jobs'=>[]]);
        $jobs=$this->batch->jobs($master->id)->where('user_id',$user->id);
        if ($command==='tick') $this->batch->tick($master->id,$user->id);
        if ($command==='pause') (clone $jobs)->where('state','pending')->update(['state'=>'paused']);
        if ($command==='resume') (clone $jobs)->where('state','paused')->update(['state'=>'pending']);
        if ($command==='retry') {
            $request->validate(['version'=>'required|string|size:64','publish'=>'accepted']);
            abort_unless($this->batch->version($master)===$request->version,409,'Refresh the approved master first.');
            (clone $jobs)->where('state','failed')->update(['state'=>'pending','error'=>null,'version'=>$request->version]);
        }
        return response()->json(['jobs'=>$jobs->orderByDesc('id')->get(['point','state','error','listing_id'])]);
    }
}
