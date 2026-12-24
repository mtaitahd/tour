        <h5 class="card-title">Tour Package Criteria</h5>
        <div class="row mb-3">
            <label class="col-md-2 col-form-label">Destinations</label>
            <div class="col-md-10">
                <div class="destination-checkbox-dropdown">
                    <button type="button" class="form-select text-start destinations-dropdown-toggle" onclick="this.parentElement.classList.toggle('open')"><span class="destinations-selection-label">Select destinations this list includes...</span><i class="bi bi-chevron-down"></i></button>
                    <div class="destination-checkbox-panel">
                        @forelse($destinations as $destination)
                            <label class="form-check destination-checkbox-item"><input class="form-check-input destination-checkbox" type="checkbox" name="destination_ids[]" value="{{ $destination->id }}" @checked(in_array((string) $destination->id, $selectedDestinations, true))><span class="form-check-label">{{ $destination->name }} <small class="text-muted">({{ $destination->country_code }})</small></span></label>
                        @empty <p class="text-muted mb-0">No destinations available.</p> @endforelse
                    </div>
                </div>
                <small class="text-muted">Select multiple destinations, for example Rubondo Island.</small>
            </div>
        </div>
        <style>
            .destination-checkbox-dropdown{position:relative}.destination-checkbox-panel{display:none;position:absolute;z-index:30;top:100%;left:0;right:0;margin-top:2px;max-height:240px;overflow-y:auto;border:1px solid #dce3ea;border-radius:8px;background:#fff;padding:10px 12px;box-shadow:0 8px 24px rgba(0,0,0,.12)}
            .destination-checkbox-dropdown.open .destination-checkbox-panel{display:block}.destination-checkbox-item{margin-bottom:4px}
        </style>
        <div class="row mb-3"><label class="col-md-2 col-form-label">Duration (Days)</label><div class="col-md-10"><input type="number" name="duration_days" min="1" class="form-control" value="{{ old('duration_days', $managerList->duration_days) }}"><small class="text-muted">Leave empty to include tours of any length.</small></div></div>
        <div class="row mb-3"><label class="col-md-2 col-form-label">Tour Categories</label><div class="col-md-10">
            <div class="row g-3">
                @foreach(\App\Models\TourCategory::FORM_GROUPS as $type => $label)
                    <div class="col-md-6 col-xl-3">
                        <label class="form-label fw-semibold">{{ $label }}</label>
                        <div class="input-group">
                            <select name="group_category[{{ $type }}]" class="form-select">
                                <option value="">Select {{ $label }}</option>
                                @foreach($categoryGroups[$type] ?? [] as $category)<option value="{{ $category->id }}" @selected((string) $selectedCategoryByType->get($type) === (string) $category->id)>{{ $category->name }}</option>@endforeach
                            </select>
                            <button type="button" class="btn btn-outline-primary" data-list-add-category="{{ $type }}" data-list-add-label="Add {{ $label }}" title="Add {{ $label }}"><i class="bi bi-plus-circle"></i></button>
                        </div>
                    </div>
                @endforeach
                <div class="col-md-6 col-xl-3"><label class="form-label fw-semibold">Physical Rating</label><select name="physical_rating" class="form-select"><option value="">Any rating</option>@foreach(['relaxing'=>'Relaxing','easy'=>'Easy','moderate'=>'Moderate','complex'=>'Complex','super_complex'=>'Super Complex'] as $value=>$label)<option value="{{ $value }}" @selected(old('physical_rating', $managerList->physical_rating) === $value)>{{ $label }}</option>@endforeach</select></div>
                <div class="col-md-6 col-xl-3"><label class="form-label fw-semibold">Tour Level</label><select name="tour_level" class="form-select"><option value="">Any level</option>@foreach(['budget_camping'=>'Camping','budget_lodge'=>'Budget','mid_range'=>'Mid-Range','luxury'=>'Luxury'] as $value=>$label)<option value="{{ $value }}" @selected(old('tour_level', $managerList->tour_level) === $value)>{{ $label }}</option>@endforeach</select></div>
            </div>
            <small class="text-muted">These are the same options used in the Tour Package form. A package must match every criterion you select.</small>
            @foreach($selectedLegacyCategories as $category)<input type="hidden" name="category_ids[]" value="{{ $category->id }}">@endforeach
        </div></div>
        <div class="row mb-3"><label class="col-md-2 col-form-label">Available Months</label><div class="col-md-10">
            <label class="form-check mb-2"><input class="form-check-input" type="checkbox" data-select-all-list-months><span class="form-check-label fw-semibold">Select all months</span></label>
            <div class="row g-2">@foreach(\App\Models\TourPackage::MONTHS as $number => $month)<div class="col-6 col-md-4 col-lg-3"><label class="form-check"><input class="form-check-input" type="checkbox" name="available_months[]" value="{{ $number }}" @checked(in_array($number, $selectedMonths, true))><span class="form-check-label">{{ $month }}</span></label></div>@endforeach</div>
            <small class="text-muted">Select one or more months; matching tours available all year are included too.</small>
        </div></div>
        <div class="row mb-3"><label class="col-md-2 col-form-label">Activities</label><div class="col-md-10">
            <label class="form-check mb-2"><input class="form-check-input" type="checkbox" data-select-all-list-activities><span class="form-check-label fw-semibold">Select all</span></label>
            <div class="row g-2">@forelse($activities as $activity)<div class="col-6 col-md-4 col-lg-3"><label class="form-check"><input class="form-check-input" type="checkbox" name="activity_ids[]" value="{{ $activity->id }}" @checked(in_array($activity->id, $selectedActivities, true))><span class="form-check-label">{{ $activity->name }}</span></label></div>@empty<p class="text-muted">No activities available.</p>@endforelse</div>
            <small class="text-muted">Select one or more activities. Choose at least one listing criterion above.</small>
        </div></div>
<div data-tour-matches class="border rounded p-3 mb-3" role="status" aria-live="polite"></div>
