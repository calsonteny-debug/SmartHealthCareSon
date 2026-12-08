<?php

namespace Tests\Feature;

use App\Models\{Registration, Schedule, User};
use App\Services\RegistrationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function calson(): User
    {
        return User::where('username', 'calson')->firstOrFail();
    }

    private function emptySchedule(): Schedule
    {
        return Schedule::whereDoesntHave('registrations')->orderBy('tanggal')->firstOrFail();
    }

    public function test_calson_can_login_with_demo_password(): void
    {
        $this->post('/login', ['username' => 'calson', 'password' => '12345678'])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->assertSame(16, strlen($this->calson()->patient->nik));
    }

    public function test_patient_portal_pages_render(): void
    {
        $this->actingAs($this->calson());
        foreach (['/dashboard', '/registrations/create', '/jadwal', '/antrean'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/jadwal')->assertSee('Jadwal Dokter');
    }

    public function test_pages_are_restricted_by_role(): void
    {
        $this->actingAs(User::where('username', 'farmasi')->firstOrFail())->get('/jadwal')->assertForbidden();
        $this->actingAs(User::where('username', 'petugas')->firstOrFail())->get('/antrean')->assertForbidden();
    }

    public function test_register_from_schedule_page_shows_success_page_and_queue(): void
    {
        $s = Schedule::first();
        $this->actingAs($this->calson())->post('/registrations', ['schedule_id' => $s->id])
            ->assertRedirect(route('registrations.show', Registration::where('patient_id', $this->calson()->patient->id)
                ->where('schedule_id', $s->id)->firstOrFail()));

        $reg = Registration::where('patient_id', $this->calson()->patient->id)->where('schedule_id', $s->id)->firstOrFail();
        $nomor = $reg->queue->nomor_antrean;
        $this->get(route('registrations.show', $reg))->assertOk()->assertSee($nomor);
        $this->get('/antrean')->assertOk()->assertSee($nomor);
    }

    public function test_patient_cannot_see_other_patients_registration(): void
    {
        $other = User::where('username', 'pasien')->firstOrFail()->patient;
        $reg = app(RegistrationService::class)->register($other, $this->emptySchedule()->id);

        $this->actingAs($this->calson())->get(route('registrations.show', $reg))->assertForbidden();
        $this->get('/antrean')->assertOk()->assertDontSee($reg->queue->nomor_antrean);
    }
}
