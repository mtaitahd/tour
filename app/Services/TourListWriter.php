<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class TourListWriter
{
    public const FIELDS = [
        'title'=>255, 'slug'=>220, 'caption'=>500, 'introduction'=>6000,
        'meta_title'=>255, 'meta_description'=>500, 'meta_keywords'=>1000,
    ];

    public function write(array $context, bool $full): array
    {
        $secret = Setting::get('tour_ai_secret');
        if (!$secret) {
            $this->fail('Ask an administrator to set the OpenAI key in Site Settings.');
        }
        $string = ['type'=>'string'];
        $fields = $full ? self::FIELDS : array_slice(self::FIELDS, 0, 4);
        $properties = array_fill_keys(array_keys($fields), $string);
        $object = static fn ($props) => [
            'type'=>'object', 'properties'=>$props, 'required'=>array_keys($props), 'additionalProperties'=>false,
        ];
        if ($full) {
            $properties['faqs'] = ['type'=>'array', 'items'=>$object(['question'=>$string, 'answer'=>$string])];
        }
        $instructions = 'Write one original tour collection for travellers in English unless asked otherwise. Plain text only. '
            .'The caption is the visible H1. Write a concise, distinctive collection heading of at most 12 words, not a summary. '
            .'Write a descriptive title, short lowercase hyphenated URL slug and engaging, practical introduction in paragraphs. '
            .'When matching_tour_titles are supplied, ground the copy in these examples. Do not combine separate tours or selected alternatives into a single itinerary. '
            .'Respect selected filters above all other input. Never invent prices, guaranteed sightings, departures or inclusions. '
            .'When revising, preserve unaffected content. Use exactly faq_count distinct practical FAQs if requested. '
            .'Write a concise page-specific SEO title, natural unique meta summary and relevant comma-separated keywords. '
            .'Avoid boilerplate and keyword stuffing. Character limits: '.json_encode($fields);
        try {
            $response = Http::withToken(decrypt($secret))->acceptJson()->connectTimeout(8)->timeout(75)
                ->post('https://api.openai.com/v1/responses', [
                    'model'=>Setting::get('tour_ai_model') ?: 'gpt-4.1-mini',
                    'store'=>false, 'max_output_tokens'=>$full ? 6500 : 1800,
                    'instructions'=>$instructions, 'input'=>json_encode($context, JSON_THROW_ON_ERROR),
                    'text'=>['format'=>['type'=>'json_schema','name'=>'tour_list','strict'=>true,'schema'=>$object($properties)]],
                ]);
        } catch (\Illuminate\Contracts\Encryption\DecryptException) {
            $this->fail('Re-enter the OpenAI key in Site Settings.');
        } catch (\Illuminate\Http\Client\ConnectionException) {
            $this->fail('OpenAI connection timed out or failed. Please retry.');
        }
        if (!$response->successful()) {
            $this->fail(match ($response->status()) {
                401, 403 => 'Check the OpenAI key and model access.',
                429 => 'OpenAI usage limit reached. Check billing or retry later.',
                default => 'Generation failed. Check the model in Site Settings or retry.',
            });
        }
        $message = collect($response->json('output'))->firstWhere('type', 'message');
        $result = json_decode(data_get($message, 'content.0.text', ''), true);
        if (!is_array($result) || $response->json('status') !== 'completed') {
            $this->fail('The response was incomplete. Try a shorter request.');
        }
        return $result;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['ai'=>$message]);
    }
}
