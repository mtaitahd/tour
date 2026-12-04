@extends('admin.layouts.app')
@section('title', $managerList->exists ? 'Edit Listing' : 'Add Listing')

@section('content')
@php
    $editing = $managerList->exists;
    $selectedCategories = collect(old('category_ids', $managerList->category_ids ?? []))->map(fn ($id) => (string) $id)->all();
    $selectedDestinations = collect(old('destination_ids', $managerList->destination_ids ?? []))->map(fn ($id) => (string) $id)->all();
    $selectedCategoryByType = collect($categoryGroups)->mapWithKeys(function ($group, $type) use ($selectedCategories) {
        return [$type => $group->first(fn ($category) => in_array((string) $category->id, $selectedCategories, true))?->id];
    });
    $selectedLegacyCategories = ($categoryGroups[\App\Models\TourCategory::TYPE_CATEGORY] ?? collect())
        ->filter(fn ($category) => in_array((string) $category->id, $selectedCategories, true));
    $selectedMonths = array_map('intval', old('available_months', $managerList->available_months ?? []));
    $selectedActivities = array_map('intval', old('activity_ids', $managerList->activity_ids ?? []));
    $selectedPages = collect(old('page_ids', $managerList->page_ids ?? []))->map(fn ($id) => (string) $id)->all();
    $faqs = old('faqs', $managerList->faqs ?: [['question' => '', 'answer' => '']]);
