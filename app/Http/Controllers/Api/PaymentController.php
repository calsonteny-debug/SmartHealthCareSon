<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\{Payment, Registration};
use App\Services\BpjsService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        return PaymentResource::collection(
            $this->visibleTo($request)->with('registration')->latest()->paginate(20)
        );
    }

    public function show(Request $request, Payment $payment)
    {
        $payment = $this->visibleTo($request)->whereKey($payment->id)->firstOrFail();

        return new PaymentResource($payment);
    }

    public function store(
        StorePaymentRequest $request,
        Registration $registration,
        BpjsService $bpjs
    ) {
        $this->authorizeBranch($request, $registration);
        $data = $request->validated();

        if ($data['metode_bayar'] === 'bpjs') {
            $payment = $bpjs->claim($registration, $data['jumlah']);
            $status = $payment->status === 'lunas' ? 201 : 202;
        } else {
            $payment = $registration->payment()->updateOrCreate([], $data + [
                'status' => 'lunas',
                'tanggal_bayar' => now(),
            ]);
            $status = 201;
        }

        return (new PaymentResource($payment))->response()->setStatusCode($status);
    }

    private function visibleTo(Request $request)
    {
        $user = $request->user();

        return Payment::query()->when(
            $user->hasRole('administrasi'),
            fn ($q) => $q->whereHas('registration', fn ($registration) => $registration->where('branch_id', $user->branch_id))
        );
    }

    private function authorizeBranch(Request $request, Registration $registration): void
    {
        $user = $request->user();
        abort_unless(
            $user->hasRole('admin') || ($user->hasRole('administrasi') && (int) $registration->branch_id === (int) $user->branch_id),
            403
        );
    }
}
