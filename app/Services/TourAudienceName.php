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
        'Denmark|Danish|Danes', 'Djibouti|Djiboutian|Djiboutians', 'Dominica|Dominican', 'Dominican Republic|Dominican Republic nationals', 'DR Congo|Democratic Republic of the Congo|DRC|Congo Kinshasa', 'Republic of the Congo|Congo Brazzaville',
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
        'England|English', 'Scotland|Scottish|Scots', 'Wales|Welsh', 'Northern Ireland|Northern Irish', 'Hong Kong|Hong Kongers',
    ];

    public static function normalize(string $value): string
    {
        $value = Str::ascii(html_entity_decode(strip_tags($value), ENT_QUOTES, 'UTF-8'));
        $value = str_replace('&', ' and ', $value);
        return Str::squish(preg_replace('/[^a-z0-9]+/i', ' ', strtolower($value)) ?? '');
    }

    public static function aliases(string $point): array
    {
        $name = self::normalize($point);
        foreach (self::GROUPS as $group) {
            $aliases = explode('|', $group);
            if (in_array($name, array_map(self::normalize(...), $aliases), true)) {
                return array_values(array_unique([$point, ...$aliases]));
            }
        }
        return [$point];
    }

    public static function matches(string $text, string $point): bool
    {
        $normalized = ' '.self::normalize($text).' ';
        foreach (self::aliases($point) as $alias) {
            // Lowercase "us" is a pronoun; accept the short acronym only in uppercase.
            if ($alias === 'US' || $alias === 'U.S.') {
                if (preg_match('/(?<![\pL\pN])'.preg_quote($alias, '/').'(?![\pL\pN])/u', $text)) return true;
                continue;
            }
            $needle = self::normalize($alias);
            if ($needle !== '' && str_contains($normalized, ' '.$needle.' ')) return true;
        }
        return false;
    }
}
