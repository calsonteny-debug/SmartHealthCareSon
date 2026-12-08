<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateQueueRequest;
use App\Http\Requests\UpdateQueueStatusRequest;
use App\Http\Resources\QueueResource;
use App\Models\{Patient, Queue, User};
use App\Services\{QueueStatusService, RegistrationService};
use Illuminate\Http\Request;

class QueueController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Queue::with([
            'registration.patient',
            'registration.schedule.doctor.specialty',
            'registration.branch',
            'registration.payment',
        ])->latest('queues.created_at');

        if ($user->hasRole('pasien')) {
            $patient = $user->patient()->firstOrFail();
            $query->whereHas('registration', fn ($q) => $q->where('patient_id', $patient->id));
        } elseif ($user->hasRole('dokter')) {
            $query->untukDokter($user->doctor()->firstOrFail());
        } elseif ($request->filled('branch_id')) {
            $query->whereHas('registration', fn ($q) => $q->where('branch_id', $request->integer('branch_id')));
        }

        return QueueResource::collection($query->paginate(20));
    }

    public function show(Request $request, Queue $queue)
    {
        $this->authorizeView($request->user(), $queue);

        $relations = [
            'registration.patient',
            'registration.schedule.doctor.specialty',
            'registration.branch',
            'registration.payment',
        ];
        if ($request->user()->hasRole('admin')) {
            $relations[] = 'statusLogs.changedBy';
        }

        return new QueueResource($queue->load($relations));
    }

    public function store(CreateQueueRequest $request, RegistrationService $registrations)
    {
        $patient = Patient::where('user_id', $request->user()->id)->firstOrFail();
        $registration = $registrations->register($patient, $request->integer('schedule_id'));

        return (new QueueResource($registration->queue->load([
            'registration.patient',
            'registration.schedule.doctor.specialty',
            'registration.branch',
            'registration.payment',
        ])))->response()->setStatusCode(201);
    }

    public function updateStatus(UpdateQueueStatusRequest $request, Queue $queue, QueueStatusService $statuses)
    {
        return new QueueResource($statuses->update($queue, $request->user(), $request->validated('status')));
    }

    private function authorizeView(User $user, Queue $queue): void
    {
        if ($user->hasRole('admin')) {
            return;
        }

        if ($user->hasRole('pasien')) {
            abort_unless($queue->registration()->whereHas('patient', fn ($q) => $q->where('user_id', $user->id))->exists(), 403);
            return;
        }

        if ($user->hasRole('dokter')) {
            abort_unless($queue->registration()->whereHas('schedule.doctor', fn ($q) => $q->where('user_id', $user->id))->exists(), 403);
            return;
        }

        abort(403);
    }
}
