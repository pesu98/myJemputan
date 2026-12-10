<!doctype html><html lang="ms"><head><meta charset="utf-8">
<style>
@page { margin: 40pt 36pt; }
body { font: 10pt "DejaVu Sans", sans-serif; color: #163f35; }
h1 { font-size: 21pt; margin-bottom: 4pt; } h2 { font-size: 13pt; margin-top: 17pt; }
table { width: 100%; border-collapse: collapse; } td, th { padding: 5pt; border-bottom: 1px solid #d5e1dc; text-align: left; }
th { color: white; background: #204b40; } small { color: #53685f; } tr { page-break-inside: avoid; }
</style></head><body>
<small>MAJLIS BANDARAYA ISKANDAR PUTERI</small><h1>Laporan kehadiran</h1>
<p>{{ config('invitation.title') }} · 15 Disember 2026<br>Dijana pada {{ now('Asia/Kuala_Lumpur')->format('d/m/Y H:i') }} MYT</p>
<p>Staf disahkan hadir: {{ $staff->where('status','approved')->count() }} · Tidak hadir: {{ $staff->where('status','declined')->count() }} · Daftar hadir di lokasi: {{ $staff->whereNotNull('checked_in_at')->count() }}</p>
<h2>Tetamu VIP</h2><table><thead><tr><th>Nama</th><th>RSVP</th></tr></thead><tbody>
@foreach($vips as $vip)<tr><td>{{ $vip->name }}</td><td>{{ match($vip->attendance) { 'yes' => 'Hadir', 'no' => 'Tidak Hadir', default => 'Belum menjawab' } }}</td></tr>@endforeach
</tbody></table>
<h2>Kakitangan</h2><table><thead><tr><th>No. pekerja</th><th>Nama / Jabatan</th><th>RSVP</th><th>Daftar hadir (MYT)</th></tr></thead><tbody>
@forelse($staff as $row)<tr><td>{{ $row->staff_no }}</td><td>{{ $row->name }}<br><small>{{ $row->department }}</small></td><td>{{ match($row->status) { 'approved' => 'Hadir', 'declined' => 'Tidak Hadir', 'rejected' => 'Ditolak', 'pending' => 'Menunggu keputusan', default => 'Belum disahkan' } }}</td><td>{{ $row->checked_in_at ? \Carbon\Carbon::parse($row->checked_in_at)->tz('Asia/Kuala_Lumpur')->format('d/m/Y H:i') : '—' }}</td></tr>
@empty<tr><td colspan="4">Belum ada respons kakitangan.</td></tr>@endforelse
</tbody></table></body></html>
