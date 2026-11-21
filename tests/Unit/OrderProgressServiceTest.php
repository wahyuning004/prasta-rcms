<?php

namespace Tests\Unit;

use App\Services\OrderProgressService;
use PHPUnit\Framework\TestCase;

class OrderProgressServiceTest extends TestCase
{
    public function test_standard_stages_contain_six_stages(): void
    {
        $stages = OrderProgressService::stages();

        $this->assertCount(6, $stages);
        $this->assertEquals(1, $stages[1]['order']);
        $this->assertEquals(15, $stages[1]['percentage']);
        $this->assertEquals(6, $stages[6]['order']);
        $this->assertEquals(100, $stages[6]['percentage']);
    }

    public function test_resolve_stage_recognizes_hasil_layanan_diterbitkan(): void
    {
        $service = new OrderProgressService();

        $stage = $service->resolveStage('hasil_layanan_diterbitkan');

        $this->assertEquals('completed', $stage['code']);
        $this->assertEquals(6, $stage['order']);
        $this->assertEquals('Hasil Layanan Diterbitkan', $stage['name']);
        $this->assertEquals(100, $stage['percentage']);
    }

    public function test_resolve_stage_recognizes_revisi_hasil_layanan(): void
    {
        $service = new OrderProgressService();

        $stage = $service->resolveStage('revisi_hasil_layanan');

        $this->assertEquals('completed', $stage['code']);
        $this->assertEquals(6, $stage['order']);
        $this->assertEquals(100, $stage['percentage']);
    }

    public function test_resolve_stage_recognizes_revokasi_hasil_layanan(): void
    {
        $service = new OrderProgressService();

        $stage = $service->resolveStage('revokasi_hasil_layanan');

        $this->assertEquals('awaiting_approval', $stage['code']);
        $this->assertEquals(5, $stage['order']);
        $this->assertEquals(85, $stage['percentage']);
    }
}
