<?php

namespace Tests\Unit;

use App\Enums\QueueStatus;
use PHPUnit\Framework\TestCase;

class QueueStatusTest extends TestCase
{
    public function test_legacy_value_maps_detailed_status_to_registration_status(): void
    {
        $this->assertSame('dipanggil', QueueStatus::SedangDiperiksa->legacyValue());
        $this->assertSame('batal', QueueStatus::BelumDilayani->legacyValue());
        $this->assertSame('batal', QueueStatus::Dibatalkan->legacyValue());
        $this->assertSame('selesai', QueueStatus::Selesai->legacyValue());
    }

    public function test_valid_transitions(): void
    {
        $this->assertSame(['dipanggil', 'belum_dilayani', 'dibatalkan'], QueueStatus::transisiDari('menunggu'));
        $this->assertSame(['sedang_diperiksa', 'belum_dilayani', 'dibatalkan'], QueueStatus::transisiDari('dipanggil'));
        $this->assertSame(['selesai'], QueueStatus::transisiDari('sedang_diperiksa'));
    }

    public function test_finished_queue_cannot_move_unless_admin_reopens_it(): void
    {
        $this->assertSame([], QueueStatus::transisiDari('selesai'));
        $this->assertSame(['menunggu'], QueueStatus::transisiDari('selesai', admin: true));
        $this->assertSame([], QueueStatus::transisiDari('status_ngawur'));
    }

    public function test_active_statuses_exclude_final_states(): void
    {
        $this->assertSame(['menunggu', 'dipanggil', 'sedang_diperiksa'], QueueStatus::aktif());
        $this->assertSame('Sedang diperiksa', QueueStatus::SedangDiperiksa->label());
    }
}
