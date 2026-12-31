<?php

namespace CommerceGuys\Intl\Currency;

use CommerceGuys\Intl\Locale;
use CommerceGuys\Intl\Exception\UnknownCurrencyException;

/**
 * Manages currencies based on JSON definitions.
 */
class CurrencyRepository implements CurrencyRepositoryInterface
{
    /**
     * The default locale.
     *
     * @var string
     */
    protected string $defaultLocale;

    /**
     * The fallback locale.
     *
     * @var string
     */
    protected string $fallbackLocale;

    /**
     * The path where per-locale definitions are stored.
     *
     * @var string
     */
    protected string $definitionPath;

    /**
     * Per-locale currency definitions.
     *
     * @var array
     */
    protected array $definitions = [];

    /**
     * The available locales.
     *
     * @var array
     */
    protected array $availableLocales = [
        'af', 'af-NA', 'agq', 'ak', 'am', 'ar', 'ar-DJ', 'ar-ER', 'ar-KM',
        'ar-LB', 'ar-SO', 'ar-SS', 'as', 'asa', 'ast', 'az', 'ba', 'bal-Latn',
        'bas', 'be', 'bez', 'bg', 'blo', 'bn', 'bn-IN', 'br', 'brx', 'bs',
        'bs-Cyrl', 'ca', 'ccp', 'ce', 'ceb', 'cgg', 'chr', 'cop', 'cs', 'cv',
        'cy', 'da', 'dav', 'de', 'de-CH', 'de-LI', 'dsb', 'dz', 'ebu', 'ee',
        'el', 'el-polyton', 'en', 'en-001', 'en-AG', 'en-AI', 'en-AU', 'en-BB',
        'en-BI', 'en-BM', 'en-BS', 'en-BW', 'en-BZ', 'en-CA', 'en-CC', 'en-CK',
        'en-CX', 'en-DK', 'en-DM', 'en-ER', 'en-FJ', 'en-FK', 'en-GD', 'en-GE',
        'en-GG', 'en-GH', 'en-GI', 'en-GM', 'en-GY', 'en-ID', 'en-IM', 'en-IN',
        'en-JE', 'en-JM', 'en-KE', 'en-KI', 'en-KN', 'en-KY', 'en-LC', 'en-LR',
        'en-LS', 'en-MG', 'en-MO', 'en-MS', 'en-MT', 'en-MU', 'en-MV', 'en-MW',
        'en-MY', 'en-NA', 'en-NF', 'en-NG', 'en-NO', 'en-NR', 'en-NU', 'en-NZ',
        'en-PG', 'en-PK', 'en-PN', 'en-RW', 'en-SB', 'en-SC', 'en-SE', 'en-SG',
        'en-SH', 'en-SL', 'en-SS', 'en-SZ', 'en-TK', 'en-TO', 'en-TT', 'en-TV',
        'en-TZ', 'en-UG', 'en-VC', 'en-VU', 'en-WS', 'en-ZA', 'en-ZM', 'es',
        'es-419', 'es-AR', 'es-BO', 'es-BR', 'es-BZ', 'es-CL', 'es-CO',
        'es-CR', 'es-CU', 'es-DO', 'es-EC', 'es-GQ', 'es-GT', 'es-HN', 'es-MX',
        'es-NI', 'es-PA', 'es-PE', 'es-PH', 'es-PR', 'es-PY', 'es-SV', 'es-US',
        'es-UY', 'es-VE', 'et', 'eu', 'ewo', 'fa', 'fa-AF', 'fi', 'fil', 'fo',
        'fo-DK', 'fr', 'fr-BI', 'fr-CA', 'fr-CD', 'fr-DJ', 'fr-DZ', 'fr-GN',
        'fr-HT', 'fr-KM', 'fr-MG', 'fr-MR', 'fr-MU', 'fr-RW', 'fr-SC', 'fr-SY',
        'fr-TN', 'fr-VU', 'fur', 'fy', 'ga', 'gd', 'gl', 'gsw', 'gu', 'guz',
        'he', 'hi', 'hi-Latn', 'hr', 'hr-BA', 'hsb', 'hu', 'hy', 'id', 'ig',
        'is', 'it', 'ja', 'jmc', 'ka', 'kab', 'kam', 'kde', 'kea', 'kgp',
        'khq', 'ki', 'kk', 'kk-Arab', 'kln', 'km', 'ko', 'kok', 'ks', 'ksb',
        'ksf', 'ksh', 'ku', 'ky', 'lag', 'lb', 'lg', 'lld', 'ln', 'ln-AO',
        'lo', 'lt', 'lu', 'luo', 'luy', 'lv', 'mas', 'mas-TZ', 'mer', 'mfe',
        'mg', 'mi', 'mk', 'mn', 'mr', 'ms', 'ms-BN', 'ms-ID', 'ms-SG', 'mua',
        'my', 'mzn', 'naq', 'nd', 'ne', 'nl', 'nl-AW', 'nl-BQ', 'nl-SR', 'nmg',
        'nn', 'no', 'nqo', 'nyn', 'or', 'pa', 'pcm', 'pl', 'ps', 'ps-PK', 'pt',
        'pt-AO', 'pt-MO', 'pt-MZ', 'pt-PT', 'pt-ST', 'qu', 'qu-BO', 'qu-EC',
        'rm', 'rn', 'ro', 'ro-MD', 'rof', 'ru', 'ru-BY', 'ru-KG', 'ru-KZ',
        'ru-MD', 'rwk', 'saq', 'sbp', 'sc', 'scn', 'seh', 'ses', 'sg', 'shn',
        'si', 'sk', 'sl', 'sn', 'so', 'so-DJ', 'so-ET', 'so-KE', 'sq', 'sq-MK',
        'sr', 'sr-Cyrl-BA', 'sr-Latn', 'sr-Latn-BA', 'sv', 'sw', 'sw-CD',
        'sw-KE', 'sw-UG', 'syr', 'ta', 'ta-LK', 'ta-MY', 'ta-SG', 'te', 'teo',
        'teo-KE', 'tg', 'th', 'ti', 'ti-ER', 'tk', 'tr', 'tt', 'twq', 'tzm',
        'ug', 'uk', 'ur', 'ur-IN', 'uz', 'uz-Cyrl', 'vec', 'vi', 'vun', 'xh',
        'xnr', 'xog', 'yrl', 'yue', 'yue-Hans', 'zgh', 'zh', 'zh-Hans-HK',
        'zh-Hans-MO', 'zh-Hans-MY', 'zh-Hans-SG', 'zh-Hant', 'zh-Hant-HK',
        'zh-Hant-MO', 'zu',
    ];

