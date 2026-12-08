<?php

namespace Tests\Feature;

use App\Models\{Doctor, Medicine, Patient, Queue, Registration, Schedule, User};
use App\Services\{BpjsService, RegistrationService};
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SmartHealthcareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function as(string $username): static { return $this->actingAs(User::where('username', $username)->firstOrFail()); }

    private function token(string $username, string $password = 'password'): string
    {
        return $this->postJson('/api/login', ['username' => $username, 'password' => $password])->assertOk()->json('token');
    }

    public function test_api_login_returns_a_bearer_token(): void
    {
        $this->postJson('/api/login', ['username' => 'admin', 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'role'])
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('role', 'admin');
    }

    private function newPatient(string $nik): Patient
    {
        return Patient::create(['no_rm' => Patient::nextRm(), 'nama' => 'X '.$nik, 'nik' => $nik, 'tgl_lahir' => '1990-01-01',
            'jenis_kelamin' => 'P', 'alamat' => 'Sby', 'no_hp' => '081111111111']);
    }

    private function emptySchedule(?int $doctorId = null): Schedule
    {
        return Schedule::query()
            ->when($doctorId, fn ($query) => $query->where('doctor_id', $doctorId))
            ->whereDoesntHave('registrations')
            ->orderBy('tanggal')
            ->firstOrFail();
    }

    // ---- Authentication & authorization
    public function test_guest_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_login_success_and_failure(): void
    {
        $this->post('/login', ['username' => 'admin', 'password' => 'salah'])->assertSessionHasErrors('username');
        $this->post('/login', ['username' => 'admin', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_role_based_access(): void
    {
        $this->as('pasien')->get('/patients')->assertForbidden();
        $this->as('farmasi')->get('/payments')->assertForbidden();
        $this->as('petugas')->get('/patients')->assertOk();
    }

    public function test_administration_staff_cannot_register_patients_to_another_branch(): void
    {
        $schedule = Schedule::whereHas('branch', fn ($q) => $q->where('kota', 'Sidoarjo'))->firstOrFail();
        $patient = $this->newPatient('3578010101900091');

        $this->as('petugas')->post('/registrations', [
            'patient_id' => $patient->id,
            'schedule_id' => $schedule->id,
        ])->assertForbidden();

        $this->assertDatabaseMissing('registrations', [
            'patient_id' => $patient->id,
            'schedule_id' => $schedule->id,
        ]);
    }

    public function test_administration_staff_cannot_view_or_process_payments_from_another_branch(): void
    {
        $schedule = Schedule::whereHas('branch', fn ($q) => $q->where('kota', 'Sidoarjo'))->firstOrFail();
        $registration = app(RegistrationService::class)->register($this->newPatient('3578010101900092'), $schedule->id);

        $this->as('petugas')->get('/payments')->assertOk()->assertDontSee($registration->queue->nomor_antrean);
        $this->as('petugas')->post(route('payments.store', $registration), [
            'metode_bayar' => 'tunai',
            'jumlah' => 50000,
        ])->assertForbidden();

        $this->assertDatabaseMissing('payments', ['registration_id' => $registration->id]);
    }

    public function test_administration_api_cannot_submit_bpjs_claim_for_another_branch(): void
    {
        $schedule = Schedule::whereHas('branch', fn ($q) => $q->where('kota', 'Sidoarjo'))->firstOrFail();
        $registration = app(RegistrationService::class)->register($this->newPatient('3578010101900093'), $schedule->id);
        $token = $this->token('petugas');

        $this->withToken($token)->postJson("/api/registrations/{$registration->id}/bpjs-claim", [
            'jumlah' => 50000,
        ])->assertForbidden();

        $this->assertDatabaseMissing('payments', ['registration_id' => $registration->id]);
    }

    public function test_administration_api_lookup_is_limited_to_its_branch(): void
    {
        $token = $this->token('petugas');
        $otherDoctor = User::where('username', 'dokter2')->firstOrFail()->doctor;

        $this->withToken($token)->getJson('/api/branches')
            ->assertOk()->assertJsonCount(1);
        $this->withToken($token)->getJson('/api/doctors?branch_id='.$otherDoctor->branch_id)
            ->assertForbidden();
        $this->withToken($token)->getJson('/api/schedules?doctor_id='.$otherDoctor->id)
            ->assertForbidden();
    }

    public function test_doctor_queue_page_shows_only_the_doctors_queue(): void
    {
        $doctor1 = User::where('username', 'dokter1')->firstOrFail()->doctor;
        $doctor2 = User::where('username', 'dokter2')->firstOrFail()->doctor;
        $schedule = Schedule::where('doctor_id', $doctor1->id)->whereDate('tanggal', today())->firstOrFail();
        $patient = $this->newPatient('3578010101900007');
        $queue = app(RegistrationService::class)->register($patient, $schedule->id)->queue;
        $otherSchedule = Schedule::where('doctor_id', $doctor2->id)->whereDate('tanggal', today())->firstOrFail();
        $otherQueue = app(RegistrationService::class)->register($this->newPatient('3578010101900008'), $otherSchedule->id)->queue;

        $this->as('dokter1')->get('/dokter/antrean')
            ->assertOk()
            ->assertSee($queue->nomor_antrean)
            ->assertSee('Panggil')
            ->assertDontSee($otherQueue->nomor_antrean);
        $this->as('dokter1')->get('/dashboard')
            ->assertOk()
            ->assertSee($queue->nomor_antrean)
            ->assertDontSee($otherQueue->nomor_antrean);
        $this->as('admin')->get('/admin/antrean')
            ->assertOk()
            ->assertSee($queue->nomor_antrean)
            ->assertSee($otherQueue->nomor_antrean);
    }

    public function test_doctor_upcoming_queues_are_grouped_by_date(): void
    {
        $doctorId = User::where('username', 'dokter1')->firstOrFail()->doctor->id;
        $futureSchedules = Schedule::where('doctor_id', $doctorId)
            ->whereDate('tanggal', '>', today())
            ->orderBy('tanggal')
            ->take(2)
            ->get();
        $this->assertCount(2, $futureSchedules);

        $futureQueues = [];
        foreach ($futureSchedules as $index => $schedule) {
            $count = $index === 0 ? 2 : 1;
            for ($item = 0; $item < $count; $item++) {
                $futureQueues[] = app(RegistrationService::class)->register(
                    $this->newPatient('35780101019001'.(count($futureQueues) + 10)),
                    $schedule->id
                )->queue;
            }
        }

        $outsideSchedule = Schedule::create([
            'doctor_id' => $doctorId,
            'branch_id' => User::where('username', 'dokter1')->firstOrFail()->doctor->branch_id,
            'tanggal' => today()->addDays(15)->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '12:00',
            'kuota' => 20,
        ]);
        app(RegistrationService::class)->register($this->newPatient('3578010101900199'), $outsideSchedule->id);

        $response = $this->as('dokter1')->get('/dokter/antrean')
            ->assertOk()
            ->assertSee('Antrean mendatang')
            ->assertSee($futureSchedules[0]->tanggal->translatedFormat('l, d M Y'))
            ->assertSee($futureSchedules[1]->tanggal->translatedFormat('l, d M Y'))
            ->assertSee('2 antrean')
            ->assertSee('1 antrean');
        $response->assertDontSee('X 3578010101900199');
        $response->assertDontSee(route('queues.update', $futureQueues[0]));
    }

    public function test_admin_can_filter_queue_history(): void
    {
        $queue = Queue::with('registration.schedule')->where('status_detail', 'menunggu')->firstOrFail();
        $schedule = $queue->registration->schedule;

        $this->as('admin')->get(route('queues.admin'), [
            'from' => today()->toDateString(),
            'to' => today()->toDateString(),
            'branch_id' => $schedule->branch_id,
            'doctor_id' => $schedule->doctor_id,
            'status' => 'menunggu',
            'q' => $queue->nomor_antrean,
        ])->assertOk()->assertSee($queue->nomor_antrean);
    }

    public function test_admin_can_change_queue_status_and_status_change_is_logged(): void
    {
        $queue = Queue::where('status_detail', 'menunggu')->firstOrFail();
        $admin = User::where('username', 'admin')->firstOrFail();

        $this->as('admin')->patch(route('queues.admin.update', $queue), ['status' => 'dipanggil'])
            ->assertRedirect()
            ->assertSessionHas('ok');

        $this->assertSame('dipanggil', $queue->fresh()->effectiveStatus());
        $this->assertDatabaseHas('queue_status_logs', [
            'queue_id' => $queue->id,
            'changed_by' => $admin->id,
            'status_lama' => 'menunggu',
            'status_baru' => 'dipanggil',
        ]);

        $this->get(route('queues.show', $queue))
            ->assertOk()
            ->assertSee('Menunggu')
            ->assertSee('Dipanggil')
            ->assertSee('Administrator');

        $this->withToken($this->token('admin'))
            ->patchJson("/api/queues/{$queue->id}/status", ['status' => 'sedang_diperiksa'])
            ->assertOk()
            ->assertJsonPath('data.status', 'sedang_diperiksa')
            ->assertJsonCount(2, 'data.status_logs');
    }

    // ---- Validasi & anti-duplikasi
    public function test_duplicate_nik_rejected(): void
    {
        $payload = ['nama' => 'Budi', 'nik' => '3578010101900001', 'tgl_lahir' => '1990-01-01', 'jenis_kelamin' => 'L', 'alamat' => 'x', 'no_hp' => '081234567890'];
        $this->as('petugas')->post('/patients', $payload)->assertSessionHasErrors('nik');
        $this->as('petugas')->post('/patients', ['nik' => '12'] + $payload)->assertSessionHasErrors('nik');
    }

    // ---- Business logic: antrean
    public function test_queue_numbers_are_sequential_and_duplicates_blocked(): void
    {
        $svc = app(RegistrationService::class);
        $s = $this->emptySchedule();
        $a = $this->newPatient('3578010101900010');
        $b = $this->newPatient('3578010101900011');

        $this->assertSame("B{$s->branch_id}-001", $svc->register($a, $s->id)->queue->nomor_antrean);
        $this->assertSame("B{$s->branch_id}-002", $svc->register($b, $s->id)->queue->nomor_antrean);

        $this->expectException(ValidationException::class);
        $svc->register($a, $s->id);
    }

    public function test_quota_full_is_rejected(): void
    {
        $s = $this->emptySchedule();
        $s->update(['kuota' => 1]);
        app(RegistrationService::class)->register($this->newPatient('3578010101900020'), $s->id);
        $this->expectException(ValidationException::class);
        app(RegistrationService::class)->register($this->newPatient('3578010101900021'), $s->id);
    }

    public function test_schedule_cancel_flags_registrations(): void
    {
        $s = $this->emptySchedule();
        $reg = app(RegistrationService::class)->register($this->newPatient('3578010101900030'), $s->id);
        $this->as('admin');
        $token = $this->token('admin');
        $this->withToken($token)->patchJson("/api/schedules/{$s->id}/status", ['status' => 'dibatalkan'])
            ->assertOk()->assertJsonPath('pendaftaran_terdampak', 1);
        $this->assertSame('perlu_jadwal_ulang', $reg->fresh()->status);
        $this->assertSame('batal', $reg->queue->fresh()->status);
    }

    // ---- Integrasi API eksternal (BPJS) + error handling
    public function test_bpjs_success(): void
    {
        Http::fake(['*/posts' => Http::response(['id' => 101], 201)]);
        $reg = app(RegistrationService::class)->register($this->newPatient('3578010101900040'), Schedule::first()->id);
        $p = app(BpjsService::class)->claim($reg, 50000);
        $this->assertSame('lunas', $p->status);
        $this->assertSame('BPJS-000101', $p->bpjs_reference);
    }

    public function test_bpjs_down_falls_back_to_pending(): void
    {
        $reg = app(RegistrationService::class)->register($this->newPatient('3578010101900041'), Schedule::first()->id);

        Http::fake(['*/posts' => Http::response([], 503)]);
        $this->assertSame('pending_bpjs', app(BpjsService::class)->claim($reg, 1000)->status);

        Http::fake(fn () => throw new ConnectionException('timeout'));
        $p = app(BpjsService::class)->claim($reg, 1000);
        $this->assertSame('pending_bpjs', $p->status);
        $this->assertDatabaseCount('payments', 1); // updateOrCreate: tidak dobel
    }

    // ---- REST API
    public function test_api_requires_token(): void
    {
        $this->getJson('/api/branches')->assertUnauthorized();
        $this->withToken('palsu')->getJson('/api/branches')->assertUnauthorized();
    }

    public function test_patient_creates_queue_and_its_doctor_advances_status(): void
    {
        $patientToken = $this->token('calson', '12345678');
        $schedule = Schedule::first();
        $created = $this->withToken($patientToken)->postJson('/api/queues', ['schedule_id' => $schedule->id])
            ->assertCreated()->assertJsonPath('data.status', 'menunggu');
        $queueId = $created->json('data.id');
        $doctorToken = $this->token('dokter1');

        $this->withToken($doctorToken)->patchJson("/api/queues/{$queueId}/status", ['status' => 'dipanggil'])
            ->assertOk()->assertJsonPath('data.status', 'dipanggil');
        $this->withToken($doctorToken)->patchJson("/api/queues/{$queueId}/status", ['status' => 'sedang_diperiksa'])
            ->assertOk()->assertJsonPath('data.status', 'sedang_diperiksa');
        $this->withToken($doctorToken)->patchJson("/api/queues/{$queueId}/status", ['status' => 'selesai'])
            ->assertOk()->assertJsonPath('data.status', 'selesai');

        $this->withToken($patientToken)->getJson("/api/queues/{$queueId}")
            ->assertOk()->assertJsonPath('data.status', 'selesai');
        $this->assertDatabaseHas('registrations', ['id' => $created->json('data.registration.id'), 'status' => 'selesai']);

        $this->actingAs(User::where('username', 'calson')->firstOrFail())->get('/antrean')
            ->assertOk()->assertSee('Selesai');
        $this->actingAs(User::where('username', 'admin')->firstOrFail())->get('/admin/antrean')
            ->assertOk()->assertSee('Selesai');
    }

    public function test_other_doctor_cannot_update_queue_status(): void
    {
        $created = $this->withToken($this->token('calson', '12345678'))->postJson('/api/queues', ['schedule_id' => Schedule::first()->id])
            ->assertCreated();

        $this->withToken($this->token('dokter2'))
            ->patchJson('/api/queues/'.$created->json('data.id').'/status', ['status' => 'dipanggil'])
            ->assertForbidden();
    }

    public function test_queue_status_transition_is_validated(): void
    {
        $created = $this->withToken($this->token('calson', '12345678'))->postJson('/api/queues', ['schedule_id' => Schedule::first()->id])
            ->assertCreated();

        $this->withToken($this->token('dokter1'))
            ->patchJson('/api/queues/'.$created->json('data.id').'/status', ['status' => 'selesai'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_doctor_can_mark_queue_not_served_or_cancelled(): void
    {
        $doctorToken = $this->token('dokter1');
        foreach (['belum_dilayani', 'dibatalkan'] as $status) {
            $registration = app(RegistrationService::class)->register(
                $this->newPatient('357801010190008'.($status === 'belum_dilayani' ? '1' : '2')),
                Schedule::first()->id
            );
            $queue = $registration->queue;

            $this->withToken($doctorToken)->patchJson("/api/queues/{$queue->id}/status", ['status' => $status])
                ->assertOk()->assertJsonPath('data.status', $status);
            $this->assertSame('batal', $queue->fresh()->status);
            $this->assertSame($status, $queue->fresh()->status_detail);
        }
    }

    public function test_api_medicine_and_payment_resources_work_for_authorized_roles(): void
    {
        $pharmacyToken = $this->token('farmasi');
        $branchId = User::where('username', 'farmasi')->value('branch_id');
        $this->withToken($pharmacyToken)->getJson('/api/medicines')
            ->assertOk()->assertJsonPath('data.0.branch_id', $branchId);
        $medicine = $this->withToken($pharmacyToken)->postJson('/api/medicines', [
            'branch_id' => $branchId, 'nama_obat' => 'Obat Uji', 'stok' => 12, 'satuan' => 'tablet',
        ])->assertCreated()->assertJsonPath('data.stok', 12);
        $this->withToken($pharmacyToken)->getJson('/api/medicines/'.$medicine->json('data.id'))
            ->assertOk()->assertJsonPath('data.nama_obat', 'Obat Uji');
        $otherBranchMedicine = Medicine::create([
            'branch_id' => $branchId + 1, 'nama_obat' => 'Obat Cabang Lain', 'stok' => 5, 'satuan' => 'tablet',
        ]);
        $this->withToken($pharmacyToken)->getJson("/api/medicines/{$otherBranchMedicine->id}")->assertForbidden();
        $this->withToken($pharmacyToken)->deleteJson("/api/medicines/{$otherBranchMedicine->id}")->assertForbidden();

        $patient = $this->newPatient('3578010101900083');
        $registration = app(RegistrationService::class)->register($patient, Schedule::first()->id);
        $doctorToken = $this->token('dokter1');
        $record = $this->withToken($doctorToken)->postJson(
            "/api/registrations/{$registration->id}/medical-records",
            ['diagnosis' => 'Flu', 'items' => [[
                'medicine_id' => $medicine->json('data.id'), 'jumlah' => 2, 'dosis' => '2x1',
            ]]]
        )->assertCreated()->assertJsonPath('data.prescription.details.0.medicine.nama_obat', 'Obat Uji');

        $this->withToken($pharmacyToken)->getJson('/api/prescriptions')
            ->assertOk()->assertJsonFragment(['nama_obat' => 'Obat Uji']);

        $this->withToken($this->token('admin'))->postJson("/api/registrations/{$registration->id}/payments", [
            'metode_bayar' => 'tunai', 'jumlah' => 25000,
        ])->assertCreated()->assertJsonPath('data.status', 'lunas');
        $this->withToken($this->token('admin'))->getJson('/api/payments')
            ->assertOk()->assertJsonFragment(['registration_id' => $registration->id]);
    }

    public function test_api_flow_for_patient(): void
    {
        $t = $this->token('pasien');
        $this->withToken($t)->getJson('/api/branches')->assertOk()->assertJsonCount(3);
        $this->withToken($t)->getJson('/api/patients')->assertForbidden();

        $s = $this->emptySchedule();
        $res = $this->withToken($t)->postJson('/api/registrations', ['schedule_id' => $s->id])->assertCreated();
        $id = $res->json('id');
        $this->withToken($t)->getJson("/api/registrations/$id/queue")->assertOk()->assertJsonPath('status_antrean', 'menunggu');
        $this->withToken($t)->postJson('/api/registrations', ['schedule_id' => $s->id])->assertStatus(422);
        $this->withToken($t)->postJson('/api/registrations', [])->assertStatus(422)->assertJsonValidationErrors('schedule_id');
    }

    public function test_patient_cannot_read_other_patients_queue(): void
    {
        $reg = app(RegistrationService::class)->register($this->newPatient('3578010101900050'), Schedule::first()->id);
        $this->withToken($this->token('pasien'))->getJson("/api/registrations/{$reg->id}/queue")->assertForbidden();
    }

    public function test_api_not_found_is_json(): void
    {
        $this->withToken($this->token('petugas'))->getJson('/api/patients/9999')->assertNotFound()->assertJsonStructure(['message']);
    }

    // ---- Rekam medis & stok obat
    public function test_medical_record_reduces_stock_and_only_own_patients(): void
    {
        $doctor = User::where('username', 'dokter1')->first()->doctor;
        $schedule = Schedule::where('doctor_id', $doctor->id)->first();
        $reg = app(RegistrationService::class)->register($this->newPatient('3578010101900060'), $schedule->id);
        $obat = Medicine::where('branch_id', $doctor->branch_id)->where('nama_obat', 'Paracetamol 500mg')->first();

        $body = ['diagnosis' => 'Flu', 'items' => [['medicine_id' => $obat->id, 'jumlah' => 10, 'dosis' => '3x1']]];

        // dokter cabang lain ditolak
        $this->withToken($this->token('dokter2'))->postJson("/api/registrations/{$reg->id}/medical-records", $body)->assertForbidden();

        $this->withToken($this->token('dokter1'))->postJson("/api/registrations/{$reg->id}/medical-records", $body)->assertCreated();
        $this->assertSame(190, $obat->fresh()->stok);
        $this->assertSame('selesai', $reg->fresh()->status);

        // stok tidak cukup
        $reg2 = app(RegistrationService::class)->register($this->newPatient('3578010101900061'), $schedule->id);
        $body['items'][0]['jumlah'] = 99999;
        $this->withToken($this->token('dokter1'))->postJson("/api/registrations/{$reg2->id}/medical-records", $body)->assertStatus(422);
    }
}
