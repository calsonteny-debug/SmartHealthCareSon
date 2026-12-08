<?php
namespace App\Services;

use App\Models\Payment;
use App\Models\Registration;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BpjsService
{
    /**
     * Simulasi klaim BPJS ke API eksternal.
     * Jika API tidak merespons (timeout / 5xx), pelayanan tetap berjalan:
     * pembayaran dicatat sementara dengan status "pending_bpjs".
     */
    public function claim(Registration $reg, int $jumlah): Payment
    {
        try {
            $res = Http::timeout(config('bpjs.timeout'))
                ->retry(config('bpjs.retries'), 200, throw: false)
                ->acceptJson()
                ->post(rtrim(config('bpjs.url'), '/').'/posts', [
                    'title' => 'klaim-'.$reg->id,
                    'body' => 'pasien '.$reg->patient_id,
                    'userId' => $reg->patient_id,
                ])->throw();

            return $this->save($reg, $jumlah, 'lunas', 'BPJS-'.str_pad((string) $res->json('id'), 6, '0', STR_PAD_LEFT));
        } catch (ConnectionException|RequestException $e) {
            Log::warning('API BPJS gagal, pencatatan sementara dipakai', ['registration' => $reg->id, 'error' => $e->getMessage()]);
            return $this->save($reg, $jumlah, 'pending_bpjs', null);
        }
    }

    /** Klaim ulang semua pembayaran yang tertunda karena API BPJS sempat gagal. */
    public function retryPending(): array
    {
        $processed = 0;
        $success = 0;
        foreach (Payment::with('registration')->where('status', 'pending_bpjs')->get() as $payment) {
            if (! $payment->registration) {
                continue;
            }
            $processed++;
            if ($this->claim($payment->registration, (int) $payment->jumlah)->status === 'lunas') {
                $success++;
            }
        }

        return ['processed' => $processed, 'success' => $success, 'still_pending' => $processed - $success];
    }

    private function save(Registration $reg, int $jumlah, string $status, ?string $ref): Payment
    {
        return Payment::updateOrCreate(
            ['registration_id' => $reg->id],
            ['metode_bayar' => 'bpjs', 'jumlah' => $jumlah, 'status' => $status, 'bpjs_reference' => $ref, 'tanggal_bayar' => now()]
        );
    }
}