    /**
     * Creates a CurrencyRepository instance.
     *
     * @param string $defaultLocale  The default locale. Defaults to 'en'.
     * @param string $fallbackLocale The fallback locale. Defaults to 'en'.
     * @param string|null $definitionPath The path to the currency definitions.
     *                               Defaults to 'resources/currency'.
     */
    public function __construct(string $defaultLocale = 'en', string $fallbackLocale = 'en', ?string $definitionPath = null)
    {
        $this->defaultLocale = $defaultLocale;
        $this->fallbackLocale = $fallbackLocale;
        $this->definitionPath = $definitionPath ?: __DIR__ . '/../../resources/currency/';
    }

    /**
     * {@inheritdoc}
     */
    public function get(string $currencyCode, ?string $locale = null): Currency
    {
        $currencyCode = strtoupper($currencyCode);
        $baseDefinitions = $this->getBaseDefinitions();
        if (!isset($baseDefinitions[$currencyCode])) {
            throw new UnknownCurrencyException($currencyCode);
        }
        $locale = $locale ?: $this->defaultLocale;
        $locale = Locale::resolve($this->availableLocales, $locale, $this->fallbackLocale);
        $definitions = $this->loadDefinitions($locale);
        $currency = new Currency([
            'currency_code' => $currencyCode,
            'numeric_code' => $baseDefinitions[$currencyCode][0],
            'fraction_digits' => $baseDefinitions[$currencyCode][1],
            'display_fraction_digits' => $baseDefinitions[$currencyCode][2] ?? null,
            'locale' => $locale,
        ] + $definitions[$currencyCode]);

        return $currency;
    }

