<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Editable headings and intro copy for the site's public listing pages.
 *
 * Both the "Pages Listing" (/pages) and the "Tours Listing" (/tours) headings used
 * to be hard-coded inside their Blade templates, so changing one meant a code
 * deploy. They now resolve through this catalogue instead: the template asks for
 * a key, and the admin edits the value on Admin → Listing Titles.
 *
 * Deliberately a thin wrapper over the existing `settings` table rather than a new
 * table or a new model — the settings table already stores every other editable
 * string on this site (site name, listing intros, footer copy), and it already
 * carries `label` / `description` / `group` columns for exactly this purpose.
 *
 * A slot only becomes overridable once an admin saves it. Until then — and
 * permanently, if the row is deleted again — the template falls back to the
 * built-in default declared here, so a fresh install and an emptied table both
 * render the shipped copy rather than a blank heading.
 */
class ListingTitles
{
    /**
     * The `settings.group` these rows are filed under, so the admin screen can
     * list them and so a future settings export groups them sensibly.
     */
    public const GROUP = 'listing_titles';

    /**
     * The editable slots, keyed by their settings key.
     *
     * Every entry here MUST be consumed by a public template — a slot nothing
     * reads would be exactly the kind of decorative admin control this project
     * avoids. Adding a new listing screen to the site means adding its slots
     * here AND wiring them into that screen's Blade template in the same change.
     *
     * `default` is the shipped fallback. It is `null` for the intro slots
     * because their fallback prose is long, lives in the template next to the
     * context that produced it (some intros are overridden per destination or
     * category), and is exposed on the admin screen as a hint instead of being
     * duplicated here and allowed to drift.
     *
     * @return array<string, array{label:string, description:string, default:?string, multiline:bool, screen:string, max_length?:int}>
     */
    public static function catalogue(): array
    {
        return [
            'pages_listing_title' => [
                'screen'      => 'Pages Listing (/pages)',
                'label'       => 'Pages Listing Title',
                'description' => 'Heading, breadcrumb and browser tab title of the public Travel Information page.',
                'default'     => 'Travel Information',
                'multiline'   => false,
            ],
            'pages_listing_intro' => [
                'screen'      => 'Pages Listing (/pages)',
                'label'       => 'Pages Listing Introduction',
                'description' => 'Intro paragraph shown under the Pages Listing heading. Leave empty to use the shipped travel copy.',
                'default'     => null,
                'multiline'   => true,
                'max_length'  => 5000,
            ],
            'pages_listing_meta_title' => [
                'screen'      => 'Pages Listing (/pages)',
                'label'       => 'SEO Meta Title',
                'description' => 'Browser and search-result title. Leave the shipped default unless you want a separate SEO title.',
                'default'     => 'Travel Information | Afro-Vertex Tours & Safaris',
                'multiline'   => false,
                'max_length'  => 160,
            ],
            'pages_listing_meta_description' => [
                'screen'      => 'Pages Listing (/pages)',
                'label'       => 'SEO Meta Description',
                'description' => 'Search-result summary for the Travel Information listing.',
                'default'     => 'Booking terms, refund and privacy policies, contact details and everything else you need to know before travelling with Afro-Vertex Tours & Safaris.',
                'multiline'   => true,
                'max_length'  => 500,
            ],
            'pages_listing_meta_keywords' => [
                'screen'      => 'Pages Listing (/pages)',
                'label'       => 'SEO Meta Keywords',
                'description' => 'Comma-separated topic phrases for the Travel Information listing.',
                'default'     => 'booking terms, refund policy, privacy policy, travel information, tanzania safari faq',
                'multiline'   => false,
                'max_length'  => 500,
            ],
            'tours_listing_title' => [
                'screen'      => 'Tours Listing (/tours)',
                'label'       => 'Tours Listing Title',
                'description' => 'Heading and browser tab title of the public tours listing. Only used for the unfiltered listing; a destination or category page composes its own heading from that subject.',
                'default'     => 'Our Best All Tours & Safaris Packages',
                'multiline'   => false,
            ],
            'tours_listing_intro' => [
                'screen'      => 'Tours Listing (/tours)',
                'label'       => 'Tours Listing Introduction',
                'description' => 'Intro paragraph shown under the Tours Listing heading. A destination or category description still wins over this.',
                'default'     => null,
                'multiline'   => true,
                'max_length'  => 5000,
            ],
            'tours_meta_title' => [
                'screen'      => 'Tours Listing (/tours)',
                'label'       => 'SEO Meta Title',
                'description' => 'Browser and search-result title for the unfiltered tours listing.',
                'default'     => 'Our Best All Tours & Safaris Packages | Afro-Vertex Tours & Safaris',
                'multiline'   => false,
                'max_length'  => 160,
            ],
            'tours_meta_description' => [
                'screen'      => 'Tours Listing (/tours)',
                'label'       => 'SEO Meta Description',
                'description' => 'Search-result summary for the unfiltered tours listing.',
                'default'     => 'Explore our wide range of Africa safaris, Kilimanjaro climbs, Zanzibar beaches, and group departures.',
                'multiline'   => true,
                'max_length'  => 500,
            ],
            'tours_meta_keywords' => [
                'screen'      => 'Tours Listing (/tours)',
                'label'       => 'SEO Meta Keywords',
                'description' => 'Comma-separated topic phrases for the unfiltered tours listing.',
                'default'     => 'africa safaris, kilimanjaro trekking, zanzibar tours, tanzania travel packages',
                'multiline'   => false,
                'max_length'  => 500,
            ],
        ];
    }

