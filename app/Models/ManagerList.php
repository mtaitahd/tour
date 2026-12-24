<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ManagerList extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'slug', 'content_type', 'caption', 'introduction',
        'category_ids', 'destination_ids', 'duration_days', 'physical_rating', 'tour_level',
        'available_months', 'activity_ids', 'page_ids', 'faqs', 'meta_title', 'meta_description',
        'meta_keywords', 'no_robots', 'status', 'order', 'is_new',
    ];

    protected $casts = [
        'is_new' => 'boolean',
        'category_ids' => 'array',
        'destination_ids' => 'array',
        'duration_days' => 'integer',
        'available_months' => 'array',
        'activity_ids' => 'array',
        'page_ids' => 'array',
        'faqs' => 'array',
        'no_robots' => 'boolean',
    ];

    /**
     * The published tours this listing is allowed to show.
     *
     * category_ids holds ids from every tour_categories group. The ids are
     * grouped by their type: a tour must match every selected group (AND across
     * country / region / tour type / duration / listing categories), and can
     * match any selected option inside a group (OR). destination_ids are applied
     * as an additional scope, matching any selected park/destination. This lets
     * a Rubondo list include only tours linked to Rubondo, with optional category
     * groups narrowing it further.
     *
     * A listing with nothing selected scopes to no tours at all, matching the
     * previous placeholder-id behaviour instead of accidentally widening to
     * every tour on the site.
     */
    public function scopedTours(): Builder
    {
        $query = TourPackage::where('status', 'published')->where('no_robots', false);
        $destinationIds = array_values(array_filter(array_map('intval', $this->destination_ids ?: [])));

        $idsByGroup = TourCategory::whereIn('id', $this->category_ids ?: [0])
            ->get(['id', 'type'])
            ->groupBy('type')
            ->map(fn ($categories) => $categories->pluck('id')->all());

        $hasOtherCriteria = $this->duration_days || $this->physical_rating || $this->tour_level
            || ! empty($this->available_months) || ! empty($this->activity_ids);

        if ($idsByGroup->isEmpty() && empty($destinationIds) && ! $hasOtherCriteria) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $tours) use ($idsByGroup, $destinationIds) {
            foreach ($idsByGroup as $ids) {
                $tours->whereHas('categories', fn (Builder $categories) => $categories->whereIn('tour_categories.id', $ids));
            }
            if ($destinationIds) {
                $tours->whereHas('destinations', fn (Builder $destinations) => $destinations->whereIn('destinations.id', $destinationIds));
            }
        })
            ->when($this->duration_days, fn (Builder $tours) => $tours->where('duration_days', $this->duration_days))
            ->when($this->physical_rating, fn (Builder $tours) => $tours->where('physical_rating', $this->physical_rating))
            ->when($this->tour_level, fn (Builder $tours) => $tours->where('tour_level', $this->tour_level))
            ->when(! empty($this->available_months), function (Builder $tours) {
                $months = array_values(array_unique(array_map('intval', $this->available_months)));
                $tours->where(function (Builder $monthQuery) use ($months) {
                    foreach ($months as $month) {
                        $monthQuery->orWhereJsonContains('available_months', $month)
                            ->orWhereNull('available_months')
                            ->orWhere('available_months', '[]');
                    }
                });
            })
            ->when(! empty($this->activity_ids), fn (Builder $tours) => $tours->whereHas('activities', fn (Builder $activities) => $activities->whereIn('activities.id', $this->activity_ids)));
    }
}
