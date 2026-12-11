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
}
