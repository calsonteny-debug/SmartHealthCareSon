<?php
namespace App\Http\Controllers;

use App\Enums\QueueStatus;
use App\Http\Requests\AdminQueueFilterRequest;
use App\Http\Requests\UpdateQueueStatusRequest;
use App\Models\{Branch, Doctor, Queue, Registration};
use App\Services\QueueStatusService;
use Illuminate\Http\Request;

class QueueController extends Controller
{
    /** Antrean & Status milik pasien yang login (tidak bisa melihat pasien lain). */
    public function index(Request $request)
    {
        $patient = $request->user()->patient()->firstOrFail();

        $registrations = Registration::with(['queue', 'schedule.doctor.specialty', 'branch', 'payment'])
            ->where('patient_id', $patient->id)->latest()->paginate(6);

        $registrations->getCollection()->transform(function (Registration $r) {
            $inSchedule = fn ($q) => $q->where('schedule_id', $r->schedule_id);
            $r->setAttribute('sedang_dipanggil', Queue::where('status', QueueStatus::Dipanggil->legacyValue())
                ->whereHas('registration', $inSchedule)->orderByDesc('updated_at')->value('nomor_antrean'));
            $r->setAttribute('di_depan', $r->queue?->status === QueueStatus::Menunggu->legacyValue()
                ? Queue::where('status', QueueStatus::Menunggu->legacyValue())->where('id', '<', $r->queue->id)->whereHas('registration', $inSchedule)->count()
                : null);
            return $r;
        });

        return view('queues.index', compact('registrations'));
    }

    public function doctor(Request $request)
    {
        $doctor = $request->user()->doctor()->firstOrFail();
        $relations = [
            'registration.patient',
            'registration.schedule.doctor.specialty',
            'registration.branch',
        ];
        $todayQueues = Queue::with($relations)
            ->untukDokter($doctor)
            ->hariIni()
            ->get()
            ->sortBy(fn (Queue $queue) => $queue->registration->schedule->jam_mulai.'|'.$queue->nomor_antrean)
            ->values();
        $upcomingQueues = Queue::with($relations)
            ->untukDokter($doctor)
            ->mendatang(self::UPCOMING_DAYS)
            ->get()
            ->sortBy(fn (Queue $queue) => $queue->registration->schedule->tanggal->toDateString().'|'.$queue->registration->schedule->jam_mulai.'|'.$queue->nomor_antrean)
            ->groupBy(fn (Queue $queue) => $queue->registration->schedule->tanggal->toDateString());
        $upcomingDays = self::UPCOMING_DAYS;

        return view('queues.doctor', compact('todayQueues', 'upcomingQueues', 'upcomingDays'));
    }

    private const UPCOMING_DAYS = 14;

    public function admin(AdminQueueFilterRequest $request)
    {
        $filters = $request->validated();
        $query = Queue::with([
            'registration.patient',
            'registration.schedule.doctor.specialty',
            'registration.branch',
        ]);

        $query->whereHas('registration.schedule', fn ($schedule) => $schedule
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('tanggal', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('tanggal', '<=', $to))
            ->when($filters['doctor_id'] ?? null, fn ($q, $doctorId) => $q->where('doctor_id', $doctorId)));

        $query->whereHas('registration', fn ($registration) => $registration
            ->when($filters['branch_id'] ?? null, fn ($q, $branchId) => $q->where('branch_id', $branchId)));

        if (! empty($filters['status'])) {
            $status = $filters['status'];
            $query->where(fn ($q) => $q->where('status_detail', $status)
                ->when($status === QueueStatus::Dibatalkan->value, fn ($q) => $q->orWhere('status_detail', QueueStatus::Dibatalkan->legacyValue())));
        }

        if (! empty($filters['q'])) {
            $search = $filters['q'];
            $query->where(fn ($q) => $q->where('nomor_antrean', 'like', "%{$search}%")
                ->orWhereHas('registration.patient', fn ($patient) => $patient->where('nama', 'like', "%{$search}%")));
        }

        $queues = $query->latest('queues.created_at')->paginate(20)->withQueryString();
        $branches = Branch::orderBy('nama_branch')->get(['id', 'nama_branch']);
        $doctors = Doctor::orderBy('nama_dokter')->get(['id', 'nama_dokter']);
        $statuses = QueueStatus::cases();

        return view('queues.admin', compact('queues', 'branches', 'doctors', 'statuses', 'filters'));
    }

    public function showAdmin(Queue $queue)
    {
        $queue->load([
            'registration.patient',
            'registration.schedule.doctor.specialty',
            'registration.branch',
            'statusLogs.changedBy',
        ]);

        return view('queues.show', compact('queue'));
    }

    public function updateStatus(
        UpdateQueueStatusRequest $request,
        Queue $queue,
        QueueStatusService $statuses
    ) {
        $updated = $statuses->update($queue, $request->user(), $request->validated('status'));

        return back()->with('ok', 'Status antrean diperbarui: '.$updated->statusLabel().'.');
    }
}
