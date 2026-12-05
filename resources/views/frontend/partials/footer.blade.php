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
    $footerAboutHeading = Setting::get('footer_about_heading') ?: 'About';
    $footerAboutText    = Setting::get('footer_about_text');
    $footerAboutLink    = Setting::get('footer_about_link_text') ?: 'More About Us';
    $headingParks       = Setting::get('footer_heading_parks') ?: 'Popular Destinations in Africa';
    $headingTypes       = Setting::get('footer_heading_types') ?: 'African Tour Types';
    $headingGeneral     = Setting::get('footer_heading_general') ?: 'General';
    if (in_array($headingParks, ['Safaris by Park', 'Parks'], true)) $headingParks = 'Popular Destinations in Africa';
    if (in_array($headingTypes, ['Safaris by Type', 'Tour Types'], true)) $headingTypes = 'African Tour Types';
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
        ['label' => 'Serengeti National Park', 'url' => '/destinations/serengeti-national-park'],
        ['label' => 'Bwindi Forest Park', 'url' => '/destinations/bwindi-forest-park'],
        ['label' => 'Zanzibar Archipelago', 'url' => '/destinations/zanzibar'],
        ['label' => 'Masai Mara National Reserve', 'url' => '/destinations/masai-mara'],
        ['label' => 'Volcanoes National Park', 'url' => '/destinations/volcanoes-national-park'],
    ]);
    $footerTypes = Setting::json('footer_links_type', [
        ['label' => 'Africa Budget Tours', 'url' => '/tours?type=budget'],
        ['label' => 'Africa Mid-range Tours', 'url' => '/tours?type=mid-range'],
        ['label' => 'Africa Luxury Tours', 'url' => '/tours?type=luxury'],
        ['label' => 'Africa Camping Tours', 'url' => '/tours?type=camping'],
        ['label' => 'Africa Group Tours', 'url' => '/tours?type=group'],
    ]);
    $footerGeneral = Setting::json('footer_links_general', [
        ['label' => 'About Us',             'url' => '/pages/about-us'],
        ['label' => 'Why Choose Us',        'url' => route('home') . '#why-choose-us'],
        ['label' => 'Contact Us',           'url' => '/pages/contact'],
        ['label' => 'Blog',                 'url' => '/blog'],
        ['label' => 'Terms and Conditions', 'url' => '/pages/terms-and-conditions'],
    ]);
    $footerEmergency = trim((string) Setting::get('footer_emergency_phone', Setting::get('emergency_phone', '')));
    $partnerLogos = collect(Setting::json('partner_logos') ?: []);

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
<footer class="avf-footer avf-footer--chopehope avf-footer--classic-columns">
    <div class="avf-footer-shell">
        <section class="avf-footer-about-row">
            <a class="avf-footer-logo" href="{{ route('home') }}" aria-label="{{ $siteName }} home"><img src="{{ $logo }}" alt="{{ $siteName }}"></a>
            <div class="avf-footer-about-copy">
                <h3>{{ $footerAboutHeading }}</h3>
                <p>{{ $aboutText }}</p>
                <a class="avf-footer-about-link" href="{{ route('page.show', 'about-us') }}">{{ $footerAboutLink }} <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
            </div>
        </section>

        <div class="avf-footer-columns">
            <nav class="avf-footer-column" aria-label="Popular destinations in Africa">
                <h3>{{ $headingParks }}</h3>
                <ul>@forelse($footerParks as $link)<li><a href="{{ $link['url'] ?? '#' }}">{{ $link['label'] ?? '' }}</a></li>@empty<li class="avf-footer-empty">{{ $emptyParks }}</li>@endforelse</ul>
            </nav>
            <nav class="avf-footer-column" aria-label="African tour types">
                <h3>{{ $headingTypes }}</h3>
                <ul>@forelse($footerTypes as $link)<li><a href="{{ $link['url'] ?? '#' }}">{{ $link['label'] ?? '' }}</a></li>@empty<li class="avf-footer-empty">{{ $emptyParks }}</li>@endforelse</ul>
            </nav>
            <nav class="avf-footer-column" aria-label="General links">
                <h3>{{ $headingGeneral }}</h3>
                <ul>@forelse($footerGeneral as $link)<li><a href="{{ $link['url'] ?? '#' }}">{{ $link['label'] ?? '' }}</a></li>@empty<li class="avf-footer-empty">{{ $emptyGeneral }}</li>@endforelse</ul>
            </nav>
            <section class="avf-footer-column avf-footer-contacts">
                <h3>Contacts</h3>
                <ul>
                    @if($footerEmail)<li><a href="mailto:{{ $footerEmail }}">{{ $footerEmail }}</a></li>@endif
                    @if($footerPhone)<li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $footerPhone) }}">Main: {{ $footerPhone }}</a></li>@endif
                    @if($footerEmergency)<li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $footerEmergency) }}">Emergency: {{ $footerEmergency }}</a></li>@endif
                    @if($footerAddress)<li><a href="https://maps.google.com/?q={{ urlencode($footerAddress) }}">Our Location<br>{{ $footerAddress }}</a></li>@endif
                </ul>
            </section>
        </div>

        @if($partnerLogos->isNotEmpty())
          <section class="avf-footer-partners" aria-label="Our partners">
            <h3>Our Partners</h3>
            <div class="avf-partners-row">
              @foreach($partnerLogos as $partner)
                @php $partnerImage = !empty($partner['logo_image_id']) ? GalleryImage::find($partner['logo_image_id']) : null; @endphp
                @if($partnerImage)
                  @if(!empty($partner['link']))
                    <a class="avf-partner" href="{{ $partner['link'] }}" target="_blank" rel="noopener">
                      <img src="{{ $partnerImage->thumbnailUrl() }}" alt="{{ $partner['name'] ?? 'Partner' }}" loading="lazy">
                    </a>
                  @else
                    <span class="avf-partner"><img src="{{ $partnerImage->thumbnailUrl() }}" alt="{{ $partner['name'] ?? 'Partner' }}" loading="lazy"></span>
                  @endif
                @endif
              @endforeach
            </div>
          </section>
        @endif

        <div class="avf-footer-bottom-row">
            @if($socialLinks->isNotEmpty())<div class="avf-footer-social" aria-label="Social media">@foreach($socialLinks as $social)<a href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['label'] }}"><i class="bi {{ $social['icon'] }}" aria-hidden="true"></i></a>@endforeach</div>@endif
            <button type="button" class="avf-currency-btn" aria-label="Current currency">{{ $currencyLabel }} <span aria-hidden="true">&rsaquo;</span></button>
        </div>
    </div>

    <div class="avf-copyright avf-copyright--transparent">
        <div class="avf-footer-copyright-inner">
            <p>&copy; {{ date('Y') }} {{ $siteName }}. {{ Setting::get('landing_footer_copyright', 'All Rights Reserved.') }}</p>
            <ul>@foreach($copyLinks as $link)<li><a href="{{ $link['url'] }}">{{ $link['label'] }}</a></li>@endforeach</ul>
        </div>
    </div>
</footer>
