<?php

namespace Tests\Unit;

use App\Support\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneNumberTest extends TestCase
{
    public static function numbers(): array
    {
        return [
            'béninois 10 chiffres' => ['01 97 00 00 00', '+2290197000000'],
            'béninois avec indicatif' => ['+229 01 97 00 00 00', '+2290197000000'],
            'béninois 00229' => ['00229 0197000000', '+2290197000000'],
            'ancien format 8 chiffres' => ['97 00 00 00', '+2290197000000'],
            'ancien format avec indicatif' => ['+229 97000000', '+2290197000000'],
            'France' => ['+33 6 12 34 56 78', '+33612345678'],
            'Canada 00' => ['001 514 555 0199', '+15145550199'],
            'trop court' => ['12345', null],
            'vide' => ['', null],
            'béninois invalide' => ['+229 0297000000', null],
        ];
    }

    #[DataProvider('numbers')]
    public function test_normalize(string $input, ?string $expected): void
    {
        $this->assertSame($expected, PhoneNumber::normalize($input));
    }

    public static function nationalNumbers(): array
    {
        return [
            'Côte d\'Ivoire' => ['07 01 02 03 04', '225', '+2250701020304'],
            'indicatif sans le +' => ['225 07 01 02 03 04', '225', '+2250701020304'],
            'Togo, pas le Bénin' => ['90 12 34 56', '228', '+22890123456'],
            'Sénégal' => ['77 123 45 67', '221', '+221771234567'],
            'Cameroun' => ['6 71 23 45 67', '237', '+237671234567'],
            'Congo garde le 0' => ['06 123 45 67', '242', '+242061234567'],
            'France retire le 0' => ['06 12 34 56 78', '33', '+33612345678'],
            'indicatif prioritaire' => ['+229 01 97 00 00 00', '225', '+2290197000000'],
            '0 en trop après +33' => ['+33 06 12 34 56 78', '229', '+33612345678'],
            'autre pays avec +' => ['+212 612 345 678', 'autre', '+212612345678'],
            'autre pays sans +' => ['612345678', 'autre', null],
            'numéro trop court' => ['07 01 02', '225', null],
        ];
    }

    #[DataProvider('nationalNumbers')]
    public function test_number_is_read_for_the_chosen_country(string $input, string $country, ?string $expected): void
    {
        $this->assertSame($expected, PhoneNumber::normalize($input, $country));
    }

    public function test_tenants_default_to_the_country_of_the_housing(): void
    {
        $this->assertSame('225', PhoneNumber::localCountry('+2250701020304'));
        $this->assertSame('229', PhoneNumber::localCountry('+33612345678')); // diaspora
        $this->assertSame('229', PhoneNumber::localCountry(null));
    }
}
