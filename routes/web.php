<?php
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Admin\TourPackageController;
use App\Http\Controllers\Admin\MediaLibraryController;
use App\Http\Controllers\Admin\MediaUploadController;
use App\Http\Controllers\Admin\MediaPickerController;
use App\Http\Controllers\Admin\MediaCategoryController;
use App\Http\Controllers\Admin\MediaTagController;
use App\Http\Controllers\Admin\MediaCompressionController;
use App\Http\Controllers\TourController;
use App\Http\Controllers\DestinationController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\BlogPostController;
use App\Http\Controllers\Admin\PageController;
// Aliased: the bare PageController import above is the ADMIN controller (which
// also happens to serve the public /pages/{slug} show action), so the public
// /pages listing needs its own, unambiguous reference.
use App\Http\Controllers\PageController as PublicPageController;
use App\Http\Controllers\ContactController;
use App\Models\Setting;
use App\Models\TourPackage;
use App\Models\BlogPost;
use Illuminate\Support\Facades\Route;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/
// Public routes
Route::get('/', [HomeController::class, 'index'])->name('home');
// Login, Register, Logout routes...
Route::get('/login', [AuthenticatedSessionController::class, 'create'])
    ->middleware('guest')
    ->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware('guest');
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');
// Protected routes
// Unified admin panel home — visible to any authenticated panel member
// (super admin, or editor with at least one sidebar permission).
Route::middleware(['auth', 'panel-access', 'active', 'force-password-change'])->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])
        ->middleware('permission:dashboard')
        ->name('dashboard');
});
// Profile is available to any authenticated panel user after their forced
// password change (if one is outstanding).
Route::middleware(['auth', 'active', 'force-password-change'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('admin.profile.show');
    Route::post('/profile', [ProfileController::class, 'update'])->name('admin.profile.update');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('admin.profile.password');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('admin.profile.avatar');
});
// First-login forced password change (no role required, must stay auth/active only).
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/must-change-password', [\App\Http\Controllers\Auth\MustChangePasswordController::class, 'create'])
        ->name('forced-password-change');
    Route::post('/must-change-password', [\App\Http\Controllers\Auth\MustChangePasswordController::class, 'store']);
});
// Unified Admin panel — super admins implicitly access everything; package
// editors access only the modules their admin has granted (see config/panel.php).
Route::middleware(['auth', 'panel-access', 'active', 'force-password-change'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', function () {
        return redirect(request()->user()->panelHome());
    })->name('dashboard');

    // Package Editor / user account management — controls user permissions,
    // deliberately requiring the dedicated 'users' module.
    Route::middleware('permission:users')->group(function () {
        Route::get('users', [\App\Http\Controllers\Admin\ManageUsersController::class, 'index'])->name('users.index');
        Route::get('users/create', [\App\Http\Controllers\Admin\ManageUsersController::class, 'create'])->name('users.create');
        Route::post('users', [\App\Http\Controllers\Admin\ManageUsersController::class, 'store'])->name('users.store');
        Route::get('users/{user}/edit', [\App\Http\Controllers\Admin\ManageUsersController::class, 'edit'])->name('users.edit');
        Route::patch('users/{user}', [\App\Http\Controllers\Admin\ManageUsersController::class, 'update'])->name('users.update');
        Route::delete('users/{user}', [\App\Http\Controllers\Admin\ManageUsersController::class, 'destroy'])->name('users.destroy');
        Route::post('users/{user}/suspend', [\App\Http\Controllers\Admin\ManageUsersController::class, 'suspend'])->name('users.suspend');
        Route::post('users/{user}/activate', [\App\Http\Controllers\Admin\ManageUsersController::class, 'activate'])->name('users.activate');
        Route::post('users/{user}/reset-password', [\App\Http\Controllers\Admin\ManageUsersController::class, 'resetPassword'])->name('users.reset-password');
        Route::post('users/{user}/permissions', [\App\Http\Controllers\Admin\ManageUsersController::class, 'updatePermissions'])->name('users.permissions');
    });

    Route::middleware('permission:manager-lists')->group(function () {
        Route::get('tour-ai/bulk/{master}/config', [\App\Http\Controllers\Admin\TourBulkController::class,'config'])->name('tour-bulk.config');
        Route::get('tour-ai/bulk/{master}', [\App\Http\Controllers\Admin\TourBulkController::class,'show'])->name('tour-bulk.show');
        Route::post('tour-ai/bulk/{master}', [\App\Http\Controllers\Admin\TourBulkController::class,'process'])->middleware('throttle:120,1')->name('tour-bulk.process');
        Route::prefix('tour-ai')->name('tour-ai.')->controller(\App\Http\Controllers\Admin\TourAiController::class)->group(function () {
            Route::get('/', 'assistant')->name('index');
            Route::post('generate', 'generate')->middleware('throttle:15,1')->name('generate');
            Route::post('review', 'review')->name('review');
            Route::post('save', 'save')->name('save');
        });
        Route::post('manager-lists/matches', [\App\Http\Controllers\Admin\ManagerListController::class, 'matches'])->middleware('throttle:90,1')->name('manager-lists.matches');
        Route::get('manager-lists/tours', [\App\Http\Controllers\Admin\ManagerListController::class, 'tours'])->name('manager-lists.tours');
        Route::get('manager-lists/pages', [\App\Http\Controllers\Admin\ManagerListController::class, 'pages'])->name('manager-lists.pages');
        Route::get('manager-lists/{manager_list}/preview', [\App\Http\Controllers\ManagerListController::class, 'preview'])->name('manager-lists.preview');
        Route::resource('manager-lists', \App\Http\Controllers\Admin\ManagerListController::class)
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
    });

    // ── Static Pages (module: pages) ─────────────────────────────────────
    Route::middleware('permission:pages')->group(function () {
        // NOTE: registered before the 'pages' resource below. The resource
        // declares pages/{page}, which would otherwise also match the literal
        // segments 'site-pages' only if a page row had that id — it cannot — but
        // keeping these first makes the precedence explicit rather than relying
        // on that coincidence.
        //
        // Site Information (About Us, Why Choose Us, Contact Us, Terms and
        // Conditions): edited here instead of under Pages → All Pages. The slug
        // is the identity, so a missing row is a 404 rather than a create form.
        Route::get('site-pages', [\App\Http\Controllers\Admin\SitePageController::class, 'index'])
            ->name('site-pages.index');
        Route::get('site-pages/{slug}/create', [\App\Http\Controllers\Admin\SitePageController::class, 'create'])
            ->name('site-pages.create');
        Route::get('site-pages/{slug}', [\App\Http\Controllers\Admin\SitePageController::class, 'edit'])
            ->name('site-pages.edit');
        Route::post('site-pages/{slug}', [\App\Http\Controllers\Admin\SitePageController::class, 'store'])
            ->name('site-pages.store');
        Route::put('site-pages/{slug}', [\App\Http\Controllers\Admin\SitePageController::class, 'update'])
            ->name('site-pages.update');

        Route::post('pages/drafts/autosave', [PageController::class, 'autosaveDraft'])
            ->name('pages.autosave');
        Route::resource('pages', PageController::class);
        // Dedicated editor for just the About page "Our Story" section
        // (story_title heading + story_gallery images/captions).
        Route::get('our-story', [\App\Http\Controllers\Admin\OurStoryController::class, 'edit'])
            ->name('our-story.edit');
        Route::put('our-story', [\App\Http\Controllers\Admin\OurStoryController::class, 'update'])
            ->name('our-story.update');
    });

    // ── Tours & Packages (module: tours) ────────────────────────────────
    Route::middleware('permission:tours')->group(function () {
        Route::post('location-search', [\App\Http\Controllers\Admin\LocationSearchController::class, '__invoke'])
            ->middleware('throttle:10,1')
            ->name('location-search');
        Route::post('tour-packages/drafts/autosave', [TourPackageController::class, 'autosaveDraft'])
            ->name('tour-packages.autosave');
        Route::resource('tour-packages', TourPackageController::class);
        // Phase 2: server-side price calculator preview (POST-only, throttled).
        Route::post('tour-price-calculator/preview', [\App\Http\Controllers\Admin\TourPriceCalculatorController::class, 'preview'])
            ->name('tour-price-calculator.preview')
            ->middleware('throttle:30,1');
        Route::resource('tour-categories', \App\Http\Controllers\Admin\TourCategoryController::class);
        // AJAX "Add New" used by the grouped dropdowns (+ Add Country, …) on the
        // Add/Edit Tour Package forms. Declared before the resource so it is not
        // shadowed by tour-categories/{tour_category}.
        Route::post('tour-categories/quick-add', [\App\Http\Controllers\Admin\TourCategoryController::class, 'quickStore'])
            ->name('tour-categories.quick-add');

        // The Activity model, pivot and full CRUD controller (with views) have all
        // existed since 2026_02_11, but no route was ever registered, so the whole
        // screen was unreachable and activities could not be managed or assigned
        // from the admin. Guarded by the same 'tours' permission as the other
        // tour taxonomy screens.
        Route::resource('activities', \App\Http\Controllers\Admin\ActivityController::class);
        Route::resource('mountains', \App\Http\Controllers\Admin\MountainController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('mountain-routes', \App\Http\Controllers\Admin\MountainRouteController::class)->only(['index', 'store', 'update', 'destroy'])->parameters(['mountain-routes' => 'mountainRoute']);
    });

    // ── Mega Nav (module: mega-nav) ─────────────────────────────────────
    // Standalone management of the three-column navigation mega menu. Items are
    // created directly here (source_type = 'custom'), separate from tours/pages.
    Route::middleware('permission:mega-nav')->group(function () {
        Route::resource('mega-nav', \App\Http\Controllers\Admin\NavigationMegaMenuController::class)
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
    });

    // ── Inquiries & Bookings (module: inquiries) ────────────────────────
    Route::middleware('permission:inquiries')->group(function () {
        Route::resource('inquiries', \App\Http\Controllers\Admin\InquiryController::class);
    });

    // ── Destinations (module: destinations) ─────────────────────────────
    Route::middleware('permission:destinations')->group(function () {
        Route::resource('destinations', \App\Http\Controllers\Admin\DestinationController::class);
    });

    // ── Accommodations (module: accommodations) ─────────────────────────
    Route::middleware('permission:accommodations')->group(function () {
        Route::resource('accommodations', \App\Http\Controllers\Admin\AccommodationController::class);
    });

    // ── Testimonials (module: testimonials) ─────────────────────────────
    Route::middleware('permission:testimonials')->group(function () {
        Route::resource('testimonials', \App\Http\Controllers\Admin\TestimonialController::class);
    });

    // ── Media Library (module: media) ───────────────────────────────────
    // Replaces the original Admin\MediaController and routes — see Phase 1 analysis
    // and MediaLibraryController's docblock for the two bugs fixed here: a missing
    // detach() method, and that same route previously being double-prefixed —
    // '/admin/media/{media}/detach' registered *inside* a group already prefixed
    // 'admin', which resolved to '/admin/admin/media/{media}/detach'. All paths below
    // are written relative to this group's existing 'admin' prefix, so none of them
    // repeat it.
    Route::middleware('permission:media')->group(function () {
        Route::get('/media', [MediaLibraryController::class, 'index'])->name('media.index');

        // Image compression tool — see MediaCompressionController.
        // NOTE: these must stay BEFORE `/media/{media}` below, otherwise the
        // parametrised /media/{media} route swallows /media/compress → 404.
        Route::get('/media/compress', [MediaCompressionController::class, 'index'])->name('media.compression');
        Route::post('/media/compress', [MediaCompressionController::class, 'run'])->name('media.compression.run');

        Route::get('/media/{media}', [MediaLibraryController::class, 'show'])->name('media.show');
        Route::get('/media/{media}/edit', [MediaLibraryController::class, 'edit'])->name('media.edit');
        Route::put('/media/{media}', [MediaLibraryController::class, 'update'])->name('media.update');
        Route::delete('/media/{media}', [MediaLibraryController::class, 'destroy'])->name('media.destroy');
        Route::delete('/media/{media}/ajax', [MediaLibraryController::class, 'destroyAjax'])->name('media.destroy.ajax');
        Route::post('/media/{media}/detach', [MediaLibraryController::class, 'detach'])->name('media.detach');

        Route::post('/media/upload', [MediaUploadController::class, 'store'])->name('media.upload');

        Route::get('/media-picker/search', [MediaPickerController::class, 'search'])->name('media.picker.search');
        Route::get('/media-picker/{media}', [MediaPickerController::class, 'show'])->name('media.picker.show');

        Route::get('/media-categories', [MediaCategoryController::class, 'index'])->name('media.categories.index');
        Route::get('/media-categories/create', [MediaCategoryController::class, 'create'])->name('media.categories.create');
        Route::post('/media-categories', [MediaCategoryController::class, 'store'])->name('media.categories.store');
        Route::get('/media-categories/{category}/edit', [MediaCategoryController::class, 'edit'])->name('media.categories.edit');
        Route::put('/media-categories/{category}', [MediaCategoryController::class, 'update'])->name('media.categories.update');
        Route::delete('/media-categories/{category}', [MediaCategoryController::class, 'destroy'])->name('media.categories.destroy');

        Route::get('/media-tags', [MediaTagController::class, 'index'])->name('media.tags.index');
        Route::post('/media-tags', [MediaTagController::class, 'store'])->name('media.tags.store');
        Route::put('/media-tags/{tag}', [MediaTagController::class, 'update'])->name('media.tags.update');
        Route::delete('/media-tags/{tag}', [MediaTagController::class, 'destroy'])->name('media.tags.destroy');
    });

    // ── Blog Management (module: blog) ──────────────────────────────────
    Route::middleware('permission:blog')->group(function () {
        Route::resource('blog-categories', \App\Http\Controllers\Admin\BlogCategoryController::class);
        Route::resource('blog-posts', \App\Http\Controllers\Admin\BlogPostController::class);

        // ====================== NEW: Translated Blogs ======================
        // Added exactly as requested – does NOT affect any other route
        Route::resource('translated-blogs', \App\Http\Controllers\Admin\TranslatedBlogController::class);
        // ==================================================================
    });

    // ── Settings (module: settings) ─────────────────────────────────────
    Route::middleware('permission:settings')->group(function () {
        Route::get('/landing-page/{section?}', [\App\Http\Controllers\Admin\LandingPageController::class, 'edit'])->name('landing.edit');
        Route::post('/landing-page/{section}', [\App\Http\Controllers\Admin\LandingPageController::class, 'update'])->name('landing.update');
        Route::post('/settings/tour-ai', [\App\Http\Controllers\Admin\TourAiController::class, 'configure'])->name('tour-ai.configure');
        Route::get('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'update'])->name('settings.update');
        Route::get('/sitemap', [\App\Http\Controllers\Admin\SitemapController::class, 'index'])->name('sitemap.index');
        Route::post('/sitemap/generate', [\App\Http\Controllers\Admin\SitemapController::class, 'generate'])->name('sitemap.generate');

        // ── Website Content editors (homepage buttons/captions, Traveller
        //    Stories, YouTube subscribe, footer links, start/end points) ──
        Route::get('/homepage-content', fn () => redirect()->route('admin.landing.edit', 'hero'))->name('homepage-content');
        Route::post('/homepage-content', fn () => redirect()->route('admin.landing.edit', 'hero')->with('success', 'Use Landing Page to edit this section.'));

        Route::get('/traveller-stories', fn () => redirect()->route('admin.landing.edit', 'reviews'))->name('traveller-stories');
        Route::post('/traveller-stories', fn () => redirect()->route('admin.landing.edit', 'reviews')->with('success', 'Use Landing Page to edit this section.'));

        Route::get('/subscribe', fn () => redirect()->route('admin.landing.edit', 'subscribe'))->name('subscribe-content');
        Route::post('/subscribe', fn () => redirect()->route('admin.landing.edit', 'subscribe')->with('success', 'Use Landing Page to edit this section.'));

        Route::get('/footer', fn () => redirect()->route('admin.landing.edit', 'footer'))->name('footer-settings');
        Route::post('/footer', fn () => redirect()->route('admin.landing.edit', 'footer')->with('success', 'Use Landing Page to edit this section.'));

        Route::get('/start-end-points', [\App\Http\Controllers\Admin\HomepageContentController::class, 'startEndPoints'])->name('start-end-points');
        Route::post('/start-end-points', [\App\Http\Controllers\Admin\HomepageContentController::class, 'updateStartEndPoints']);

        // ── Listing page titles (the H1 on /pages and /tours) ──
        Route::get('/listing-titles', [\App\Http\Controllers\Admin\ListingTitleController::class, 'index'])->name('listing-titles.index');
        Route::post('/listing-titles', [\App\Http\Controllers\Admin\ListingTitleController::class, 'update'])->name('listing-titles.update');
        Route::post('/listing-titles/faqs', [\App\Http\Controllers\Admin\ListingTitleController::class, 'updateFaqs'])->name('listing-titles.faqs.update');
        Route::delete('/listing-titles/faqs', [\App\Http\Controllers\Admin\ListingTitleController::class, 'destroyFaqs'])->name('listing-titles.faqs.destroy');
        Route::delete('/listing-titles/{key}', [\App\Http\Controllers\Admin\ListingTitleController::class, 'destroy'])->name('listing-titles.destroy');
    });
});
// ====================== PUBLIC ROUTES ======================
Route::get('/sitemap.xml', function () {
    if (!Setting::get('enable_sitemap')) {
        abort(404);
    }
    return response(\App\Services\SitemapGenerator::build(), 200)
        ->header('Content-Type', 'application/xml; charset=UTF-8')
        ->header('Cache-Control', 'no-cache, max-age=0, must-revalidate');
});
Route::post('/contact', [ContactController::class, 'submit'])->name('contact.submit');
// Public listing of every published standalone page (About, Contact, Terms,
// Privacy, …) — styled after /tours. MUST stay registered before
// /pages/{slug} below, otherwise the index would be swallowed by that
// parameterised show route and 404 on the literal slug "pages".
Route::get('/pages', [PublicPageController::class, 'index'])->name('pages.index');
Route::get('/collections/{slug}', [\App\Http\Controllers\ManagerListController::class, 'show'])->name('manager-lists.show');
Route::get('/pages/{slug}', [PageController::class, 'show'])->name('page.show');
Route::get('/tours', [TourController::class, 'index'])->name('tours.index');
Route::get('/tours/search-destinations', [TourController::class, 'searchDestinations'])->name('tours.searchDestinations');
Route::get('/tours/{slug}', [TourController::class, 'show'])->name('tour.show');
// Phase 3: server-side price lookup (season from date, package level, exact
// group size). Read-only; answers from configured package_prices/season tiers,
// never from browser-calculated numbers. Three segments so it cannot collide
// with the two-segment /tours/{slug} show route above.
Route::get('/tours/{tour}/price-lookup', [TourController::class, 'priceLookup'])
    ->name('tours.priceLookup')
    ->middleware('throttle:30,1');

