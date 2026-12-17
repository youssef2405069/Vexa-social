<?php

use PHPUnit\Framework\TestCase;

final class MediaTest extends TestCase
{
    public function testOptionalUpload(): void
    {
        $this->assertNull(Media::save(null));
        $this->assertNull(Media::save(['error' => UPLOAD_ERR_NO_FILE]));
    }

    public function testFailedUpload(): void
    {
        $this->expectException(DomainException::class);
        Media::save(['error' => UPLOAD_ERR_PARTIAL]);
    }
}
