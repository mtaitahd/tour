<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\ListingTitles;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ListingTitleController extends Controller
{
    /**
     * Screen for the headings on the two public listing pages.
     *
     * Everything is stored in the existing `settings` table under a key from
     * ListingTitles::catalogue(). There is deliberately no listing_titles
     * table: this fixed, code-owned listing catalogue does not need one, and
     * adding a table for it would break the "don't change the database
     * architecture" constraint.
     *
     * A slot with no row is not an error state, it is the normal state: the
     * catalogue's default is used until someone overrides it. `destroy` is
     * therefore "stop overriding", not "delete something you need to re-add".
     */
    public function index()
    {
        return view('admin.listing-titles.index', [
            'rows' => ListingTitles::rows(),
            'faqRows' => ListingTitles::tourFaqs(),
            'faqsAreCustom' => Setting::where('key', 'tours_listing_faqs')->exists(),
        ]);
    }

    /**
     * Create or update the override for one slot.
     *
     * The key is validated against the catalogue rather than trusted, so a
     * hand-rolled POST cannot write an arbitrary row into `settings`.
     */
    public function update(Request $request)
    {
        $request->validate([
            'key' => ['required', 'string', Rule::in(array_keys(ListingTitles::catalogue()))],
        ]);

        $key = $request->input('key');
        $meta = ListingTitles::catalogue()[$key];
        $multiline = (bool) ($meta['multiline'] ?? false);

        // The field is named after the slot ("value_pages_listing_title") rather
        // than a bare "value" because all four forms live on one screen: a shared
        // field name would let a validation failure repopulate every form with
        // the text that was submitted for just one of them.
        $field = 'value_' . $key;

        $request->validate([
            $field => ['required', 'string', 'max:' . ($meta['max_length'] ?? ($multiline ? 2000 : 160))],
        ]);

        Setting::updateOrCreate(
            ['key' => $key],
            [
                'value' => trim($request->input($field)),
                'type' => $multiline ? 'textarea' : 'text',
                'group' => ListingTitles::GROUP,
                'label' => $meta['label'],
                'description' => $meta['description'],
            ],
        );

        return redirect()
            ->route('admin.listing-titles.index')
            ->with('success', $meta['label'] . ' updated.');
    }

    /** Save the editable default FAQ set used on the general tours listing. */
    public function updateFaqs(Request $request)
    {
        $validated = $request->validate([
            'faqs' => ['required', 'array', 'min:1', 'max:12'],
            'faqs.*.question' => ['required', 'string', 'max:500'],
            'faqs.*.answer' => ['required', 'string', 'max:5000'],
        ]);

        $faqs = collect($validated['faqs'])
            ->map(fn ($faq) => [
                'question' => trim($faq['question']),
                'answer' => trim($faq['answer']),
            ])
            ->filter(fn ($faq) => $faq['question'] !== '' && $faq['answer'] !== '')
            ->values()
            ->all();

        if ($faqs === []) {
            return back()->withErrors(['faqs' => 'Add at least one complete FAQ before saving.']);
        }

        Setting::updateOrCreate(
            ['key' => 'tours_listing_faqs'],
            [
                'value' => json_encode($faqs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'type' => 'json',
                'group' => ListingTitles::GROUP,
                'label' => 'Tours Listing FAQs',
                'description' => 'Default questions and answers shown on the unfiltered tours listing.',
            ],
        );

        return redirect()->route('admin.listing-titles.index')->with('success', 'Tours Listing FAQs updated.');
    }

    /** Reset the general tours listing FAQs to their shipped answers. */
    public function destroyFaqs()
    {
        $deleted = Setting::where('key', 'tours_listing_faqs')->delete();

        return redirect()
            ->route('admin.listing-titles.index')
            ->with($deleted ? 'success' : 'warning', $deleted
                ? 'Tours Listing FAQs reset to the shipped defaults.'
                : 'Tours Listing FAQs were already using the shipped defaults.');
    }

    /**
     * Drop the override so the slot falls back to its shipped default.
     */
    public function destroy(string $key)
    {
        abort_unless(ListingTitles::has($key), 404);

        $meta = ListingTitles::catalogue()[$key];
        $deleted = Setting::where('key', $key)->delete();

        return redirect()
            ->route('admin.listing-titles.index')
            ->with(
                $deleted
                    ? 'success'
                    : 'warning',
                $deleted
                    ? $meta['label'] . ' reset to the default: "' . $meta['default'] . '".'
                    : $meta['label'] . ' was already using the default.'
            );
    }
}
