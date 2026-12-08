<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Services\RegistrationService;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function updateStatus(Request $request, Schedule $schedule, RegistrationService $svc)
    {
        $d = $request->validate(['status' => 'required|in:aktif,berubah,dibatalkan']);
        $terdampak = $svc->updateScheduleStatus($schedule, $d['status'], $request->user());
        return ['schedule' => $schedule->fresh(), 'pendaftaran_terdampak' => $terdampak];
    }
}
