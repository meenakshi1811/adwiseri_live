<?php

namespace App\Support;

/**
 * Application names in lists and drop-downs start with the application's country, so similar categories
 * in different countries can be told apart: "Canada - Study Visa (12 months or longer) (KVS33II0)".
 *
 * Subscribers in regulated regions (UK, US, Australia, Canada, NZ ...) often already have the country in
 * the category name ("UK - Skilled Worker", "UAE - Golden Visa", "Australian Partner Visa"). The country
 * is only added when the name does not already show it, by its name, a short form or its adjective.
 *
 * A country name of 10 or more letters is shown as a short code of at most 3 letters, so the list stays
 * readable: "UK - Transit Visa", "UAE - Visit - Business", "NZ - Working Holiday Maker", "AFG - ...".
 * Shorter names are shown in full: "Canada - Study Visa ...", "India - ...".
 */
final class ApplicationCountryLabel
{
    /** Short forms and adjectives that count as "the country is shown", keyed by lower-case country name. */
    private const ALIASES = [
        'united kingdom' => ['UK', 'U.K.', 'GB', 'Britain', 'British', 'England', 'English', 'Scotland', 'Scottish', 'Wales', 'Welsh'],
        'uk' => ['United Kingdom', 'U.K.', 'GB', 'Britain', 'British', 'England', 'English', 'Scotland', 'Scottish', 'Wales', 'Welsh'],
        'united states' => ['US', 'U.S.', 'USA', 'U.S.A.', 'America', 'American'],
        'united states of america' => ['US', 'U.S.', 'USA', 'U.S.A.', 'United States', 'America', 'American'],
        'usa' => ['US', 'U.S.', 'U.S.A.', 'United States', 'America', 'American'],
        'us' => ['USA', 'U.S.', 'U.S.A.', 'United States', 'America', 'American'],
        'united arab emirates' => ['UAE', 'U.A.E.', 'Emirates', 'Emirati', 'Dubai', 'Abu Dhabi'],
        'uae' => ['United Arab Emirates', 'U.A.E.', 'Emirates', 'Emirati', 'Dubai', 'Abu Dhabi'],
        'australia' => ['AUS', 'Australian', 'Aussie'],
        'canada' => ['Canadian', 'CAN'],
        'new zealand' => ['NZ', 'N.Z.', 'Kiwi'],
        'ireland' => ['Irish', 'IRL'],
        'saudi arabia' => ['KSA', 'Saudi'],
        'hong kong' => ['HK', 'HKSAR'],
        'singapore' => ['SG', 'Singaporean'],
        'netherlands' => ['Dutch', 'Holland', 'NL'],
        'germany' => ['German', 'DE'],
        'france' => ['French'],
        'south africa' => ['RSA'],
        'south korea' => ['Korea', 'Korean'],
        'philippines' => ['Filipino', 'Philippine'],
        'switzerland' => ['Swiss'],
        'sweden' => ['Swedish'],
        'norway' => ['Norwegian'],
        'denmark' => ['Danish'],
        'finland' => ['Finnish'],
        'spain' => ['Spanish'],
        'portugal' => ['Portuguese'],
        'poland' => ['Polish'],
        'china' => ['Chinese', 'PRC'],
        'japan' => ['Japanese'],
        'india' => ['Indian'],
        'pakistan' => ['Pakistani'],
        'qatar' => ['Qatari'],
        'oman' => ['Omani'],
        'kuwait' => ['Kuwaiti'],
        'bahrain' => ['Bahraini'],
        'malaysia' => ['Malaysian'],
        'thailand' => ['Thai'],
        'turkey' => ['Turkish', 'Turkiye', 'Türkiye'],
        'türkiye' => ['Turkey', 'Turkish', 'Turkiye'],
    ];

    /** Country names of this many letters or more are shown as their short code. */
    public const CODE_FROM_LETTERS = 10;

    /** Short codes (at most 3 letters) for countries whose name has 10 or more letters, keyed by lower-case name. */
    private const CODES = [
        'united kingdom' => 'UK', 'united kingdom of great britain and northern ireland' => 'UK', 'great britain' => 'UK',
        'united states' => 'US', 'united states of america' => 'US',
        'united arab emirates' => 'UAE', 'new zealand' => 'NZ', 'saudi arabia' => 'KSA', 'kingdom of saudi arabia' => 'KSA',
        'south africa' => 'RSA', 'afghanistan' => 'AFG', 'azerbaijan' => 'AZE', 'bangladesh' => 'BGD',
        'bosnia and herzegovina' => 'BIH', 'burkina faso' => 'BFA', 'central african republic' => 'CAF',
        'czech republic' => 'CZE', 'democratic republic of the congo' => 'COD', 'republic of the congo' => 'COG',
        'dominican republic' => 'DOM', 'east timor' => 'TLS', 'timor-leste' => 'TLS', 'el salvador' => 'SLV',
        'equatorial guinea' => 'GNQ', 'guinea-bissau' => 'GNB', 'ivory coast' => 'CIV', "cote d'ivoire" => 'CIV',
        'kazakhstan' => 'KAZ', 'kyrgyzstan' => 'KGZ', 'liechtenstein' => 'LIE', 'luxembourg' => 'LUX',
        'madagascar' => 'MDG', 'marshall islands' => 'MHL', 'mauritania' => 'MRT', 'micronesia' => 'FSM',
        'montenegro' => 'MNE', 'mozambique' => 'MOZ', 'netherlands' => 'NLD', 'the netherlands' => 'NLD',
        'north korea' => 'PRK', 'north macedonia' => 'MKD', 'papua new guinea' => 'PNG', 'philippines' => 'PHL',
        'russian federation' => 'RUS', 'saint kitts and nevis' => 'KNA', 'saint lucia' => 'LCA',
        'saint vincent and the grenadines' => 'VCT', 'sao tome and principe' => 'STP', 'seychelles' => 'SYC',
        'sierra leone' => 'SLE', 'solomon islands' => 'SLB', 'south korea' => 'KOR', 'south sudan' => 'SSD',
        'switzerland' => 'CHE', 'tajikistan' => 'TJK', 'trinidad and tobago' => 'TTO', 'turkmenistan' => 'TKM',
        'uzbekistan' => 'UZB', 'vatican city' => 'VAT', 'antigua and barbuda' => 'ATG', 'cayman islands' => 'CYM',
        'british virgin islands' => 'VGB', 'northern ireland' => 'UK', 'isle of man' => 'IMN',
    ];

