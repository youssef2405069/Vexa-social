<?php

if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/../classes/Input.php';

function equal(mixed $actual, mixed $expected): void
{
    if ($actual !== $expected) {
        throw new RuntimeException('Unexpected result: ' . var_export($actual, true));
    }
}

function rejects(callable $operation): void
{
    try {
        $operation();
    } catch (DomainException) {
        return;
    }
    throw new RuntimeException('Invalid input was accepted.');
}

$cases = [
    'Valid username is trimmed' => fn() => equal(Input::username(' member_1 '), 'member_1'),
    'Short username is rejected' => fn() => rejects(fn() => Input::username('ab')),
    'Invalid username is rejected' => fn() => rejects(fn() => Input::username('a b')),
    'Maximum Unicode title length is accepted' => fn() => equal(Input::text(str_repeat('أ', 120), 'Title', Input::TITLE_LIMIT), str_repeat('أ', 120)),
    'Title beyond maximum is rejected' => fn() => rejects(fn() => Input::text(str_repeat('x', 121), 'Title', Input::TITLE_LIMIT)),
    'Blank required value is rejected' => fn() => rejects(fn() => Input::text('  ', 'Post', Input::BODY_LIMIT)),
    'Malformed array value is rejected' => fn() => rejects(fn() => Input::text([], 'Post', Input::BODY_LIMIT)),
    'Blank optional value is accepted' => fn() => equal(Input::text(' ', 'Game', Input::VALUE_LIMIT, false), ''),
    'An exact-length field value is accepted' => fn() => equal(Input::text(str_repeat('x', 80), 'Game', Input::VALUE_LIMIT), str_repeat('x', 80)),
    'Valid record identifier is returned as int' => fn() => equal(Input::id('10'), 10),
    'Zero ID is rejected' => fn() => rejects(fn() => Input::id(0)),
    'Password minimum is measured in characters' => fn() => rejects(fn() => Input::password('أبجده', 8)),
    'Password byte limit is enforced' => fn() => rejects(fn() => Input::password(str_repeat('أ', 37), 8)),
    'Password preserves spaces' => fn() => equal(Input::password(' My Pass ', 8), ' My Pass '),
];

foreach ($cases as $name => $test) {
    $test();
    echo "PASS $name\n";
}
echo count($cases) . " validation tests passed.\n";
