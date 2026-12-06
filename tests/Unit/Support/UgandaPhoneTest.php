<?php

use App\Support\UgandaPhone;

test('ugandan numbers in any common form normalise to E.164', function (string $typed) {
    expect(UgandaPhone::normalise($typed))->toBe('+256772418230');
})->with([
    'local' => '0772418230',
    'local with spaces' => '0772 418 230',
    'national' => '772418230',
    'international' => '+256 772-418-230',
    'international without plus' => '256772418230',
]);

test('numbers that are not ugandan are refused', function (?string $typed) {
    expect(UgandaPhone::normalise($typed))->toBeNull();
})->with([
    'too short' => '077241823',
    'another country' => '+254712345678',
    'zero after the country code' => '+2560772418230',
    'empty' => '',
    'missing' => null,
]);

test('a stored number is shown grouped', function () {
    expect(UgandaPhone::format('+256772418230'))->toBe('+256 772 418 230');
});
