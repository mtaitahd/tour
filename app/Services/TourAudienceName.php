<?php

namespace App\Services;

use Illuminate\Support\Str;

/** Country aliases and demonyms are whole phrases, never substring matches. */
final class TourAudienceName
{
    private const GROUPS = [
        'United States|United States of America|USA|U.S.A.|US|U.S.|American|Americans',
        'United Kingdom|UK|U.K.|Great Britain|Britain|British|Britons',
        'Antigua and Barbuda|Antigua & Barbuda|Antiguan|Antiguans|Barbudan|Barbudans|Antiguans and Barbudans',
        'Canada|Canadian|Canadians', 'Mexico|Mexican|Mexicans',
        'Afghanistan|Afghan|Afghans', 'Albania|Albanian|Albanians', 'Algeria|Algerian|Algerians', 'Andorra|Andorran|Andorrans', 'Angola|Angolan|Angolans', 'Argentina|Argentine|Argentinian|Argentinians', 'Armenia|Armenian|Armenians', 'Australia|Australian|Australians', 'Austria|Austrian|Austrians', 'Azerbaijan|Azerbaijani|Azerbaijanis',
        'Bahamas|The Bahamas|Bahamian|Bahamians', 'Bahrain|Bahraini|Bahrainis', 'Bangladesh|Bangladeshi|Bangladeshis', 'Barbados|Barbadian|Barbadians|Bajan|Bajans', 'Belarus|Belarusian|Belarusians', 'Belgium|Belgian|Belgians', 'Belize|Belizean|Belizeans', 'Benin|Beninese', 'Bhutan|Bhutanese', 'Bolivia|Bolivian|Bolivians', 'Bosnia and Herzegovina|Bosnia & Herzegovina|Bosnian|Bosnians', 'Botswana|Motswana|Batswana', 'Brazil|Brazilian|Brazilians', 'Brunei|Brunei Darussalam|Bruneian|Bruneians', 'Bulgaria|Bulgarian|Bulgarians', 'Burkina Faso|Burkinabe|Burkinabé', 'Burundi|Burundian|Burundians',
        'Cambodia|Cambodian|Cambodians', 'Cameroon|Cameroonian|Cameroonians', 'Cape Verde|Cabo Verde|Cape Verdean|Cape Verdeans', 'Central African Republic|Central African|Central Africans', 'Chad|Chadian|Chadians', 'Chile|Chilean|Chileans', 'China|People’s Republic of China|Chinese', 'Colombia|Colombian|Colombians', 'Comoros|Comorian|Comorians', 'Costa Rica|Costa Rican|Costa Ricans', 'Croatia|Croatian|Croatians', 'Cuba|Cuban|Cubans', 'Cyprus|Cypriot|Cypriots', 'Czech Republic|Czechia|Czech|Czechs',
        'Denmark|Danish|Danes', 'Djibouti|Djiboutian|Djiboutians', 'Dominica|Commonwealth of Dominica', 'Dominican Republic|Dominican Republic nationals|Dominicans', 'DR Congo|Democratic Republic of the Congo|DRC|Congo Kinshasa', 'Republic of the Congo|Congo Brazzaville',
        'Ecuador|Ecuadorian|Ecuadorians', 'Egypt|Egyptian|Egyptians', 'El Salvador|Salvadoran|Salvadorans', 'Equatorial Guinea|Equatoguinean|Equatoguineans', 'Eritrea|Eritrean|Eritreans', 'Estonia|Estonian|Estonians', 'Eswatini|Swaziland|Swazi', 'Ethiopia|Ethiopian|Ethiopians',
        'Fiji|Fijian|Fijians', 'Finland|Finnish|Finns', 'France|French', 'Gabon|Gabonese', 'Gambia|The Gambia|Gambian|Gambians', 'Georgia|Georgian|Georgians', 'Germany|German|Germans', 'Ghana|Ghanaian|Ghanaians', 'Greece|Greek|Greeks', 'Grenada|Grenadian|Grenadians', 'Guatemala|Guatemalan|Guatemalans', 'Guinea|Guinean|Guineans', 'Guinea-Bissau|Bissau-Guinean', 'Guyana|Guyanese',
        'Haiti|Haitian|Haitians', 'Honduras|Honduran|Hondurans', 'Hungary|Hungarian|Hungarians', 'Iceland|Icelandic|Icelanders', 'India|Indian|Indians', 'Indonesia|Indonesian|Indonesians', 'Iran|Iranian|Iranians', 'Iraq|Iraqi|Iraqis', 'Ireland|Irish', 'Israel|Israeli|Israelis', 'Italy|Italian|Italians', 'Ivory Coast|Côte d’Ivoire|Cote d Ivoire|Ivorian|Ivorians',
        'Jamaica|Jamaican|Jamaicans', 'Japan|Japanese', 'Jordan|Jordanian|Jordanians', 'Kazakhstan|Kazakh|Kazakhs|Kazakhstani', 'Kenya|Kenyan|Kenyans', 'Kiribati|I-Kiribati', 'Kosovo|Kosovar|Kosovars', 'Kuwait|Kuwaiti|Kuwaitis', 'Kyrgyzstan|Kyrgyz|Kyrgyzstani',
        'Laos|Lao PDR|Lao|Laotian|Laotians', 'Latvia|Latvian|Latvians', 'Lebanon|Lebanese', 'Lesotho|Basotho|Mosotho', 'Liberia|Liberian|Liberians', 'Libya|Libyan|Libyans', 'Liechtenstein|Liechtensteiner', 'Lithuania|Lithuanian|Lithuanians', 'Luxembourg|Luxembourger|Luxembourgers',
        'Madagascar|Malagasy', 'Malawi|Malawian|Malawians', 'Malaysia|Malaysian|Malaysians', 'Maldives|Maldivian|Maldivians', 'Mali|Malian|Malians', 'Malta|Maltese', 'Marshall Islands|Marshallese', 'Mauritania|Mauritanian|Mauritanians', 'Mauritius|Mauritian|Mauritians', 'Micronesia|Micronesian|Micronesians', 'Moldova|Moldovan|Moldovans', 'Monaco|Monegasque', 'Mongolia|Mongolian|Mongolians', 'Montenegro|Montenegrin|Montenegrins', 'Morocco|Moroccan|Moroccans', 'Mozambique|Mozambican|Mozambicans', 'Myanmar|Burma|Burmese',
        'Namibia|Namibian|Namibians', 'Nauru|Nauruan|Nauruans', 'Nepal|Nepali|Nepalese', 'Netherlands|The Netherlands|Dutch', 'New Zealand|New Zealander|New Zealanders|Kiwi|Kiwis', 'Nicaragua|Nicaraguan|Nicaraguans', 'Niger|Nigerien|Nigeriens', 'Nigeria|Nigerian|Nigerians', 'North Korea|DPRK|North Korean|North Koreans', 'North Macedonia|Macedonian|Macedonians', 'Norway|Norwegian|Norwegians',
        'Oman|Omani|Omanis', 'Pakistan|Pakistani|Pakistanis', 'Palau|Palauan|Palauans', 'Palestine|Palestinian|Palestinians', 'Panama|Panamanian|Panamanians', 'Papua New Guinea|Papua New Guinean', 'Paraguay|Paraguayan|Paraguayans', 'Peru|Peruvian|Peruvians', 'Philippines|The Philippines|Filipino|Filipinos|Filipina|Filipinas', 'Poland|Polish|Poles', 'Portugal|Portuguese', 'Qatar|Qatari|Qataris',
        'Romania|Romanian|Romanians', 'Russia|Russian Federation|Russian|Russians', 'Rwanda|Rwandan|Rwandans', 'Saint Kitts and Nevis|St Kitts and Nevis|Kittitian|Nevisian', 'Saint Lucia|St Lucia|Saint Lucian', 'Saint Vincent and the Grenadines|St Vincent and the Grenadines|Vincentian', 'Samoa|Samoan|Samoans', 'San Marino|Sammarinese', 'Sao Tome and Principe|São Tomé and Príncipe|Santomean', 'Saudi Arabia|Saudi|Saudis|Saudi Arabian', 'Senegal|Senegalese', 'Serbia|Serbian|Serbians', 'Seychelles|Seychellois', 'Sierra Leone|Sierra Leonean', 'Singapore|Singaporean|Singaporeans', 'Slovakia|Slovak|Slovaks', 'Slovenia|Slovenian|Slovenians', 'Solomon Islands|Solomon Islander', 'Somalia|Somali|Somalis', 'South Africa|South African|South Africans', 'South Korea|Republic of Korea|South Korean|South Koreans', 'South Sudan|South Sudanese', 'Spain|Spanish|Spaniards', 'Sri Lanka|Sri Lankan|Sri Lankans', 'Sudan|Sudanese', 'Suriname|Surinamese', 'Sweden|Swedish|Swedes', 'Switzerland|Swiss', 'Syria|Syrian|Syrians',
        'Taiwan|Taiwanese', 'Tajikistan|Tajik|Tajiks', 'Tanzania|United Republic of Tanzania|Tanzanian|Tanzanians', 'Thailand|Thai|Thais', 'Timor-Leste|East Timor|Timorese', 'Togo|Togolese', 'Tonga|Tongan|Tongans', 'Trinidad and Tobago|Trinidad & Tobago|Trinidadian|Tobagonian', 'Tunisia|Tunisian|Tunisians', 'Turkey|Türkiye|Turkish|Turks', 'Turkmenistan|Turkmen', 'Tuvalu|Tuvaluan',
        'Uganda|Ugandan|Ugandans', 'Ukraine|Ukrainian|Ukrainians', 'United Arab Emirates|UAE|U.A.E.|Emirati|Emiratis', 'Uruguay|Uruguayan|Uruguayans', 'Uzbekistan|Uzbek|Uzbeks', 'Vanuatu|Ni-Vanuatu', 'Vatican City|Holy See', 'Venezuela|Venezuelan|Venezuelans', 'Vietnam|Viet Nam|Vietnamese', 'Yemen|Yemeni|Yemenis', 'Zambia|Zambian|Zambians', 'Zimbabwe|Zimbabwean|Zimbabweans',
        'American Samoa|American Samoan|American Samoans', 'England|English', 'Scotland|Scottish|Scots', 'Wales|Welsh', 'Northern Ireland|Northern Irish', 'Hong Kong|Hong Kongers',
    ];