    /**
     * {@inheritdoc}
     */
    public function getAll(?string $locale = null): array
    {
        $locale = $locale ?: $this->defaultLocale;
        $locale = Locale::resolve($this->availableLocales, $locale, $this->fallbackLocale);
        $baseDefinitions = $this->getBaseDefinitions();
        $definitions = $this->loadDefinitions($locale);
        $currencies = [];
        foreach ($definitions as $currencyCode => $definition) {
            $currencies[$currencyCode] = new Currency([
                'currency_code' => $currencyCode,
                'numeric_code' => $baseDefinitions[$currencyCode][0],
                'fraction_digits' => $baseDefinitions[$currencyCode][1],
                'display_fraction_digits' => $baseDefinitions[$currencyCode][2] ?? null,
                'locale' => $locale,
            ] + $definition);
        }

        return $currencies;
    }

    /**
     * {@inheritdoc}
     */
    public function getList(?string $locale = null): array
    {
        $locale = $locale ?: $this->defaultLocale;
        $locale = Locale::resolve($this->availableLocales, $locale, $this->fallbackLocale);
        $definitions = $this->loadDefinitions($locale);
        $list = [];
        foreach ($definitions as $currencyCode => $definition) {
            $list[$currencyCode] = $definition['name'];
        }

        return $list;
    }

    /**
     * Loads the currency definitions for the provided locale.
     *
     * @param string $locale The desired locale.
     *
     * @return array
     */
    protected function loadDefinitions(string $locale): array
    {
        if (!isset($this->definitions[$locale])) {
            $filename = $this->definitionPath . $locale . '.json';
            $this->definitions[$locale] = json_decode(file_get_contents($filename), true);
        }

        return $this->definitions[$locale];
    }

