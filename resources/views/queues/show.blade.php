@extends('layouts.app')
@section('title', 'Detail Antrean')
@section('subtitle', 'Riwayat perubahan status')
@section('content')
<h2 class="page-h">Detail Antrean {{ $queue->nomor_antrean }}</h2>
<section class="card">
  <dl class="queue-detail">
    <dt>Pasien</dt><dd>{{ $queue->registration->patient->nama }}</dd>
    <dt>Dokter</dt><dd>{{ $queue->registration->schedule->doctor->nama_dokter }}</dd>
    <dt>Cabang</dt><dd>{{ $queue->registration->branch->nama_branch }}</dd>
    <dt>Jadwal</dt><dd>{{ $queue->registration->schedule->tanggal->translatedFormat('l, d M Y') }} · {{ substr($queue->registration->schedule->jam_mulai, 0, 5) }}</dd>
    <dt>Status</dt><dd><span class="badge" data-state="{{ $queue->effectiveStatus() }}">{{ $queue->statusLabel() }}</span></dd>
  </dl>
</section>
<section class="card">
  <h3>Riwayat perubahan status</h3>
  <div class="table-wrap"><table>
    <thead><tr><th>Waktu</th><th>Status lama</th><th>Status baru</th><th>Diubah oleh</th></tr></thead>
    <tbody>
      @forelse($queue->statusLogs as $log)
        <tr>
          <td>{{ $log->created_at->translatedFormat('d M Y H:i:s') }}</td>
          <td>{{ \App\Enums\QueueStatus::tryFrom($log->status_lama)?->label() ?? $log->status_lama }}</td>
          <td>{{ \App\Enums\QueueStatus::tryFrom($log->status_baru)?->label() ?? $log->status_baru }}</td>
          <td>{{ $log->changedBy?->nama_lengkap ?? 'Akun dihapus' }}</td>
        </tr>
      @empty
        <tr><td colspan="4">Belum ada perubahan status.</td></tr>
      @endforelse
    </tbody>
  </table></div>
</section>
<a class="btn ghost" href="{{ route('queues.admin') }}">Kembali ke Manajemen Antrean</a>
@endsection
