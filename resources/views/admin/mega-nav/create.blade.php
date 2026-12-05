@extends('admin.layouts.app')
@section('title', 'Add Mega Nav Item')

@section('content')
  @php($parentMenuNames = collect($parents)->pluck('label')->implode(' / '))
  <div class="pagetitle">
    <h1>Add Mega Nav Item</h1>
    <nav>
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ route('admin.mega-nav.index') }}">Mega Nav</a></li>
        <li class="breadcrumb-item active">Add</li>
      </ol>
    </nav>
  </div>

  <section class="section">
    <div class="row">
      <div class="col-lg-12">
        <div class="card">
          <div class="card-body">
            <h5 class="card-title">New Mega Nav Item</h5>

            @if ($errors->any())
              <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <ul class="mb-0">
                  @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                  @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
              </div>
            @endif

            <form method="POST" action="{{ route('admin.mega-nav.store') }}" autocomplete="off">
              @csrf

              <div class="row mb-3">
                <label class="col-sm-2 col-form-label">Parent Menu <span class="text-danger">*</span></label>
                <div class="col-sm-10">
                  <select name="parent_menu_key" class="form-select" required>
                    <option value="">— Select parent menu —</option>
                    @foreach ($parents as $key => $def)
                      <option value="{{ $key }}" {{ old('parent_menu_key') === $key ? 'selected' : '' }}>
                        {{ $def['label'] }}
                      </option>
                    @endforeach
                  </select>
                  <small class="text-muted">Choose the current top-level menu: {{ $parentMenuNames }}.</small>
                </div>
              </div>

              <div class="row mb-3">
                <label class="col-sm-2 col-form-label">Left Panel Title <span class="text-danger">*</span></label>
                <div class="col-sm-10">
                  <input type="text" name="menu_label" class="form-control" maxlength="120" required
                         placeholder="Enter the menu item name"
                         value="{{ old('menu_label') }}">
                  <small class="text-muted">Shown in the left column of the mega menu.</small>
                </div>
              </div>

              <div class="row mb-3">
                <label class="col-sm-2 col-form-label">Middle Heading <span class="text-danger">*</span></label>
                <div class="col-sm-10">
                  <input type="text" name="heading" class="form-control" maxlength="255" required
                         placeholder="Enter the heading"
                         value="{{ old('heading') }}">
                  <small class="text-muted">The heading shown at the top of the middle column.</small>
                </div>
              </div>

              <div class="row mb-3">
                <label class="col-sm-2 col-form-label">Short Description <span class="text-danger">*</span></label>
                <div class="col-sm-10">
                  <textarea name="short_description" class="form-control" rows="3" maxlength="500" required
                            placeholder="Write a short description for this menu item.">{{ old('short_description') }}</textarea>
                </div>
              </div>

              <div class="row mb-3">
                <label class="col-sm-2 col-form-label">Link URL <span class="text-danger">*</span></label>
                <div class="col-sm-10">
                  <input type="url" name="button_url_override" class="form-control" maxlength="2048" required
                         placeholder="Enter the destination URL"
                         value="{{ old('button_url_override') }}">
                  <small class="text-muted">Where this item links to, e.g. a tour page.</small>
                </div>
              </div>

              <div class="row mb-3">
                <label class="col-sm-2 col-form-label">CTA Button Label</label>
                <div class="col-sm-10">
                  <input type="text" name="button_label" class="form-control" maxlength="120"
                         placeholder="Enter button text (optional)"
                         value="{{ old('button_label') }}">
                  <small class="text-muted">Defaults to "Read More" if left blank.</small>
                </div>
              </div>

              <div class="row mb-3">
                <label class="col-sm-2 col-form-label">Image <span class="text-danger">*</span></label>
                <div class="col-sm-10">
                  <x-media-picker
                      name="image_id"
                      :selected="old('image_id')"
                      label="Select Mega Nav Image"
                  />
                  <small class="text-muted d-block mt-1">Large image shown in the right column of the mega menu.</small>
                </div>
              </div>

              <div class="row mb-3">
                <label class="col-sm-2 col-form-label">Badge</label>
                <div class="col-sm-10">
                  <input type="text" name="badge_text" class="form-control" maxlength="40"
                         placeholder="Enter a badge (optional)"
                         value="{{ old('badge_text') }}">
                  <small class="text-muted">Optional small pill shown next to the title.</small>
                </div>
              </div>

              <div class="row mb-3">
                <label class="col-sm-2 col-form-label">Display Order</label>
                <div class="col-sm-10">
                  <input type="number" name="display_order" class="form-control w-25" min="0" max="9999"
                         value="{{ old('display_order', 0) }}">
                  <small>Lower number = appears higher in the menu.</small>
                </div>
              </div>

              <div class="row mb-3">
                <label class="col-sm-2 col-form-label"></label>
                <div class="col-sm-10">
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1"
                           id="is_active" {{ old('is_active', 1) ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_active">Show in Mega Menu</label>
                  </div>
                </div>
              </div>

              <div class="row mb-3">
                <label class="col-sm-2 col-form-label"></label>
                <div class="col-sm-10">
                  <button type="submit" class="btn btn-primary">Add Mega Nav Item</button>
                  <a href="{{ route('admin.mega-nav.index') }}" class="btn btn-secondary ms-2">Cancel</a>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </section>
@endsection
