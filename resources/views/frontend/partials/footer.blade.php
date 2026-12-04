@php
    use App\Models\Setting;
    use App\Models\Page;
    use App\Models\GalleryImage;

    $siteName   = Setting::get('site_name', 'Afro-Vertex Tours & Safaris');
    $logo       = Setting::logoUrlOrDefault();
    $footerPhone = trim((string) Setting::get('footer_phone', ''));
    $footerEmail = trim((string) Setting::get('site_email', ''));
    $footerAddress = trim((string) Setting::get('footer_address', ''));
    $whatsappNumber = preg_replace('/\D+/', '', (string) Setting::get('whatsapp_number', $footerPhone));

    // ---- Footer text (admin-editable via Website Content → Footer) ----
    $footerAboutHeading = Setting::get('footer_about_heading') ?: 'About ' . $siteName;
    $footerAboutText    = Setting::get('footer_about_text');
    $footerAboutLink    = Setting::get('footer_about_link_text') ?: 'More About Us';
    $headingParks       = Setting::get('footer_heading_parks') ?: 'Safaris by Park';
    $headingCountries   = Setting::get('footer_heading_countries') ?: 'Safaris by Country';
    $headingTypes       = Setting::get('footer_heading_types') ?: 'Safaris by Type';
    $headingGeneral     = Setting::get('footer_heading_general') ?: 'General';
    $headingPartners    = Setting::get('footer_heading_partners') ?: 'Our Partners';
    $emptyParks         = Setting::get('footer_empty_parks') ?: 'Coming soon.';
    $emptyGeneral       = Setting::get('footer_empty_general') ?: 'Coming soon.';
    $copyPrivacy        = Setting::get('footer_copy_privacy') ?: 'Privacy Policy';
    $copyTerms          = Setting::get('footer_copy_terms') ?: 'Terms & Conditions';

    // ---- About description ----
    if ($footerAboutText) {
        $aboutText = $footerAboutText;
    } else {
        $aboutText = $siteName . ' designs tailor-made African safaris across East Africa. Travel with trusted local partners and verified local specialists.';
    }

    // ---- Footer link groups (managed under Website Content → Footer) ----
    $footerParks = Setting::json('footer_links_park', [
        ['label' => 'Maasai Mara Game Reserve Safaris', 'url' => '/maasai-mara'],
        ['label' => 'Mount Kilimanjaro Treks',          'url' => '/mount-kilimanjaro'],
        ['label' => 'Serengeti National Park Safaris', 'url' => '/serengeti-national-park'],
    ]);
    $footerCountries = Setting::json('footer_links_country', [
        ['label' => 'Tanzania Safaris', 'url' => '/destinations?country=TZ'],
        ['label' => 'Kenya Safaris',    'url' => '/destinations?country=KE'],
    ]);
    $footerTypes = Setting::json('footer_links_type', [
        ['label' => 'Kilimanjaro Climbing', 'url' => '/kilimanjaro-climbing-package'],
        ['label' => 'Tanzania Tours',       'url' => '/tanzania-tours'],
    ]);
    $footerGeneral = Setting::json('footer_links_general', [
        ['label' => 'About Us',             'url' => '/pages/about-us'],
        ['label' => 'Why Choose Us',        'url' => route('home') . '#why-choose-us'],
        ['label' => 'Contact Us',           'url' => '/pages/contact'],
        ['label' => 'Blog',                 'url' => '/blog'],
        ['label' => 'Terms and Conditions', 'url' => '/pages/terms-and-conditions'],
    ]);
    // Keep the footer compact even if old settings contain contact details or
    // every destination/category. Contact information already has its own area.
    $footerUsefulLinks = collect($footerGeneral)
        ->concat($footerParks)
        ->concat($footerCountries)
        ->concat($footerTypes)
        ->filter(function ($link) {
            $label = trim((string) ($link['label'] ?? ''));
            if ($label === '' || str_contains($label, '@')) return false;
            if (preg_match('/\b(main|emergency|phone|telephone|email|our location|headquarters)\b/i', $label)) return false;
            return ! preg_match('/\+?\d[\d\s().-]{7,}/', $label);
        })
        ->unique(fn ($link) => ($link['url'] ?? '') !== '' ? $link['url'] : $link['label'])
        ->take(11)
        ->values();

    // ---- Social ----
    $socialLinks = collect([
        ['label' => 'Facebook', 'url' => Setting::get('social_facebook'),  'icon' => 'bi-facebook'],
        ['label' => 'Instagram','url' => Setting::get('social_instagram'), 'icon' => 'bi-instagram'],
        ['label' => 'YouTube',  'url' => Setting::get('social_youtube'),   'icon' => 'bi-youtube'],
        ['label' => 'X',        'url' => Setting::get('social_twitter'),   'icon' => 'bi-twitter-x'],
        ['label' => 'LinkedIn', 'url' => Setting::get('social_linkedin'),  'icon' => 'bi-linkedin'],
        ['label' => 'TikTok', 'url' => Setting::get('social_tiktok'), 'icon' => 'bi-tiktok'],
        ['label' => 'WhatsApp', 'url' => Setting::get('social_whatsapp'), 'icon' => 'bi-whatsapp'],
    ])->filter(fn($s) => !empty($s['url']));

    // ---- Currency (single currency supported) ----
    $currencyLabel = 'USD $';

    // ---- Partner logos ----
    $partnerLogos = collect(Setting::json('partner_logos') ?: []);

    // ---- Copyright links ----
    $pageSlugs = Page::pluck('slug')->toArray();
    $copyCandidates = [
        ['label' => $copyPrivacy,  'slug' => 'privacy-policy'],
        ['label' => $copyTerms,    'slug' => 'terms-and-conditions'],
    ];
    $copyLinks = collect();
    foreach ($copyCandidates as $c) {
        if (in_array($c['slug'], $pageSlugs, true)) {
            $copyLinks->push(['label' => $c['label'], 'url' => route('page.show', $c['slug'])]);
        }
    }
