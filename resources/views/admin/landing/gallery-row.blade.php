@php
  $galleryNumber = is_numeric($rowIndex) ? ((int) $rowIndex + 1) : 'New';
  $photo = $row ?? [];
@endphp
<div class="col" data-row data-gallery-item>
  <article class="card h-100 border shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center gap-2">
      <strong class="text-primary" data-gallery-number>Gallery Photo #{{ $galleryNumber }}</strong>
      <button type="button" class="btn btn-sm btn-outline-danger" data-remove-row>
        <i class="bi bi-trash me-1" aria-hidden="true"></i>Remove Photo
      </button>
    </div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-5">
          <label class="form-label fw-semibold">Current Photo</label>
          <x-media-picker
            name="settings[{{ $key }}][{{ $rowIndex }}][photo_image_id]"
            :selected="$photo['photo_image_id'] ?? null"
            label="Replace Photo"
          />
          <small class="text-muted d-block mt-2">The selected photo is previewed here. Use Replace Photo to choose another image.</small>
        </div>
        <div class="col-md-7">
          <div class="mb-3">
            <label class="form-label" for="gallery-alt-{{ $rowIndex }}">Image Alt Text</label>
            <input class="form-control" id="gallery-alt-{{ $rowIndex }}" type="text"
                   name="settings[{{ $key }}][{{ $rowIndex }}][alt]"
                   value="{{ $photo['alt'] ?? '' }}" placeholder="Describe the photo for accessibility">
          </div>
          <div class="mb-3">
            <label class="form-label" for="gallery-caption-{{ $rowIndex }}">Caption</label>
            <input class="form-control" id="gallery-caption-{{ $rowIndex }}" type="text"
                   name="settings[{{ $key }}][{{ $rowIndex }}][caption]"
                   value="{{ $photo['caption'] ?? '' }}" placeholder="Enter the photo caption">
          </div>
          <div class="row g-2">
            <div class="col-sm-6">
              <label class="form-label" for="gallery-country-{{ $rowIndex }}">Country</label>
              <input class="form-control" id="gallery-country-{{ $rowIndex }}" type="text"
                     name="settings[{{ $key }}][{{ $rowIndex }}][country]"
                     value="{{ $photo['country'] ?? '' }}" placeholder="e.g. Tanzania">
            </div>
            <div class="col-sm-6">
              <label class="form-label" for="gallery-destination-{{ $rowIndex }}">Destination</label>
              <input class="form-control" id="gallery-destination-{{ $rowIndex }}" type="text"
                     name="settings[{{ $key }}][{{ $rowIndex }}][destination]"
                     value="{{ $photo['destination'] ?? '' }}" placeholder="e.g. Serengeti">
            </div>
          </div>
          <div class="mt-3">
            <label class="form-label" for="gallery-category-{{ $rowIndex }}">Category</label>
            <input class="form-control" id="gallery-category-{{ $rowIndex }}" type="text"
                   name="settings[{{ $key }}][{{ $rowIndex }}][category]"
                   value="{{ $photo['category'] ?? '' }}" placeholder="e.g. Wildlife, Beaches, Mountains">
          </div>
        </div>
      </div>
    </div>
  </article>
</div>