    /** Default FAQ copy shown on the unfiltered tours listing. */
    public static function defaultTourFaqs(): array
    {
        return [
            ['question' => 'Why should I choose a Tanzania safari tour?', 'answer' => 'Tanzania combines the Serengeti, the Ngorongoro Crater and Mount Kilimanjaro in one country, so you can pair world-class wildlife viewing with a mountain climb or a Zanzibar beach escape. Parks are long established, guides are locally trained, and routes suit both first-time and returning travellers.'],
            ['question' => 'Which are the best destinations for a safari?', 'answer' => 'The Serengeti is famous for big cats and the Great Migration, while the Ngorongoro Crater offers exceptionally dense wildlife in a single caldera. Tarangire is known for large elephant herds and baobabs, Lake Manyara for tree-climbing lions, and the nearby coast adds Zanzibar for a relaxing finish.'],
            ['question' => 'What time of year is best for going on safari?', 'answer' => 'The June to October dry season is the classic window: vegetation is thin, animals gather around water sources, and game drives are at their best. Calving season from January to February is superb for predators, while the March to May long rains bring lower prices and lush green landscapes.'],
            ['question' => 'What wildlife can I expect to see?', 'answer' => 'Tanzania’s northern parks host all of the Big Five – elephant, lion, leopard, buffalo and rhino – alongside cheetahs, giraffes, zebras, wildebeest and hippos. Seasonal flamingo flocks, troops of baboons and more than 500 bird species make every drive different.'],
            ['question' => 'What does a typical safari day look like?', 'answer' => 'Days usually start before sunrise with coffee, followed by a morning game drive when wildlife is most active. After a midday rest at your lodge or camp, you head out again for an afternoon drive or guided walk, ending with sundowners and dinner under canvas or stars.'],
            ['question' => 'How much will the safari cost?', 'answer' => 'Costs depend on the season, comfort level, group size and the parks you visit. Budget camping safaris start from a few hundred dollars per day, while luxury lodges sit at the other end of the range – every Afro-Vertex quote itemises park fees, guide, vehicle and meals up front.'],
            ['question' => 'What should I consider when choosing a safari tour?', 'answer' => 'Look at trip length, which parks are included, accommodation style, private versus group travel, and how demanding the itinerary is. Travelling in high season costs more but maximises wildlife sightings, and an operator with licensed local guides will always get you closer – safely.'],
        ];
    }

