<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMedicineRequest;
use App\Http\Requests\UpdateMedicineRequest;
use App\Http\Resources\MedicineResource;
use App\Models\Medicine;
use Illuminate\Http\Request;

class MedicineController extends Controller
{
    public function index(Request $request)
    {
        return MedicineResource::collection(
            Medicine::when($request->user()->hasRole('farmasi'), fn ($q) => $q->where('branch_id', $request->user()->branch_id))
                ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->branch_id))
                ->orderBy('nama_obat')->paginate(20)
        );
    }

    public function store(StoreMedicineRequest $request)
    {
        return (new MedicineResource(Medicine::create($request->validated())))
            ->response()->setStatusCode(201);
    }

    public function show(Request $request, Medicine $medicine)
    {
        $this->authorizeBranch($request, $medicine);

        return new MedicineResource($medicine);
    }

    public function update(UpdateMedicineRequest $request, Medicine $medicine)
    {
        $medicine->update($request->validated());
        return new MedicineResource($medicine->refresh());
    }

    public function destroy(Request $request, Medicine $medicine)
    {
        $this->authorizeBranch($request, $medicine);

        if ($medicine->exists && \App\Models\PrescriptionDetail::where('medicine_id', $medicine->id)->exists()) {
            return response()->json(['message' => 'Obat sudah dipakai di resep, tidak dapat dihapus.'], 409);
        }
        $medicine->delete();
        return response()->noContent();
    }

    private function authorizeBranch(Request $request, Medicine $medicine): void
    {
        $user = $request->user();
        abort_unless(
            $user->hasRole('admin') || ($user->hasRole('farmasi') && (int) $medicine->branch_id === (int) $user->branch_id),
            403
        );
    }
}
