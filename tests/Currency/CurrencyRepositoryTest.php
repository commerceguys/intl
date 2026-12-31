<?php

namespace CommerceGuys\Intl\Tests\Currency;

use CommerceGuys\Intl\Currency\Currency;
use CommerceGuys\Intl\Currency\CurrencyRepository;
use CommerceGuys\Intl\Exception\UnknownCurrencyException;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\TestCase;

/**
 * @coversDefaultClass \CommerceGuys\Intl\Currency\CurrencyRepository
 */
final class CurrencyRepositoryTest extends TestCase
{
    /**
     * Currency definitions.
     *
     * @var array
     */
    protected $definitions = [
        'en' => [
            'RSD' => [
                'name' => 'Serbian Dinar',
            ],
            'USD' => [
                'name' => 'US Dollar',
                'symbol' => '$',
            ],
        ],
        'es' => [
            'RSD' => [
                'name' => 'dinar serbio',
            ],
            'USD' => [
                'name' => 'dólar estadounidense',
                'symbol' => 'US$',
            ],
        ],
        'de' => [
            'RSD' => [
                'name' => 'Serbischer Dinar',
            ],
            'USD' => [
                'name' => 'US-Dollar',
                'symbol' => '$',
            ],
        ],
    ];

    /**
     * @covers ::__construct
     */
    public function testConstructor()
    {
        // Mock the existence of JSON definitions on the filesystem.
        $root = vfsStream::setup('resources');
        foreach ($this->definitions as $locale => $data) {
            vfsStream::newFile('currency/' . $locale . '.json')->at($root)->setContent(json_encode($data));
        }

        // Instantiate the currency repository and confirm that the definition path
        // was properly set.
        $currencyRepository = new CurrencyRepository('de', 'en', 'vfs://resources/currency/');
        $reflectedCurrencyRepository = new \ReflectionObject($currencyRepository);
        $reflectedDefinitionPath = $reflectedCurrencyRepository->getProperty('definitionPath');
        $this->assertEquals('vfs://resources/currency/',  $reflectedDefinitionPath->getValue($currencyRepository));

        return $currencyRepository;
    }

    /**
     * @covers ::get
     * @covers ::loadDefinitions
     *
     * @uses \CommerceGuys\Intl\Currency\Currency
     * @uses \CommerceGuys\Intl\Locale
     * @depends testConstructor
     */
    public function testGet($currencyRepository)
    {
        // Explicit locale.
        $currency = $currencyRepository->get('USD', 'es');
        $this->assertInstanceOf(Currency::class, $currency);
        $this->assertEquals('USD', $currency->getCurrencyCode());
        $this->assertEquals('dólar estadounidense', $currency->getName());
        $this->assertEquals('840', $currency->getNumericCode());
        $this->assertEquals('2', $currency->getFractionDigits());
        $this->assertEquals('US$', $currency->getSymbol());
        $this->assertEquals('es', $currency->getLocale());

        // Default locale, lowercase currency code.
        $currency = $currencyRepository->get('usd');
        $this->assertInstanceOf(Currency::class, $currency);
        $this->assertEquals('USD', $currency->getCurrencyCode());
        $this->assertEquals('US-Dollar', $currency->getName());
        $this->assertEquals('$', $currency->getSymbol());
        $this->assertEquals('de', $currency->getLocale());

        // Fallback locale.
        $currency = $currencyRepository->get('USD', 'INVALID-LOCALE');
        $this->assertInstanceOf(Currency::class, $currency);
        $this->assertEquals('USD', $currency->getCurrencyCode());
        $this->assertEquals('US Dollar', $currency->getName());
        $this->assertEquals('$', $currency->getSymbol());
        $this->assertEquals('en', $currency->getLocale());
    }

    /**
     * @covers ::get
     * @covers ::loadDefinitions
     *
     * @uses \CommerceGuys\Intl\Locale
     *
     * @depends testConstructor
     */
    public function testGetInvalidCurrency($currencyRepository)
    {
        $this->expectException(UnknownCurrencyException::class);
        $currencyRepository->get('INVALID');
    }

    /**
     * @covers ::get
     *
     * @uses \CommerceGuys\Intl\Currency\Currency
     * @uses \CommerceGuys\Intl\Locale
     */
    public function testFractionDigits()
    {
        // Fraction digits come from ISO 4217, not CLDR (which has HUF at 0).
        $currencyRepository = new CurrencyRepository();
        $expected = ['HUF' => 2, 'IQD' => 3, 'JPY' => 0, 'USD' => 2];
        foreach ($expected as $currencyCode => $fractionDigits) {
            $this->assertSame($fractionDigits, $currencyRepository->get($currencyCode)->getFractionDigits(), $currencyCode);
        }

        // Display fraction digits come from CLDR.
        $this->assertSame(0, $currencyRepository->get('HUF')->getDisplayFractionDigits());
        $this->assertSame(2, $currencyRepository->get('USD')->getDisplayFractionDigits());
        $this->assertSame(0, $currencyRepository->getAll()['HUF']->getDisplayFractionDigits());
    }

