<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Siberfx\MpesaPayment\Cache\ArrayCache;
use Siberfx\MpesaPayment\Exceptions\ValidationException;
use Siberfx\MpesaPayment\Support\Amount;
use Siberfx\MpesaPayment\Support\Phone;

final class SupportTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function phones(): iterable
    {
        yield 'local' => ['0712345678', '254712345678'];
        yield 'spaced' => ['0712 345 678', '254712345678'];
        yield 'international' => ['+254712345678', '254712345678'];
        yield 'plain' => ['254712345678', '254712345678'];
        yield 'short' => ['712345678', '254712345678'];
        yield 'new prefix' => ['0110123456', '254110123456'];
        yield 'double zero' => ['00254712345678', '254712345678'];
    }

    #[DataProvider('phones')]
    public function test_phone_numbers_are_normalized(string $input, string $expected): void
    {
        self::assertSame($expected, Phone::normalize($input));
    }

    public function test_phone_numbers_for_other_markets(): void
    {
        self::assertSame('255754123456', Phone::normalize('0754 123 456', '255'));
    }

    public function test_invalid_phone_numbers_are_rejected(): void
    {
        self::assertFalse(Phone::isValid('12'));
        self::assertFalse(Phone::isValid('abc'));

        $this->expectException(ValidationException::class);
        Phone::normalize('0012');
    }

    public function test_phone_masking(): void
    {
        self::assertSame('254712***678', Phone::mask('254712345678'));
    }

    public function test_amounts(): void
    {
        self::assertSame(100, Amount::whole('100'));
        self::assertSame(100, Amount::whole(100.0));
        self::assertSame('10.50', Amount::decimal(10.5));

        $this->expectException(ValidationException::class);
        Amount::whole(10.5);
    }

    public function test_amounts_must_be_positive(): void
    {
        $this->expectException(ValidationException::class);

        Amount::whole(0);
    }

    public function test_array_cache_expiry(): void
    {
        $cache = new ArrayCache();
        $cache->set('a', 'value', 60);
        $cache->set('b', 'value', -1);

        self::assertSame('value', $cache->get('a'));
        self::assertFalse($cache->has('b'));
        self::assertSame('fallback', $cache->get('missing', 'fallback'));
    }
}
