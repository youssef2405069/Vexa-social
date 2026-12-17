<?php

use PHPUnit\Framework\TestCase;

final class InputTest extends TestCase
{
    public function testValidUsername(): void
    {
        // Setup
        $input = ' member_1 ';
        // Call
        $result = Input::username($input);
        // Assertion
        $this->assertSame('member_1', $result);
    }

    public function testShortUsername(): void
    {
        $this->expectException(DomainException::class);
        Input::username('ab');
    }

    public function testInvalidUsername(): void
    {
        $this->expectException(DomainException::class);
        Input::username('a b');
    }

    public function testMaximumUnicodeTitle(): void
    {
        $title = str_repeat('أ', 120);
        $result = Input::text($title, 'Title', Input::TITLE_LIMIT);
        $this->assertSame($title, $result);
    }

    public function testTitleBeyondMaximum(): void
    {
        $this->expectException(DomainException::class);
        Input::text(str_repeat('x', 121), 'Title', Input::TITLE_LIMIT);
    }

    public function testBlankRequiredValue(): void
    {
        $this->expectException(DomainException::class);
        Input::text('  ', 'Post', Input::BODY_LIMIT);
    }

    public function testMalformedArrayValue(): void
    {
        $this->expectException(DomainException::class);
        Input::text([], 'Post', Input::BODY_LIMIT);
    }

    public function testBlankOptionalValue(): void
    {
        $this->assertSame('', Input::text(' ', 'Game', Input::VALUE_LIMIT, false));
    }

    public function testExactLengthField(): void
    {
        $value = str_repeat('x', 80);
        $this->assertSame($value, Input::text($value, 'Game', Input::VALUE_LIMIT));
    }

    public function testValidIdentifier(): void
    {
        $this->assertSame(10, Input::id('10'));
    }

    public function testZeroIdentifier(): void
    {
        $this->expectException(DomainException::class);
        Input::id(0);
    }

    public function testPasswordMinimum(): void
    {
        $this->expectException(DomainException::class);
        Input::password('أبجده', Input::PASSWORD_MIN);
    }

    public function testPasswordByteLimit(): void
    {
        $this->expectException(DomainException::class);
        Input::password(str_repeat('أ', 37), Input::PASSWORD_MIN);
    }

    public function testPasswordPreservesSpaces(): void
    {
        $this->assertSame(' My Pass ', Input::password(' My Pass ', Input::PASSWORD_MIN));
    }

    public function testAllowedChoice(): void
    {
        $this->assertSame('private', Input::choice('private', ['public', 'private']));
    }

    public function testInvalidChoice(): void
    {
        $this->expectException(DomainException::class);
        Input::choice('invalid', ['public', 'private']);
    }
}