Route::post('/inquiries', [InquiryController::class, 'store'])->name('inquiries.store');
Route::get('/destinations/{slug}', [DestinationController::class, 'showPublic'])->name('destination.show');
Route::get('/destinations', [DestinationController::class, 'indexPublic'])->name('destinations.index');
Route::get('/accommodations', [HomeController::class, 'accommodations'])->name('accommodations.index');
Route::get('/blog', [BlogPostController::class, 'indexPublic'])->name('blog.index');

// ====================== NEW TRANSLATED BLOG ROUTE ======================
Route::get('/blog/{language_code}/{slug}', [BlogPostController::class, 'showTranslated'])
     ->name('blog.translated');
// ======================================================================

Route::get('/blog/{slug}', [BlogPostController::class, 'showPublic'])->name('blog.show');
// ====================== IMPROVED TRANSLATION ROUTES ======================
// These routes are smart: they only translate missing languages (safe to run multiple times)
use App\Services\BlogPostTranslator;
Route::get('/translate-post/{id}/{secret}', function ($id, $secret) {
    if ($secret !== 'myStrongSecret789') { // ← CHANGE THIS SECRET TO YOUR OWN STRONG ONE
        abort(403, 'Access denied');
    }
    $post = BlogPost::findOrFail($id);
    $translator = new BlogPostTranslator();
    $translator->translatePost($post);
    return "✅ Post ID {$id} has been processed. Only missing languages were translated.";
});
Route::get('/translate-all-posts/{secret}', function ($secret) {
    if ($secret !== 'myStrongSecret789') { // ← Use the same secret
        abort(403, 'Access denied');
    }
    $translator = new BlogPostTranslator();
    $translator->translateAllPosts();
    return "✅ All blog posts have been processed successfully!<br>
            Only missing language translations (title + slug) were added for:<br>
            en, sw, fr, es, de, zh, it, pt, ru, nl";
});
// =====================================================================
// Package Editor panel retired in favor of the unified admin panel — package
// editors now use the same /admin panel, with their sidebar/menu filtered to
// the sidebar-module permissions granted by the Super Admin (config/panel.php).
Route::get('/editor', function () {
    return redirect()->route('dashboard');
})->name('editor.dashboard');

