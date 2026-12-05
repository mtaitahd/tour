<?php

namespace App\Support;

use App\Models\GalleryImage;
use App\Models\Setting;
use App\Models\TourPackage;

class HomepageAtlas
{
    public static function countries(): array
    {
        $overrides = collect(Setting::json('landing_atlas_countries'));
        $codes = ['tanzania' => 'TZ', 'kenya' => 'KE', 'uganda' => 'UG', 'rwanda' => 'RW'];
        $countries = LandingDefaults::rows('atlas');

        foreach ($countries as $index => &$country) {
            $id = $country['id'];
            $override = $overrides->firstWhere('id', $id) ?? [];
            $country = array_replace($country, array_filter($override, fn ($value) => filled($value)));
            if (!empty($override['photo_image_id'])) {
                $image = GalleryImage::find($override['photo_image_id']);
                if ($image) {
                    $country['heroImage'] = $image->largeUrl();
                }
            }

            // Keep the public explorer renderable even if an old or partial setting
            // row is missing fields that its Blade and JavaScript depend on.
            $country['rank'] = (int) ($country['rank'] ?? ($index + 1));
            $country['destinations'] = is_array($country['destinations'] ?? null)
                ? array_values($country['destinations'])
                : [];
            $country['continentLabel'] = $override['continentLabel'] ?? 'Africa';
            $country['primaryLabel'] = ($override['primaryLabel'] ?? '') ?: 'Explore '.$country['name'].' Safaris';
            $country['secondaryLabel'] = ($override['secondaryLabel'] ?? '') ?: 'Country Guide';
            $countryCode = $codes[$id] ?? null;
            $country['tourCount'] = TourPackage::where('status', 'published')
                ->where(function ($query) use ($id, $countryCode) {
                    $query->whereHas('categories', fn ($category) => $category->where('type', 'country')
                        ->whereRaw('LOWER(name) = ?', [strtolower($id)]));

                    if ($countryCode !== null) {
                        $query->orWhereHas('destinations', fn ($destination) => $destination->where('country_code', $countryCode));
                    }
                })->count();
        }
        unset($country);

        return $countries;
    }
}