    /**
     * Gets the base currency definitions.
     *
     * Contains data common to all locales: numeric code, fraction digits.
     *
     * @return array
     *   An array of definitions, keyed by currency code.
     *   Each definition is a numerically indexed array containing:
     *   - The numeric code (ISO 4217).
     *   - The fraction digits (ISO 4217 minor units).
     *   - The display fraction digits (CLDR), only present when different
     *     from the fraction digits.
     */
    protected function getBaseDefinitions(): array
    {
        return [
            'AED' => ['784', 2],
            'AFN' => ['971', 2, 0],
            'ALL' => ['008', 2, 0],
            'AMD' => ['051', 2],
            'AOA' => ['973', 2],
            'ARS' => ['032', 2],
            'AUD' => ['036', 2],
            'AWG' => ['533', 2],
            'AZN' => ['944', 2],
            'BAM' => ['977', 2],
            'BBD' => ['052', 2],
            'BDT' => ['050', 2],
            'BHD' => ['048', 3],
            'BIF' => ['108', 0],
            'BMD' => ['060', 2],
            'BND' => ['096', 2],
            'BOB' => ['068', 2],
            'BRL' => ['986', 2],
            'BSD' => ['044', 2],
            'BTN' => ['064', 2],
            'BWP' => ['072', 2],
            'BYN' => ['933', 2],
            'BZD' => ['084', 2],
            'CAD' => ['124', 2],
            'CDF' => ['976', 2],
            'CHF' => ['756', 2],
            'CLP' => ['152', 0],
            'CNY' => ['156', 2],
            'COP' => ['170', 2, 0],
            'CRC' => ['188', 2],
            'CUP' => ['192', 2],
            'CVE' => ['132', 2],
            'CZK' => ['203', 2],
            'DJF' => ['262', 0],
            'DKK' => ['208', 2],
            'DOP' => ['214', 2],
            'DZD' => ['012', 2],
            'EGP' => ['818', 2],
            'ERN' => ['232', 2],
            'ETB' => ['230', 2],
            'EUR' => ['978', 2],
            'FJD' => ['242', 2],
            'FKP' => ['238', 2],
            'GBP' => ['826', 2],
            'GEL' => ['981', 2],
            'GHS' => ['936', 2],
            'GIP' => ['292', 2],
            'GMD' => ['270', 2],
            'GNF' => ['324', 0],
            'GTQ' => ['320', 2],
            'GYD' => ['328', 2],
            'HKD' => ['344', 2],
            'HNL' => ['340', 2],
            'HTG' => ['332', 2],
            'HUF' => ['348', 2, 0],
            'IDR' => ['360', 2, 0],
            'ILS' => ['376', 2],
            'INR' => ['356', 2],
            'IQD' => ['368', 3, 0],
            'IRR' => ['364', 2, 0],
            'ISK' => ['352', 0],
            'JMD' => ['388', 2],
            'JOD' => ['400', 3],
            'JPY' => ['392', 0],
            'KES' => ['404', 2],
            'KGS' => ['417', 2],
            'KHR' => ['116', 2],
            'KMF' => ['174', 0],
            'KPW' => ['408', 2, 0],
            'KRW' => ['410', 0],
            'KWD' => ['414', 3],
            'KYD' => ['136', 2],
            'KZT' => ['398', 2],
            'LAK' => ['418', 2, 0],
            'LBP' => ['422', 2, 0],
            'LKR' => ['144', 2],
            'LRD' => ['430', 2],
            'LSL' => ['426', 2],
            'LYD' => ['434', 3],
            'MAD' => ['504', 2],
            'MDL' => ['498', 2],
            'MGA' => ['969', 2, 0],
            'MKD' => ['807', 2],
            'MMK' => ['104', 2, 0],
            'MNT' => ['496', 2],
            'MOP' => ['446', 2],
            'MRU' => ['929', 2],
            'MUR' => ['480', 2],
            'MVR' => ['462', 2],
            'MWK' => ['454', 2],
            'MXN' => ['484', 2],
            'MYR' => ['458', 2],
            'MZN' => ['943', 2],
            'NAD' => ['516', 2],
            'NGN' => ['566', 2],
            'NIO' => ['558', 2],
            'NOK' => ['578', 2],
            'NPR' => ['524', 2],
            'NZD' => ['554', 2],
            'OMR' => ['512', 3],
            'PAB' => ['590', 2],
            'PEN' => ['604', 2],
            'PGK' => ['598', 2],
            'PHP' => ['608', 2],
            'PKR' => ['586', 2],
            'PLN' => ['985', 2],
            'PYG' => ['600', 0],
            'QAR' => ['634', 2],
            'RON' => ['946', 2],
            'RSD' => ['941', 2],
            'RUB' => ['643', 2],
            'RWF' => ['646', 0],
            'SAR' => ['682', 2],
            'SBD' => ['090', 2],
            'SCR' => ['690', 2],
            'SDG' => ['938', 2],
            'SEK' => ['752', 2],
            'SGD' => ['702', 2],
            'SHP' => ['654', 2],
            'SLE' => ['925', 2],
            'SOS' => ['706', 2, 0],
            'SRD' => ['968', 2],
            'SSP' => ['728', 2],
            'STN' => ['930', 2],
            'SVC' => ['222', 2],
            'SYP' => ['760', 2, 0],
            'SZL' => ['748', 2],
            'THB' => ['764', 2],
            'TJS' => ['972', 2],
            'TMT' => ['934', 2],
            'TND' => ['788', 3],
            'TOP' => ['776', 2],
            'TRY' => ['949', 2],
            'TTD' => ['780', 2],
            'TWD' => ['901', 2],
            'TZS' => ['834', 2],
            'UAH' => ['980', 2],
            'UGX' => ['800', 0],
            'USD' => ['840', 2],
            'UYU' => ['858', 2],
            'UZS' => ['860', 2],
            'VED' => ['926', 2],
            'VES' => ['928', 2],
            'VND' => ['704', 0],
            'VUV' => ['548', 0],
            'WST' => ['882', 2],
            'XAF' => ['950', 0],
            'XCD' => ['951', 2],
            'XCG' => ['532', 2],
            'XOF' => ['952', 0],
            'XPF' => ['953', 0],
            'YER' => ['886', 2, 0],
            'ZAR' => ['710', 2],
            'ZMW' => ['967', 2],
            'ZWG' => ['924', 2],
        ];
    }
}