// Require the auth routes defined in auth.php. Public registration has been
// removed: only the Super Admin creates accounts (see admin.users.* routes).
require __DIR__.'/auth.php';

// Tour category listing pages — e.g. /tanzania-tours, /kilimanjaro-climbing-package,
// /zanzibar-holiday-tour, /day-trip. Reuses TourController::index() (the same
// view/filtering logic as the main /tours page), just with the category slug bound
// directly from the URL instead of a query string, replacing the old (incorrect)
// page.show route the footer previously pointed at — these are tour listings, not
// standalone Pages.
//
// Deliberately NOT a fixed "-tours" suffix pattern: the category list includes
// slugs that don't end in "-tours" at all (kilimanjaro-climbing-package, day-trip),
// so this matches any single path segment instead, with TourController::category()
// resolving it against real TourCategory rows — an unrecognized slug falls through
// to a normal 404 rather than ever being misinterpreted as something else.
//
// MUST be the very last route registered (after even the auth.php include below) —
// a single-segment wildcard at the site root would otherwise shadow every other
// single-segment route in the app, including /login, /register, /forgot-password,
// /verify-email, and /confirm-password from auth.php, which all load via that
// require statement and would never be reachable if this route came first. Verified
// directly: traced every single-segment GET route in both web.php and auth.php
// before deciding where this could safely go, rather than assuming "near the bottom
// of web.php" was good enough — it would not have been, since auth.php's routes
// load after everything already in web.php regardless of where in web.php they're
// required from.
Route::get('/{categorySlug}', [TourController::class, 'category'])
    ->name('tours.category')
    ->where('categorySlug', '[a-z0-9-]+');
