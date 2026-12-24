<?php

namespace App\Services;

use App\Models\ManagerList;
use App\Models\TourCategory;
use App\Models\TourPackage;

class TourMatchAdvisor
{
    public function suggestions(array $data, array $groups = []): array
    {
        $changes = [];
        foreach (['duration_days'=>'Duration', 'tour_level'=>'Tour Level', 'physical_rating'=>'Physical Rating',
                  'available_months'=>'Available Months', 'activity_ids'=>'Activities'] as $key=>$label) {
            if (! empty($data[$key])) $changes[$key] = [$label, [$key=>null]];
        }
        foreach (array_filter($groups) as $type=>$id) {
            $changes["group_category[$type]"] = [TourCategory::FORM_GROUPS[$type],
                ['category_ids'=>array_values(array_diff($data['category_ids'] ?? [], [$id]))]];
        }
        if (! empty($data['destination_ids'])) $changes['destination_ids'] = ['Destinations', ['destination_ids'=>[]]];
        $suggestions = [];
        foreach ($changes as $key=>[$label,$override]) {
            $candidate = $override + $data;
            $query = (new ManagerList($candidate))->scopedTours();
            if ($key === 'duration_days') {
                if (count($changes) === 1 && empty($data['category_ids'])) {
                    $query = TourPackage::where('status','published')->where('no_robots',false);
                }
                $days = $query->where('duration_days','>',0)->selectRaw('duration_days, COUNT(*) AS total')
                    ->groupBy('duration_days')->orderByRaw('ABS(duration_days - ?) ASC', [(int)$data[$key]])
                    ->limit(2)->get();
                foreach ($days as $day) {
                    $suggestions[] = ['label'=>"Set duration to {$day->duration_days} day".($day->duration_days == 1 ? "" : "s"), 'count'=>(int)$day->total,
                        'changes'=>[$key=>$day->duration_days]];
                }
            } elseif ($total = $query->count()) {
                $suggestions[] = ['label'=>"Clear $label", 'count'=>$total, 'changes'=>[$key=>null]];
            }
            if (count($suggestions) >= 3) break;
        }
        if (! $suggestions && isset($changes['destination_ids']) && count($changes)>2) {
            unset($changes['destination_ids']);
            $only = $data;
            foreach ($changes as $key=>[$label,$override]) {
                if (isset($override['category_ids'])) {
                    $only['category_ids'] = array_values(array_intersect($only['category_ids'] ?? [],$override['category_ids']));
                } else $only[$key] = null;
            }
            if ($total = (new ManagerList($only))->scopedTours()->count()) {
                $suggestions[] = ['label'=>'Keep destinations and clear other visible filters', 'count'=>$total,
                    'changes'=>array_fill_keys(array_keys($changes),null)];
            }
        }
        return $suggestions;
    }
}