@endphp
<footer class="avf-footer avf-footer--chopehope">
    <div class="avf-footer-shell">
        <div class="avf-contact-strip" aria-label="Contact information">
            @if($footerPhone)<a class="avf-contact-item" href="tel:{{ preg_replace('/[^0-9+]/', '', $footerPhone) }}"><span class="avf-contact-icon"><i class="bi bi-telephone" aria-hidden="true"></i></span><span><small>Call us</small><strong>{{ $footerPhone }}</strong></span></a>@endif
            @if($footerEmail)<a class="avf-contact-item" href="mailto:{{ $footerEmail }}"><span class="avf-contact-icon"><i class="bi bi-envelope" aria-hidden="true"></i></span><span><small>Email us</small><strong>{{ $footerEmail }}</strong></span></a>@endif
            @if($footerAddress)<div class="avf-contact-item"><span class="avf-contact-icon"><i class="bi bi-geo-alt" aria-hidden="true"></i></span><span><small>Our office</small><strong>{{ $footerAddress }}</strong></span></div>@endif
        </div>

        <div class="avf-footer-main">
            <section class="avf-footer-about">
                <a class="avf-footer-logo" href="{{ route('home') }}" aria-label="{{ $siteName }} home"><img src="{{ $logo }}" alt="{{ $siteName }}"></a>
                <p>{{ $aboutText }}</p>
                <a class="avf-footer-cta" href="{{ route('page.show', 'about-us') }}">{{ $footerAboutLink }} <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
            </section>

            <nav class="avf-footer-links" aria-label="Useful links">
                <h3>Useful Links</h3>
                <ul>
                    @foreach($footerUsefulLinks as $link)<li><a href="{{ $link['url'] ?? '#' }}">{{ $link['label'] ?? '' }}</a></li>@endforeach
                </ul>
            </nav>

            <section class="avf-footer-get-in-touch">
                <h3>Get in touch</h3>
                @if($footerAddress)<p><i class="bi bi-geo-alt" aria-hidden="true"></i>{{ $footerAddress }}</p>@endif
                @if($footerEmail)<p><i class="bi bi-envelope" aria-hidden="true"></i><a href="mailto:{{ $footerEmail }}">{{ $footerEmail }}</a></p>@endif
                @if($footerPhone)<p><i class="bi bi-telephone" aria-hidden="true"></i><a href="tel:{{ preg_replace('/[^0-9+]/', '', $footerPhone) }}">{{ $footerPhone }}</a></p>@endif
            </section>

            <section class="avf-footer-connected">
                <h3>Stay connected</h3>
                <p>Plan your next African adventure with our local safari team.</p>
                <a class="avf-footer-cta" href="{{ route('tours.index') }}">Explore our tours <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                @if($whatsappNumber)<a class="avf-footer-cta" href="https://wa.me/{{ $whatsappNumber }}" target="_blank" rel="noopener">Chat on WhatsApp <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>@endif
                @if($socialLinks->isNotEmpty())<div class="avf-footer-social" aria-label="Social media">@foreach($socialLinks as $social)<a href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['label'] }}"><i class="bi {{ $social['icon'] }}" aria-hidden="true"></i></a>@endforeach</div>@endif
            </section>
        </div>

        <div class="avf-footer-meta">
            <div class="avf-footer-meta-left">
                @if($partnerLogos->isNotEmpty())<div class="avf-footer-partners"><h3>{{ $headingPartners }}</h3><div class="avf-partners-row">@foreach($partnerLogos as $partner)@php $partnerImg = !empty($partner['logo_image_id']) ? GalleryImage::find($partner['logo_image_id']) : null; @endphp @if($partnerImg)@if(!empty($partner['link']))<a class="avf-partner" href="{{ $partner['link'] }}" target="_blank" rel="noopener"><img src="{{ $partnerImg->getUrl('thumb') }}" alt="{{ $partner['name'] ?? 'Partner' }}" loading="lazy"></a>@else<span class="avf-partner"><img src="{{ $partnerImg->getUrl('thumb') }}" alt="{{ $partner['name'] ?? 'Partner' }}" loading="lazy"></span>@endif @endif @endforeach</div></div>@endif
            </div>
            <div class="avf-footer-meta-right"><button type="button" class="avf-currency-btn" aria-label="Current currency">{{ $currencyLabel }} <span aria-hidden="true">&rsaquo;</span></button></div>
        </div>
    </div>

    <div class="avf-copyright avf-copyright--transparent">
        <div class="avf-footer-copyright-inner">
            <p>&copy; {{ date('Y') }} {{ $siteName }}. {{ Setting::get('landing_footer_copyright', 'All Rights Reserved.') }}</p>
            <ul>@foreach($copyLinks as $link)<li><a href="{{ $link['url'] }}">{{ $link['label'] }}</a></li>@endforeach</ul>
        </div>
    </div>
</footer>