@endphp
<div class="pagetitle"><h1>{{ $editing ? 'Edit' : 'Create' }} {{ $listType === 'tours' ? 'Tour' : 'Page' }} List</h1><nav><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li><li class="breadcrumb-item"><a href="{{ $listType === 'tours' ? route('admin.manager-lists.tours') : route('admin.manager-lists.pages') }}">{{ $listType === 'tours' ? 'Manager Tour Lists' : 'Manager Page Lists' }}</a></li><li class="breadcrumb-item active">{{ $editing ? 'Edit' : 'Create' }}</li></ol></nav></div>
<section class="section"><div class="card"><div class="card-body">
    @if($errors->any())<div class="alert alert-danger mt-3"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form id="manager-list-form" method="POST" action="{{ $editing ? route('admin.manager-lists.update', $managerList) : route('admin.manager-lists.store') }}" class="mt-3">
        @csrf @if($editing) @method('PUT') @endif
        <h5 class="card-title">Listing content</h5>
        <div class="row mb-3"><label class="col-md-2 col-form-label">Title *</label><div class="col-md-10"><input class="form-control" name="title" value="{{ old('title', $managerList->title) }}" required maxlength="255"></div></div>
        <div class="row mb-3"><label class="col-md-2 col-form-label">URL slug</label><div class="col-md-10"><input class="form-control" name="slug" value="{{ old('slug', $managerList->slug) }}" placeholder="Auto-created from title"><small class="text-muted">Public URL: {{ url('/collections') }}/your-slug</small></div></div>
        <input type="hidden" name="content_type" value="{{ $listType }}">
        <div class="alert alert-info"><strong>List type:</strong> {{ $listType === 'tours' ? 'Published tours matching the destinations and package categories selected below' : 'Selected pages only' }}</div>
        <div class="row mb-3"><label class="col-md-2 col-form-label">Caption</label><div class="col-md-10"><input class="form-control" name="caption" value="{{ old('caption', $managerList->caption) }}" placeholder="Our Best All Tours & Safaris Packages"></div></div>
        <div class="row mb-3"><label class="col-md-2 col-form-label">Introduction</label><div class="col-md-10"><textarea class="form-control tinymce-editor" name="introduction" rows="8">{{ old('introduction', $managerList->introduction) }}</textarea><small class="text-muted">Write the descriptive content shown around the card listing.</small></div></div>

        @if($listType === 'tours')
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
        @else<div class="row mb-3"><label class="col-md-2 col-form-label">Pages to display *</label><div class="col-md-10">
            <div class="border rounded p-3" style="max-height:240px;overflow:auto">@forelse($pages as $page)<label class="d-block mb-2"><input type="checkbox" name="page_ids[]" value="{{ $page->id }}" @checked(in_array((string) $page->id, $selectedPages, true))> {{ $page->title }} <small class="text-muted">/{{ $page->slug }}</small></label>@empty<p class="text-muted mb-0">No published pages are available.</p>@endforelse</div>
            <small class="text-muted">Page lists contain only the pages selected here; tour records are never shown.</small>
        </div></div>@endif

        <hr><div class="d-flex justify-content-between align-items-center"><h5 class="card-title mb-2">Frequently asked questions</h5><button type="button" class="btn btn-sm btn-outline-primary" id="add-faq">Add FAQ</button></div>
        <div id="faq-list">@foreach($faqs as $index => $faq)<div class="border rounded p-3 mb-3 faq-row"><div class="d-flex justify-content-between"><strong>FAQ</strong><button class="btn btn-sm btn-outline-danger remove-faq" type="button">Remove</button></div><div class="mt-2"><label class="form-label">Question</label><input class="form-control" name="faqs[{{ $index }}][question]" value="{{ $faq['question'] ?? '' }}" maxlength="500"></div><div class="mt-2"><label class="form-label">Answer</label><textarea class="form-control" name="faqs[{{ $index }}][answer]" rows="3">{{ $faq['answer'] ?? '' }}</textarea></div></div>@endforeach</div>

        <hr><h5 class="card-title">Search engine settings</h5>
        <div class="row mb-3"><label class="col-md-2 col-form-label">SEO title</label><div class="col-md-10"><input class="form-control" name="meta_title" value="{{ old('meta_title', $managerList->meta_title) }}" maxlength="255"></div></div>
        <div class="row mb-3"><label class="col-md-2 col-form-label">Meta description</label><div class="col-md-10"><textarea class="form-control" name="meta_description" rows="2" maxlength="500">{{ old('meta_description', $managerList->meta_description) }}</textarea></div></div>
        <div class="row mb-3"><label class="col-md-2 col-form-label">Keywords</label><div class="col-md-10"><input class="form-control" name="meta_keywords" value="{{ old('meta_keywords', $managerList->meta_keywords) }}"></div></div>
        <div class="row mb-3"><label class="col-md-2 col-form-label">Status / order</label><div class="col-md-5"><select class="form-select" name="status"><option value="draft" @selected(old('status', $managerList->status) === 'draft')>Draft</option><option value="published" @selected(old('status', $managerList->status) === 'published')>Published</option></select></div><div class="col-md-5"><input type="number" min="0" class="form-control" name="order" value="{{ old('order', $managerList->order ?? 0) }}" placeholder="Display order"></div></div>
        <div class="form-check mb-4"><input type="hidden" name="no_robots" value="0"><input class="form-check-input" type="checkbox" name="no_robots" value="1" id="no-robots" @checked(old('no_robots', $managerList->no_robots))><label class="form-check-label" for="no-robots">Keep this listing out of search engines</label></div>
        <div class="d-flex gap-2"><button class="btn btn-primary" type="submit">{{ $editing ? 'Save List' : 'Create List' }}</button><a class="btn btn-outline-secondary" href="{{ $listType === 'tours' ? route('admin.manager-lists.tours') : route('admin.manager-lists.pages') }}">Cancel</a></div>
    </form>
    @if($listType === 'tours')
    <div class="modal fade" id="listingQuickAddCategoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
            <form id="listingQuickAddCategoryForm">
                <div class="modal-header"><h5 class="modal-title" id="listingQuickAddCategoryTitle">Add Category</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body"><input type="hidden" id="listingQuickAddCategoryType"><label class="form-label fw-semibold">Name <span class="text-danger">*</span></label><input type="text" id="listingQuickAddCategoryName" class="form-control" required maxlength="255" placeholder="Enter a name" autocomplete="off"><div class="text-danger small mt-1" id="listingQuickAddCategoryError" hidden></div></div>
                <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary" id="listingQuickAddCategorySubmit"><span class="spinner-border spinner-border-sm me-1" hidden></span>Add</button></div>
            </form>
        </div></div>
    </div>
    @endif