    /** The country as shown in lists: its short code when the name has 10 or more letters, else the full name. */
    public static function countryText(?string $country): string
    {
        $country = trim((string) $country);
        $letters = preg_replace('/[^\p{L}]/u', '', $country) ?? $country;

        if (mb_strlen($letters) < self::CODE_FROM_LETTERS) {
            return $country;
        }

        $key = mb_strtolower($country);
        if (isset(self::CODES[$key])) {
            return self::CODES[$key];
        }

        // Not listed: the initials of a name of several words ("Cook Islands" -> "CI"), else its first 3 letters.
        $words = array_values(array_filter(
            preg_split('/[\s\-]+/u', $country) ?: [],
            static fn ($word) => !in_array(mb_strtolower($word), ['and', 'of', 'the'], true) && $word !== ''
        ));
        if (count($words) >= 2) {
            return mb_strtoupper(implode('', array_map(static fn ($word) => mb_substr($word, 0, 1), array_slice($words, 0, 3))));
        }

        return mb_strtoupper(mb_substr($letters, 0, 3));
    }

    /** "Country - Name", or just the name when it already shows the country (or there is no country). */
    public static function name(?string $country, ?string $applicationName): string
    {
        $country = trim((string) $country);
        $name = trim((string) $applicationName);

        if ($name === '') {
            return $country;
        }

        if ($country === '' || self::mentionsCountry($name, $country)) {
            return $name;
        }

        return self::countryText($country) . ' - ' . $name;
    }

    /** "Country - Name (ID)", the label used in application drop-downs. */
    public static function label(?string $country, ?string $applicationName, $id): string
    {
        $name = self::name($country, $applicationName);
        $id = trim((string) $id);

        if ($id === '') {
            return $name;
        }

        return $name !== '' ? $name . ' (' . $id . ')' : $id;
    }

    /** Label for an application record (uses visa_country, application_name and application_id). */
    public static function forApplication($application, ?string $id = null): string
    {
        if (!$application) {
            return (string) $id;
        }

        return self::label(
            $application->visa_country ?? null,
            $application->application_name ?? null,
            $id ?? ($application->application_id ?? $application->id ?? '')
        );
    }

    /**
     * Applications for a JSON drop-down feed: id and application_name as before, plus display_name
     * ("Country - Name") and label ("Country - Name (id)"), sorted by label.
     *
     * @return list<array{id: mixed, application_id: mixed, application_name: string, display_name: string, label: string}>
     */
    public static function forDropdown(iterable $applications): array
    {
        $rows = [];
        foreach ($applications as $application) {
            $rows[] = [
                'id' => $application->id,
                'application_id' => $application->application_id ?? null,
                'application_name' => (string) ($application->application_name ?? ''),
                'display_name' => self::name($application->visa_country ?? null, $application->application_name ?? null),
                'label' => self::forApplication($application, (string) $application->id),
            ];
        }

        usort($rows, static fn ($a, $b) => strnatcasecmp($a['label'], $b['label']));

        return $rows;
    }

    public static function mentionsCountry(string $name, string $country): bool
    {
        $key = mb_strtolower($country);
        $terms = array_merge([$country, self::countryText($country)], self::ALIASES[$key] ?? self::adjectives($country));

        foreach ($terms as $term) {
            $term = trim($term);
            if ($term === '') {
                continue;
            }

            // Short upper-case forms (UK, US, NZ ...) must match as written, so "us" or "can" in a sentence do not count.
            $shortCode = mb_strlen($term) <= 4 && mb_strtoupper($term) === $term;
            $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($term, '/') . '(?![\p{L}\p{N}])/u' . ($shortCode ? '' : 'i');

            if (preg_match($pattern, $name)) {
                return true;
            }
        }

        return false;
    }

    /** Common adjective forms for countries not listed above (Kenya -> Kenyan, Brazil -> Brazilian). */
    private static function adjectives(string $country): array
    {
        $base = preg_replace('/[aeiouy]$/i', '', $country);

        return array_unique([$country . 'n', $country . 'ian', $base . 'an', $base . 'ian', $base . 'ese']);
    }
}