    /** Saved editable FAQ overrides, falling back to the shipped copy. */
    public static function tourFaqs(): array
    {
        $raw = Setting::get('tours_listing_faqs');
        $faqs = is_string($raw) ? json_decode($raw, true) : null;

        if (! is_array($faqs)) {
            return static::defaultTourFaqs();
        }

        $faqs = collect($faqs)
            ->map(fn ($faq) => [
                'question' => trim((string) ($faq['question'] ?? '')),
                'answer' => trim((string) ($faq['answer'] ?? '')),
            ])
            ->filter(fn ($faq) => $faq['question'] !== '' && $faq['answer'] !== '')
            ->values()
            ->all();

        return $faqs ?: static::defaultTourFaqs();
    }

    /**
     * Whether $key is a slot this screen is allowed to touch. Used to reject
     * unknown keys before they reach the settings table — the destroy route
     * takes a key from the URL, and nothing else should be deletable from here.
     */
    public static function has(string $key): bool
    {
        return array_key_exists($key, static::catalogue());
    }

    /**
     * The saved override for a slot, or null when the template default applies.
     *
     * An empty/whitespace-only stored value counts as "not set" so a cleared
     * text field falls back to the default instead of rendering an empty H1.
     */
    public static function override(string $key): ?string
    {
        if (! static::has($key)) {
            return null;
        }

        $value = trim((string) Setting::get($key, ''));

        return $value === '' ? null : $value;
    }

    /**
     * The heading to render for a slot: the admin's override when there is one,
     * otherwise the shipped default, otherwise the supplied last-resort string.
     */
    public static function title(string $key, string $fallback = ''): string
    {
        $default = static::catalogue()[$key]['default'] ?? null;

        return static::override($key) ?? ($default !== null ? $default : $fallback);
    }

    /**
     * Intro prose, flattened to one plain-text line without truncating the copy.
     * Returns null when the admin has not written one, which tells the caller to
     * use its own context-aware default.
     */
    public static function intro(string $key): ?string
    {
        $raw = static::override($key);

        if ($raw === null) {
            return null;
        }

        $flat = trim(preg_replace('/\s+/', ' ', strip_tags($raw)));

        return $flat === '' ? null : $flat;
    }

    /**
     * Catalogue rows decorated for the admin screen: label, description, screen,
     * the value currently in force, and whether that value is an admin override
     * or the shipped default. "Add" and "Delete" on that screen both operate on
     * that override flag.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function rows(): array
    {
        $rows = [];

        foreach (static::catalogue() as $key => $meta) {
            $override = static::override($key);
            $default = match ($key) {
                'pages_listing_meta_title' => static::title('pages_listing_title', 'Travel Information') . ' | Afro-Vertex Tours & Safaris',
                'tours_listing_title' => trim((string) Setting::get('tours_page_heading')) ?: ($meta['default'] ?? ''),
                'tours_listing_intro' => trim((string) Setting::get('tours_page_intro')) ?: '',
                'tours_meta_title' => (static::override('tours_listing_title')
                    ?? (trim((string) Setting::get('tours_page_heading'))
                        ?: static::title('tours_listing_title', 'Our Best All Tours & Safaris Packages'))) . ' | Afro-Vertex Tours & Safaris',
                default => $meta['default'] ?? '',
            };

            $rows[] = [
                'key'         => $key,
                'screen'      => $meta['screen'],
                'label'       => $meta['label'],
                'description' => $meta['description'],
                'multiline'   => $meta['multiline'],
                'max_length'  => $meta['max_length'] ?? (($meta['multiline'] ?? false) ? 2000 : 160),
                'is_override' => $override !== null,
                'value'       => $override ?? $default,
                'default'     => $default,
            ];
        }

        return $rows;
    }
}