</div></div></section>
<template id="faq-template"><div class="border rounded p-3 mb-3 faq-row"><div class="d-flex justify-content-between"><strong>FAQ</strong><button class="btn btn-sm btn-outline-danger remove-faq" type="button">Remove</button></div><div class="mt-2"><label class="form-label">Question</label><input class="form-control" data-name="question" maxlength="500"></div><div class="mt-2"><label class="form-label">Answer</label><textarea class="form-control" data-name="answer" rows="3"></textarea></div></div></template>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const list = document.getElementById('faq-list');
    document.getElementById('add-faq').addEventListener('click', function () {
        const index = list.querySelectorAll('.faq-row').length;
        const row = document.getElementById('faq-template').content.firstElementChild.cloneNode(true);
        row.querySelectorAll('[data-name]').forEach(input => input.name = 'faqs[' + index + '][' + input.dataset.name + ']'); list.appendChild(row);
    });
    list.addEventListener('click', event => { if (event.target.closest('.remove-faq')) { event.target.closest('.faq-row').remove(); } });
    const bindSelectAll = (toggleSelector, itemSelector) => {
        const toggle = document.querySelector(toggleSelector);
        const items = Array.from(document.querySelectorAll(itemSelector));
        if (!toggle || !items.length) return;
        const sync = () => {
            const selected = items.filter(item => item.checked).length;
            toggle.checked = selected === items.length;
            toggle.indeterminate = selected > 0 && selected < items.length;
        };
        toggle.addEventListener('change', () => { items.forEach(item => item.checked = toggle.checked); sync(); });
        items.forEach(item => item.addEventListener('change', sync));
        sync();
    };
    bindSelectAll('[data-select-all-list-months]', 'input[name="available_months[]"]');
    bindSelectAll('[data-select-all-list-activities]', 'input[name="activity_ids[]"]');

    const modalElement = document.getElementById('listingQuickAddCategoryModal');
    const quickAddForm = document.getElementById('listingQuickAddCategoryForm');
    if (modalElement && quickAddForm) {
        const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
        const typeInput = document.getElementById('listingQuickAddCategoryType');
        const nameInput = document.getElementById('listingQuickAddCategoryName');
        const title = document.getElementById('listingQuickAddCategoryTitle');
        const error = document.getElementById('listingQuickAddCategoryError');
        const submit = document.getElementById('listingQuickAddCategorySubmit');
        const spinner = submit.querySelector('.spinner-border');

        document.querySelectorAll('[data-list-add-category]').forEach(button => {
            button.addEventListener('click', () => {
                typeInput.value = button.dataset.listAddCategory;
                title.textContent = button.dataset.listAddLabel;
                nameInput.value = '';
                error.hidden = true;
                error.textContent = '';
                modal.show();
                setTimeout(() => nameInput.focus(), 200);
            });
        });

        quickAddForm.addEventListener('submit', async event => {
            event.preventDefault();
            error.hidden = true;
            spinner.hidden = false;
            submit.disabled = true;
            try {
                const token = document.querySelector('#manager-list-form input[name="_token"]')?.value || '';
                const response = await fetch('{{ route('admin.tour-categories.quick-add') }}', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest'},
                    body: JSON.stringify({type: typeInput.value, name: nameInput.value})
                });
                const data = await response.json();
                if (!response.ok) {
                    error.textContent = data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || 'Could not add this category.');
                    error.hidden = false;
                    return;
                }
                const select = document.querySelector('select[name="group_category[' + typeInput.value + ']"]');
                if (select) {
                    const option = new Option(data.name, data.id, true, true);
                    select.add(option);
                }
                modal.hide();
            } catch (e) {
                error.textContent = 'Network error. Please try again.';
                error.hidden = false;
            } finally {
                spinner.hidden = true;
                submit.disabled = false;
            }
        });
    }
});
</script>
@endsection
