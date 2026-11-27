<?php

use App\Services\Totp;

// RFC 6238 Appendix B test vectors (SHA-1, 8 digits), secret = ASCII "12345678901234567890"
$secret = Totp::base32Encode('12345678901234567890');

it('matches the RFC 6238 test vectors', function () use ($secret) {
    foreach ([59 => '94287082', 1111111109 => '07081804', 1111111111 => '14050471', 1234567890 => '89005924', 2000000000 => '69279037', 20000000000 => '65353130'] as $t => $code) {
        expect(Totp::code($secret, $t, 8))->toBe($code);
    }
});

it('verifies within one step either side and rejects outside', function () use ($secret) {
    $t = 1111111109;
    $c = Totp::code($secret, $t);
    expect(Totp::verify($secret, $c, $t))->toBeTrue()
        ->and(Totp::verify($secret, $c, $t + 30))->toBeTrue()
        ->and(Totp::verify($secret, $c, $t - 30))->toBeTrue()
        ->and(Totp::verify($secret, $c, $t + 90))->toBeFalse()
        ->and(Totp::verify($secret, 'abcdef', $t))->toBeFalse()
        ->and(Totp::verify($secret, '12345', $t))->toBeFalse();
});

it('round-trips base32', function () {
    $raw = random_bytes(20);
    expect(Totp::base32Decode(Totp::base32Encode($raw)))->toBe($raw);
});
