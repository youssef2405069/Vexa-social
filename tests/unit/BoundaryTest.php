<?php

use PHPUnit\Framework\TestCase;

// Additional boundary cases for the expanded registration and media features.
final class BoundaryTest extends TestCase
{
    public function testEmailIsTrimmedAndLowercased(): void
    {
        $this->assertSame('student@example.com', Input::email(' Student@Example.COM '));
    }

    public function testMalformedEmailIsRejected(): void
    {
        $this->expectException(DomainException::class);
        Input::email('student.example.com');
    }

    public function testArrayEmailIsRejected(): void
    {
        $this->expectException(DomainException::class);
        Input::email(['student@example.com']);
    }

    public function testEmailWithNewlineIsRejected(): void
    {
        $this->expectException(DomainException::class);
        Input::email("student@example.com\nother@example.com");
    }

    public function testMaximumUsernameLength(): void
    {
        $name = str_repeat('a', 30);
        $this->assertSame($name, Input::username($name));
    }

    public function testOverlongUsernameIsRejected(): void
    {
        $this->expectException(DomainException::class);
        Input::username(str_repeat('a', 31));
    }

    public function testLargestAllowedIdentifier(): void
    {
        $this->assertSame(2147483647, Input::id('2147483647'));
    }

    public function testOutOfRangeIdentifierIsRejected(): void
    {
        $this->expectException(DomainException::class);
        Input::id('2147483648');
    }

    public function testArrayIdentifierIsRejected(): void
    {
        $this->expectException(DomainException::class);
        Input::id(['1']);
    }

    public function testDecimalIdentifierIsRejected(): void
    {
        $this->expectException(DomainException::class);
        Input::id('1.5');
    }

    public function testExactPasswordByteLimit(): void
    {
        $password = str_repeat('أ', 36);
        $this->assertSame($password, Input::password($password, Input::PASSWORD_MIN));
    }

    public function testNullBytePasswordIsRejected(): void
    {
        $this->expectException(DomainException::class);
        Input::password("Password\0Hidden", Input::PASSWORD_MIN);
    }

    public function testInvalidUtf8TextIsRejected(): void
    {
        $this->expectException(DomainException::class);
        Input::text("\xFF", 'Post', Input::BODY_LIMIT);
    }

    public function testLocalFileCannotPretendToBeAnHttpUpload(): void
    {
        // A real file on disk is not a trusted PHP HTTP upload.
        $file = tempnam(sys_get_temp_dir(), 'vexa-test-');
        try {
            file_put_contents($file, 'file content');
            $this->expectException(DomainException::class);
            Media::save(['error' => UPLOAD_ERR_OK, 'tmp_name' => $file, 'size' => 12]);
        } finally {
            unlink($file);
        }
    }

    public function testMissingMediaReturnsNotFound(): void
    {
        $this->expectException(HttpError::class);
        $this->expectExceptionCode(404);
        Media::send(null);
    }
}
