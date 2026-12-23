<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Models\Destination;
use App\Models\Setting;
use App\Models\TourCategory;
use App\Pricing\LevelCatalog;
use App\Services\ListingTitles;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use App\MediaLibrary\CustomUrlGenerator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LevelCatalog::class, function ($app) {
            return LevelCatalog::fromConfig(config('tour.level_catalog'));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Media::saving(function (Media $media) {
            $media->disk = 'public';
        });
        View::composer('frontend.layouts.app', function ($view) {
            $meta = [
                'title' => 'Afro-Vertex Tours & Safaris',
                'description' => 'Discover the best safaris, climbs, and beach holidays in East Africa.',
                'keywords' => 'safari, kilimanjaro, zanzibar, tanzania tours, africa travel',
                'og_image' => asset('asset/img/og-default.jpg'),
                'canonical'   => request()->url(),
            ];

            // Override for specific routes/pages
            if (request()->routeIs('blog.index')) {
                $meta['title'] = Setting::get('blog_meta_title') ?: 'Blog & Travel Stories | Afro-Vertex Tours & Safaris';
                $meta['description'] = Setting::get('blog_meta_description') ?: 'Read our latest travel stories, safari tips, Kilimanjaro climbing guides, Zanzibar beach advice, and more.';
                $meta['keywords'] = 'travel blog, safari tips, kilimanjaro guide, tanzania travel, africa adventures';
                $meta['canonical']   = route('blog.index'); // always point to clean /blog
            } elseif (request()->routeIs('tours.index')) {
                $activeCategory = request()->route('categorySlug')
                    ? TourCategory::where('slug', request()->route('categorySlug'))->first()
                    : (request()->filled('category') ? TourCategory::where('slug', request('category'))->first() : null);
                if ($activeCategory) {
                    $meta['title'] = $activeCategory->meta_title ?: ($activeCategory->name . ' Tours | Afro-Vertex Tours & Safaris');
                    $meta['description'] = $activeCategory->meta_description ?: ($activeCategory->description ?: 'Explore ' . $activeCategory->name . ' tours and safaris with Afro-Vertex Tours & Safaris.');
                } else {
                    $listingTitle = ListingTitles::override('tours_listing_title')
                        ?: (Setting::get('tours_page_heading') ?: ListingTitles::title('tours_listing_title', 'Our Best All Tours & Safaris Packages'));
                    $meta['title'] = ListingTitles::override('tours_meta_title') ?: ($listingTitle . ' | Afro-Vertex Tours & Safaris');
                    $meta['description'] = ListingTitles::override('tours_meta_description') ?: 'Explore our wide range of Africa safaris, Kilimanjaro climbs, Zanzibar beaches, and group departures.';
                }
                $meta['keywords'] = ListingTitles::override('tours_meta_keywords') ?: 'africa safaris, kilimanjaro trekking, zanzibar tours, tanzania travel packages';
                $meta['canonical']   = route('tours.index');
            } elseif (request()->routeIs('destinations.index')) {
                $meta['title'] = Setting::get('destinations_meta_title') ?: 'Destinations | Afro-Vertex Tours & Safaris';
                $meta['description'] = Setting::get('destinations_meta_description') ?: 'Discover East Africa\'s most breathtaking destinations - Serengeti, Ngorongoro, Zanzibar, Kilimanjaro, and more.';
                $meta['keywords'] = 'serengeti national park, ngorongoro crater, zanzibar islands, kilimanjaro, east africa destinations';
                $meta['canonical']   = route('destinations.index');
            } elseif (request()->routeIs('accommodations.index')) {
                $meta['title'] = Setting::get('accommodations_meta_title') ?: 'Accommodations | Afro-Vertex Tours & Safaris';
                $meta['description'] = Setting::get('accommodations_meta_description') ?: 'Explore handpicked lodges, camps and hotels for your East Africa safari with Afro-Vertex Tours & Safaris.';
                $meta['keywords'] = 'Tanzania safari lodges, camps, hotels, East Africa accommodation';
                $meta['canonical'] = route('accommodations.index');
            } elseif (request()->routeIs('pages.index')) {
                // Editable SEO overrides are kept separate from the public H1;
                // when no override exists, the browser title follows that heading.
                $meta['title'] = ListingTitles::override('pages_listing_meta_title')
                    ?: ListingTitles::title('pages_listing_title', 'Travel Information') . ' | Afro-Vertex Tours & Safaris';
                $meta['description'] = ListingTitles::override('pages_listing_meta_description')
                    ?: 'Booking terms, refund and privacy policies, contact details and everything else you need to know before travelling with Afro-Vertex Tours & Safaris.';
                $meta['keywords'] = ListingTitles::override('pages_listing_meta_keywords')
                    ?: 'booking terms, refund policy, privacy policy, travel information, tanzania safari faq';
                $meta['canonical']   = route('pages.index'); // always point to clean /pages
            }
            elseif (request()->routeIs('home')) {
                $meta['title'] = trim((string) Setting::get('home_meta_title'))
                    ?: Setting::get('site_name', 'Afro-Vertex Tours & Safaris') . ' | East Africa Safaris, Climbs & Beach Tours';
                $meta['description'] = trim((string) Setting::get('meta_description'))
                    ?: 'Discover Tanzania safaris, Kilimanjaro climbs, Zanzibar beaches and gorilla trekking with Afro-Vertex Tours.';
                $meta['og_image'] = Setting::imageUrl('hero_image_id') ?: asset('front-end/html/assets/img/avt-hero.webp');
                $meta['keywords'] = 'safari, kilimanjaro, zanzibar, tanzania tours, africa travel';
                $meta['canonical']   = route('home');
            }

            $tanzaniaDestinations = Destination::where('country_code', 'TZ')
                                               ->orderBy('order')
                                               ->orderBy('name')
                                               ->take(6)
                                               ->get();

            $otherDestinations = Destination::where('country_code', '!=', 'TZ')
                                            ->orderBy('country_code')
                                            ->orderBy('order')
                                            ->orderBy('name')
                                            ->take(6)
                                            ->get();

            // Categories shown in the header's "All Tours" dropdown (replacing the
            // former Activities mega-menu) and the footer's tour-listing links
            // (Tanzania Tours, Kenya Safari, Kilimanjaro Climbing Package, etc.) —
            // only categories that actually have at least one published tour, so
            // neither menu ever links to an empty listing page. Data-driven rather
            // than hardcoded, so adding a category in the admin automatically makes
            // it appear in both places. Same query shared under both variable names
            // rather than run twice for what's the same data. Scoped to the
            // public listing categories — group rows (country/region/…) are
            // tour-form dropdown options, not menu links.
            $tourCategoriesForNav = TourCategory::withPublishedTours()
                ->where('type', TourCategory::TYPE_CATEGORY)
                ->orderBy('order')
                ->orderBy('name')
                ->get();

            $view->with([
                'meta'=> $meta,
                'tanzaniaDestinations' => $tanzaniaDestinations,
                'otherDestinations'    => $otherDestinations,
                'footerTourCategories' => $tourCategoriesForNav,
                'navTourCategories' => $tourCategoriesForNav,
            ]);
        });
    }
}