    public static function normalize(string $value): string
    {
        $value = Str::ascii(html_entity_decode(strip_tags($value), ENT_QUOTES, 'UTF-8'));
        $value = str_replace('&', ' and ', $value);
        return Str::squish(preg_replace('/[^a-z0-9]+/i', ' ', strtolower($value)) ?? '');
    }

    private static function catalog(): array
    {
        static $catalog;
        if ($catalog !== null) return $catalog;
        $groups=[]; $index=[];
        foreach (self::GROUPS as $group) {
            $raw=explode('|',$group);
            $names=array_values(array_unique(array_map(self::normalize(...),$raw)));
            $key=$names[0];
            $groups[$key]=['raw'=>$raw,'names'=>$names];
            foreach ($names as $name) $index[$name] ??= $key;
        }
        return $catalog=['groups'=>$groups,'index'=>$index];
    }

    public static function aliases(string $point): array
    {
        $catalog=self::catalog(); $name=self::normalize($point);
        $key=$catalog['index'][$name] ?? null;
        return $key===null ? [$point] : array_values(array_unique([$point,...$catalog['groups'][$key]['raw']]));
    }

    public static function canonical(string $point): string
    {
        $name=self::normalize($point);
        return self::catalog()['index'][$name] ?? $name;
    }

    /** A country mentioned as a destination is not automatically the master's audience. */
    public static function isAudienceContext(string $text,string $point): bool
    {
        if (!self::matches($text,$point)) return false;
        $normalized=self::normalize($text);
        if (self::canonical($point)==='united states' && preg_match('/(?:for|from|targeting)\s+(?:US|U\.S\.?)(?![\pL\pN])/u',$text)) return true;
        $readers='(?:travellers|travelers|visitors|guests|tourists|readers|audiences|people|families|residents|clients)';
        foreach (self::aliases($point) as $alias) {
            $name=self::normalize($alias);
            if ($name==='' || in_array($name,['us','u s'],true)) continue;
            $name=preg_quote($name,'/');
            if (preg_match('/(?:^| )(?:(?:for|targeting) (?:'.$readers.' (?:from |in |based in )?)?|'.$readers.' (?:from|in|based in) )'.$name.'(?: |$)/',$normalized)) return true;
            if (preg_match('/(?:^| )'.$name.' '.$readers.'(?: |$)/',$normalized)) return true;
        }
        return false;
    }

