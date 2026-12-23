{{-- Daftar bukti dokumen. Parameter: $dokumen (koleksi PsnDokumen), $bolehUbah, $tampilTautan (tampilkan tautan isu/kunjungan). --}}
@php($tampilTautan = $tampilTautan ?? true)
<ul class="divide-y divide-slate-100">
    @forelse ($dokumen as $d)
        <li class="flex items-start gap-3 py-2">
            <div class="min-w-0 flex-1">
                @if ($d->urlBuka())
                    <a href="{{ $d->urlBuka() }}" target="_blank" rel="noopener" class="font-medium text-aksen-700 hover:underline">{{ $d->judul }}</a>
                @else
                    <span class="font-medium">{{ $d->judul }}</span>
                @endif
                <p class="label">
                    {{ $d->labelJenis() }}
                    @if ($d->tanggal_dokumen) · {{ $d->tanggal_dokumen->translatedFormat('j M Y') }}@endif
                    @if ($d->ukuran) · {{ $d->ukuran >= 1048576 ? number_format($d->ukuran / 1048576, 1, ',', '.').' MB' : max(1, round($d->ukuran / 1024)).' KB' }} @elseif ($d->adalahTautan()) · tautan @endif
                    @if ($tampilTautan && $d->isu_id) · <a href="{{ route('isu.show', $d->isu_id) }}" class="text-aksen-700 hover:underline">bukti isu #{{ $d->isu_id }}</a>@endif
                    @if ($d->isu_tindak_lanjut_id && $d->relationLoaded('tindakLanjut') && $d->tindakLanjut) · aksi: {{ \Illuminate\Support\Str::limit($d->tindakLanjut->uraian, 60) }}@endif
                    @if ($tampilTautan && $d->kunjungan_lapangan_id) · <a href="{{ route('lapangan.show', $d->kunjungan_lapangan_id) }}" class="text-aksen-700 hover:underline">kunjungan lapangan</a>@endif
                </p>
                @if ($d->deskripsi)<p class="text-label text-slate-600">{{ \Illuminate\Support\Str::limit($d->deskripsi, 160) }}</p>@endif
            </div>
            @if ($bolehUbah)
                <form method="POST" action="{{ route('proyek.dokumen.destroy', [$d->psn_id, $d->id]) }}" x-data @submit="confirm('Hapus dokumen {{ addslashes($d->judul) }}?') || $event.preventDefault()">
                    @csrf @method('DELETE')<button class="tombol-garis py-1 text-label">Hapus</button>
                </form>
            @endif
        </li>
    @empty
        <li class="py-2 text-slate-500">Belum ada dokumen.</li>
    @endforelse
</ul>