    /**
     * @covers ::get
     * @covers ::getAll
     * @covers ::loadDefinitions
     *
     * @uses \CommerceGuys\Intl\Currency\Currency
     * @uses \CommerceGuys\Intl\Locale
     *
     * @dataProvider regionalSymbolProvider
     */
    public function testRegionalSymbols($locale, $currencyCode, $expectedSymbol, $parentLocale, $parentSymbol)
    {
        $currencyRepository = new CurrencyRepository();
        $currency = $currencyRepository->get($currencyCode, $locale);
        $parentCurrency = $currencyRepository->get($currencyCode, $parentLocale);
        $this->assertSame($expectedSymbol, $currency->getSymbol());
        $this->assertSame($expectedSymbol, $currencyRepository->getAll($locale)[$currencyCode]->getSymbol());
        $this->assertSame($parentSymbol, $parentCurrency->getSymbol());
        $this->assertSame($parentCurrency->getName(), $currency->getName());
    }

    /**
     * Provides locales with the same currency names as their parent, but a different symbol.
     */
    public static function regionalSymbolProvider(): array
    {
        return [
            ['en-NZ', 'NZD', '$', 'en-001', 'NZ$'],
            ['en-ZA', 'ZAR', 'R', 'en-001', 'ZAR'],
            ['es-AR', 'ARS', '$', 'es-419', 'ARS'],
            ['es-CO', 'COP', '$', 'es-419', 'COP'],
            ['fr-TN', 'TND', 'DT', 'fr', 'TND'],
            // Aliased to zh-Hans-SG.
            ['zh-SG', 'SGD', '$', 'zh', 'SGD'],
        ];
    }

    /**
     * @covers ::get
     *
     * @uses \CommerceGuys\Intl\Currency\Currency
     * @uses \CommerceGuys\Intl\Locale
     */
    public function testInvisibleSymbols()
    {
        // CLDR has a zero width space as the CVE symbol in these locales.
        $currencyRepository = new CurrencyRepository();
        $this->assertSame('CVE', $currencyRepository->get('CVE', 'kea')->getSymbol());
        $this->assertSame('CVE', $currencyRepository->get('CVE', 'pt-CV')->getSymbol());
    }

    /**
     * @covers ::getAll
     * @covers ::loadDefinitions
     *
     * @uses \CommerceGuys\Intl\Currency\Currency
     * @uses \CommerceGuys\Intl\Locale
     * @depends testConstructor
     */
    public function testGetAll($currencyRepository)
    {
        // Explicit locale.
        $currencies = $currencyRepository->getAll('es');
        $this->assertArrayHasKey('RSD', $currencies);
        $this->assertArrayHasKey('USD', $currencies);
        $this->assertEquals('dinar serbio', $currencies['RSD']->getName());
        $this->assertEquals('dólar estadounidense', $currencies['USD']->getName());
        $this->assertEquals('RSD', $currencies['RSD']->getSymbol());
        $this->assertEquals('US$', $currencies['USD']->getSymbol());

        // Default locale.
        $currencies = $currencyRepository->getAll();
        $this->assertArrayHasKey('RSD', $currencies);
        $this->assertArrayHasKey('USD', $currencies);
        $this->assertEquals('Serbischer Dinar', $currencies['RSD']->getName());
        $this->assertEquals('US-Dollar', $currencies['USD']->getName());
        $this->assertEquals('RSD', $currencies['RSD']->getSymbol());
        $this->assertEquals('$', $currencies['USD']->getSymbol());

        // Fallback locale.
        $currencies = $currencyRepository->getAll('INVALID-LOCALE');
        $this->assertArrayHasKey('RSD', $currencies);
        $this->assertArrayHasKey('USD', $currencies);
        $this->assertEquals('Serbian Dinar', $currencies['RSD']->getName());
        $this->assertEquals('US Dollar', $currencies['USD']->getName());
        $this->assertEquals('RSD', $currencies['RSD']->getSymbol());
        $this->assertEquals('$', $currencies['USD']->getSymbol());
    }

    /**
     * @covers ::getList
     * @covers ::loadDefinitions
     *
     * @uses \CommerceGuys\Intl\Locale
     * @depends testConstructor
     */
    public function testGetList($currencyRepository)
    {
        // Explicit locale.
        $list = $currencyRepository->getList('es');
        $this->assertEquals(['RSD' => 'dinar serbio', 'USD' => 'dólar estadounidense'], $list);

        // Default locale.
        $list = $currencyRepository->getList();
        $this->assertEquals(['RSD' => 'Serbischer Dinar', 'USD' => 'US-Dollar'], $list);

        // Fallback locale.
        $list = $currencyRepository->getList('INVALID-LOCALE');
        $this->assertEquals(['RSD' => 'Serbian Dinar', 'USD' => 'US Dollar'], $list);
    }
}
