<?php

namespace Tests\Unit;

use App\Models\ServiceResult;
use PHPUnit\Framework\TestCase;

class ServiceResultTest extends TestCase
{
    public function test_service_result_status_helpers(): void
    {
        $result = new ServiceResult(['status' => 'issued']);
        $this->assertTrue($result->isIssued());
        $this->assertFalse($result->isDraft());
        $this->assertEquals('Diterbitkan (Issued)', $result->statusLabel());
        $this->assertStringContainsString('emerald', $result->statusBadge());

        $draft = new ServiceResult(['status' => 'draft']);
        $this->assertTrue($draft->isDraft());
        $this->assertFalse($draft->isIssued());
        $this->assertEquals('Draft (Internal)', $draft->statusLabel());
        $this->assertStringContainsString('amber', $draft->statusBadge());

        $revised = new ServiceResult(['status' => 'revised']);
        $this->assertEquals('Revisi (Revised)', $revised->statusLabel());
        $this->assertStringContainsString('sky', $revised->statusBadge());

        $revoked = new ServiceResult(['status' => 'revoked']);
        $this->assertEquals('Dibatalkan (Revoked)', $revoked->statusLabel());
        $this->assertStringContainsString('rose', $revoked->statusBadge());
    }
}