    public static function matches(string $text, string $point): bool
    {
        $normalized = ' '.self::normalize($text).' ';
        // Mask longer names belonging to a different country before checking aliases.
        static $shadows=[];
        $key=self::canonical($point);
        if ($key==='united states') $normalized=preg_replace('/\b(?:north|south|central|latin) american(?:s)?\b/',' ',$normalized) ?? $normalized;
        if (!isset($shadows[$key])) {
            $shadows[$key]=[];
            $catalog=self::catalog();
            $names=$catalog['groups'][$key]['names'] ?? [$key];
            foreach ($catalog['groups'] as $otherKey=>$other) {
                if ($otherKey===$key) continue;
                foreach ($other['names'] as $phrase) {
                    foreach ($names as $alias) {
                        if ($alias!=='' && $alias!==$phrase && str_contains(' '.$phrase.' ',' '.$alias.' ')) {
                            $shadows[$key][]=$phrase; break;
                        }
                    }
                }
            }
        }
        foreach ($shadows[$key] as $phrase) {
            $normalized=preg_replace('/(?<![a-z0-9])'.preg_quote($phrase,'/').'(?![a-z0-9])/',' ',$normalized) ?? $normalized;
        }
        foreach (self::aliases($point) as $alias) {
            // Lowercase "us" is a pronoun; accept the short acronym only in uppercase.
            if (in_array(self::normalize($alias),['us','u s'],true)) {
                if (preg_match('/(?<![\pL\pN])(?:US|U\.S\.?)(?![\pL\pN])/u', $text)) return true;
                continue;
            }
            $needle = self::normalize($alias);
            if ($needle !== '' && str_contains($normalized, ' '.$needle.' ')) return true;
        }
        return false;
    }
}
