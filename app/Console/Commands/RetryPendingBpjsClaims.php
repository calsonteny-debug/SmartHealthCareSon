<?php
namespace App\Console\Commands;

use App\Services\BpjsService;
use Illuminate\Console\Command;

class RetryPendingBpjsClaims extends Command
{
    protected $signature = 'bpjs:retry';
    protected $description = 'Klaim ulang pembayaran berstatus pending_bpjs ke API BPJS';

    public function handle(BpjsService $bpjs): int
    {
        $r = $bpjs->retryPending();
        $this->info("Diproses {$r['processed']}, berhasil {$r['success']}, masih tertunda {$r['still_pending']}.");

        return self::SUCCESS;
    }
}
