<?php

namespace Tests\Feature;

use App\Models\{Doctor, Medicine, Patient, Payment, Prescription, Registration, Schedule, User};
use App\Services\RegistrationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function as(string $username): static { return $this->actingAs(User::where('username', $username)->firstOrFail()); }

    private function token(string $username): string
    {
        return $this->postJson('/api/login', ['username' => $username, 'password' => 'password'])->assertOk()->json('token');
    }

    private function patient(string $nik): Patient
    {
        return Patient::create(['no_rm' => Patient::nextRm(), 'nama' => 'Uji '.$nik, 'nik' => $nik, 'tgl_lahir' => '1990-01-01',
            'jenis_kelamin' => 'P', 'alamat' => 'Sby', 'no_hp' => '081111111111']);
    }

    /** Dokter menulis resep untuk pasien baru; mengembalikan Prescription. */
    private function prescriptionBy(string $doctorUser, string $nik): Prescription
    {
        $doctor = User::where('username', $doctorUser)->firstOrFail()->doctor;
        $schedule = Schedule::where('doctor_id', $doctor->id)->firstOrFail();
        $reg = app(RegistrationService::class)->register($this->patient($nik), $schedule->id);
        $obat = Medicine::where('branch_id', $doctor->branch_id)->firstOrFail();
        $this->withToken($this->token($doctorUser))->postJson("/api/registrations/{$reg->id}/medical-records", [
            'diagnosis' => 'Flu', 'items' => [['medicine_id' => $obat->id, 'jumlah' => 3, 'dosis' => '3x1']],
        ])->assertCreated();

        return Prescription::latest('id')->firstOrFail();
    }

    // ---- Farmasi
    public function test_pharmacy_sees_incoming_prescription_and_dispenses_it(): void
    {
        $rx = $this->prescriptionBy('dokter1', '3578010101900101');

        $this->as('farmasi')->get('/farmasi/resep')->assertOk()->assertSee('Uji 3578010101900101')->assertSee('Serahkan');
        $this->as('farmasi')->post(route('pharmacy.dispense', $rx))->assertSessionHas('ok');

        $rx->refresh();
        $this->assertSame('diserahkan', $rx->status);
        $this->assertNotNull($rx->diserahkan_at);
        $this->assertSame(User::where('username', 'farmasi')->value('id'), (int) $rx->diserahkan_by);

        $this->get('/farmasi/resep')->assertDontSee(route('pharmacy.dispense', $rx)); // sudah tidak di antrean resep
        $this->get('/farmasi/pengeluaran')->assertOk()->assertSee('Uji 3578010101900101')->assertSee('Diserahkan');
    }

    public function test_dispensing_twice_is_rejected(): void
    {
        $rx = $this->prescriptionBy('dokter1', '3578010101900102');
        $this->as('farmasi')->post(route('pharmacy.dispense', $rx))->assertSessionHas('ok');
        $this->post(route('pharmacy.dispense', $rx))->assertSessionHasErrors('resep');
    }

    public function test_pharmacy_cannot_touch_other_branch_prescription(): void
    {
        $rx = $this->prescriptionBy('dokter2', '3578010101900103'); // cabang Sidoarjo, farmasi di Surabaya
        $this->as('farmasi')->get('/farmasi/resep')->assertOk()->assertDontSee('Uji 3578010101900103');
        $this->post(route('pharmacy.dispense', $rx))->assertForbidden();
        $this->assertSame('menunggu', $rx->fresh()->status);
    }

    public function test_pharmacy_pages_are_closed_to_other_roles(): void
    {
        foreach (['pasien', 'dokter1', 'petugas', 'manajemen'] as $u) {
            $this->as($u)->get('/farmasi/resep')->assertForbidden();
            $this->as($u)->get('/farmasi/pengeluaran')->assertForbidden();
        }
        $this->post('/logout');
        $this->get('/farmasi/resep')->assertRedirect('/login');
    }

    public function test_pharmacist_medicine_page_and_dashboard_are_limited_to_own_branch(): void
    {
        $this->as('farmasi')->get('/medicines')->assertOk()->assertSee('Surabaya')->assertDontSee('Mojokerto');
        $this->get('/dashboard')->assertOk()->assertSee('Resep menunggu')->assertDontSee('Pendapatan (lunas)');
    }

    // ---- Dokter
    public function test_doctor_schedule_and_patient_list_only_show_own_data(): void
    {
        $this->prescriptionBy('dokter1', '3578010101900104');
        $this->prescriptionBy('dokter2', '3578010101900105');

        $this->as('dokter1')->get('/dokter/jadwal')->assertOk()->assertSee('Jadwal mendatang')->assertSee('dr. Contoh 1')->assertDontSee('dr. Contoh 2');
        $this->get('/dokter/pasien')->assertOk()->assertSee('Uji 3578010101900104')->assertDontSee('Uji 3578010101900105');
        $this->get('/dokter/pasien?q=3578010101900104')->assertOk()->assertSee('Uji 3578010101900104');
        $this->get('/dokter/pasien?q=tidakada')->assertOk()->assertSee('Belum ada pasien');
    }

    public function test_doctor_pages_are_closed_to_other_roles(): void
    {
        $this->as('pasien')->get('/dokter/jadwal')->assertForbidden();
        $this->as('admin')->get('/dokter/pasien')->assertForbidden();
    }

    // ---- Admin & laporan
    public function test_admin_branch_page_lists_all_three_branches(): void
    {
        $this->as('admin')->get('/admin/cabang')->assertOk()
            ->assertSee('RS Nusantara Medika Surabaya')->assertSee('RS Nusantara Medika Sidoarjo')->assertSee('RS Nusantara Medika Mojokerto');
        $this->as('petugas')->get('/admin/cabang')->assertForbidden();
    }

    public function test_admin_can_cancel_schedule_from_ui_and_registrations_are_flagged(): void
    {
        $schedule = Schedule::whereDoesntHave('registrations')->firstOrFail();
        $reg = app(RegistrationService::class)->register($this->patient('3578010101900106'), $schedule->id);

        $this->as('admin')->get('/admin/jadwal')->assertOk()->assertSee('Ubah status');
        $this->patch(route('admin.schedules.update', $schedule), ['status' => 'dibatalkan'])->assertSessionHas('ok');

        $this->assertSame('dibatalkan', $schedule->fresh()->status);
        $this->assertSame('perlu_jadwal_ulang', $reg->fresh()->status);
        $this->patch(route('admin.schedules.update', $schedule), ['status' => 'ngawur'])->assertSessionHasErrors('status');
        $this->as('petugas')->patch(route('admin.schedules.update', $schedule), ['status' => 'aktif'])->assertForbidden();
    }

    public function test_report_shows_totals_and_exports_csv_for_admin_and_management(): void
    {
        $reg = app(RegistrationService::class)->register($this->patient('3578010101900107'), Schedule::first()->id);
        Payment::create(['registration_id' => $reg->id, 'metode_bayar' => 'tunai', 'jumlah' => 75000, 'status' => 'lunas', 'tanggal_bayar' => now()]);

        foreach (['admin', 'manajemen'] as $u) {
            $this->as($u)->get('/laporan')->assertOk()->assertSee('Per cabang')->assertSee('75.000');
        }
        $csv = $this->as('manajemen')->get('/laporan/export');
        $csv->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('TOTAL', $csv->streamedContent());
        $this->assertStringContainsString('75000', $csv->streamedContent());

        $this->as('pasien')->get('/laporan')->assertForbidden();
        $this->as('petugas')->get('/laporan/export')->assertForbidden();
        $this->as('manajemen')->post('/admin/laporan/bpjs-ulang')->assertForbidden();
    }

    public function test_report_tolerates_garbage_filters(): void
    {
        $this->as('admin')->get('/laporan?from=abc&to=%3Cscript%3E&branch_id=zzz')->assertOk()->assertDontSee('<script>', false);
    }

    // ---- Skenario distraksi: API BPJS mati -> banner -> pulih -> klaim ulang
    public function test_bpjs_outage_banner_and_retry_after_recovery(): void
    {
        $reg = app(RegistrationService::class)->register($this->patient('3578010101900108'), Schedule::first()->id);
        Payment::create(['registration_id' => $reg->id, 'metode_bayar' => 'bpjs', 'jumlah' => 50000, 'status' => 'pending_bpjs', 'tanggal_bayar' => now()]);

        $this->as('admin')->get('/dashboard')->assertOk()->assertSee('API BPJS terganggu');
        $this->get('/laporan')->assertOk()->assertSee('Klaim ulang semua');

        $apiUp = false;
        Http::fake(function () use (&$apiUp) {
            return $apiUp ? Http::response(['id' => 7], 201) : Http::response([], 503);
        });
        $this->post('/admin/laporan/bpjs-ulang')->assertSessionHasErrors('bpjs');
        $this->assertSame('pending_bpjs', Payment::first()->status);

        $apiUp = true; // API BPJS pulih
        $this->post('/admin/laporan/bpjs-ulang')->assertSessionHas('ok');
        $this->assertSame('lunas', Payment::first()->status);
        $this->assertSame('BPJS-000007', Payment::first()->bpjs_reference);
        $this->get('/dashboard')->assertDontSee('API BPJS terganggu');
    }

    public function test_artisan_command_retries_pending_claims(): void
    {
        $reg = app(RegistrationService::class)->register($this->patient('3578010101900109'), Schedule::first()->id);
        Payment::create(['registration_id' => $reg->id, 'metode_bayar' => 'bpjs', 'jumlah' => 1000, 'status' => 'pending_bpjs']);
        Http::fake(['*/posts' => Http::response(['id' => 9], 201)]);

        $this->artisan('bpjs:retry')->expectsOutputToContain('berhasil 1')->assertSuccessful();
        $this->assertSame('lunas', Payment::first()->status);
    }

    // ---- Security dasar
    public function test_new_post_routes_require_csrf_token_protection_and_login(): void
    {
        $this->post('/farmasi/resep/1/serahkan')->assertRedirect('/login');
        $this->patch('/admin/jadwal/1/status', ['status' => 'aktif'])->assertRedirect('/login');
        $this->post('/admin/laporan/bpjs-ulang')->assertRedirect('/login');
    }

    public function test_security_headers_present_on_new_pages(): void
    {
        $this->as('admin')->get('/laporan')->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
