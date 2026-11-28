@use('App\Models\UsulanMonitoring')
@php
    $m = $usulan->monitoring;
    $cek = fn (bool $v) => $v
        ? '<span class="badge bg-green-50 text-green-800 ring-green-600/40"><span class="mr-1 inline-block h-1.5 w-1.5 rounded-full bg-green-600"></span>Ada</span>'
        : '<span class="badge bg-slate-100 text-slate-700 ring-slate-400/40"><span class="mr-1 inline-block h-1.5 w-1.5 rounded-full bg-slate-400"></span>Belum</span>';
    $persen = fn (?float $v) => $v === null ? '–' : number_format($v, 2, ',', '.').'%';
    // Teks bebas dengan tautan http(s) yang dapat diklik (aman: teks di-escape lebih dulu).
    $tautan = fn (?string $t) => $t === null ? '–' : nl2br(preg_replace('~(https?://[^\s<]+)~', '<a href="$1" target="_blank" rel="noopener noreferrer" class="break-all text-aksen-700 hover:underline">$1</a>', e($t)));
    $lk = config('psn_dashboard.lembar_monitoring.label_kelompok');
@endphp
<div class="grid grid-cols-12 gap-5">
    <section class="kartu col-span-12 xl:col-span-7" aria-labelledby="h-mon-umum">
        <h3 id="h-mon-umum" class="judul-panel">Informasi Umum (Lembar Monitoring)</h3>
        <p class="label mb-4 font-normal text-slate-500">Bagian {{ $lk[$m->kelompok] ?? $m->kelompok }} · nomor {{ $m->no_urut ?? '–' }} · diperbarui {{ $m->updated_at?->translatedFormat('j M Y H:i') }}</p>
        <dl class="grid gap-x-8 gap-y-4 md:grid-cols-2">
            @foreach ([
                ['Status usulan', $m->status_usulan],
                ['Klaster PKPN', $m->klaster_pkpn_teks],
                ['Lokasi (lembar)', $m->lokasi_teks],
                ['Nilai capex (Rp miliar, isian lembar)', $m->nilai_capex_teks],
                ['Kluster proyek sejenis', $m->kluster],
                ['Target 2029', $m->target_2029],
            ] as [$l, $v])
                <div><dt class="label">{{ $l }}</dt><dd class="mt-0.5 text-isi text-slate-900">{{ $v ?: '–' }}</dd></div>
            @endforeach
            <div class="md:col-span-2"><dt class="label">Sumber data usulan (PSI Bappenas)</dt><dd class="mt-0.5 text-isi">{!! $tautan($m->sumber_data) !!}</dd></div>
            <div class="md:col-span-2"><dt class="label">Catatan dari Dit. PSI</dt><dd class="mt-0.5 whitespace-pre-line text-isi">{!! $tautan($m->catatan_psi) !!}</dd></div>
        </dl>
    </section>

    <section class="kartu col-span-12 xl:col-span-5" aria-labelledby="h-mon-dok">
        <h3 id="h-mon-dok" class="judul-panel mb-3">Kelengkapan Dokumen dari Pengusul</h3>
        <dl class="space-y-2 text-isi">
            <div class="flex items-center justify-between gap-3"><dt>Surat pengusulan</dt><dd>{!! $cek($m->ada_surat_pengusulan) !!}</dd></div>
            <div class="flex items-center justify-between gap-3"><dt>Formulir pengusulan</dt><dd>{!! $cek($m->ada_formulir_pengusulan) !!}</dd></div>
            <div class="flex items-start justify-between gap-3"><dt>Dokumen kajian</dt><dd class="text-right">{{ $m->dokumen_kajian ?? '–' }}</dd></div>
            <div><dt class="label">Dokumen lainnya</dt><dd class="mt-0.5">{!! $tautan($m->dokumen_lainnya) !!}</dd></div>
        </dl>
        <h3 class="judul-panel mb-3 mt-5">Penetapan &amp; Kunjungan Lapangan</h3>
        <dl class="space-y-2 text-isi">
            <div class="flex items-center justify-between gap-3"><dt>Surat Deputi</dt><dd>{!! $cek($m->surat_deputi) !!}</dd></div>
            <div class="flex items-center justify-between gap-3"><dt>Surat Menteri</dt><dd>{!! $cek($m->surat_menteri) !!}</dd></div>
            <div class="flex items-center justify-between gap-3"><dt>Masuk RKP</dt><dd>{!! $cek($m->masuk_rkp) !!}</dd></div>
            <div class="flex items-center justify-between gap-3"><dt>Kunjungan lapangan</dt>
                <dd class="text-right">{!! $cek($m->kunjungan_lapangan) !!}@if ($m->kunjungan_waktu || $m->kunjungan_pic)<span class="block text-label text-slate-500">{{ $m->kunjungan_waktu }}{{ $m->kunjungan_pic ? ' · PIC '.$m->kunjungan_pic : '' }}</span>@endif</dd></div>
            @if ($m->rekomendasi)<div><dt class="label">Rekomendasi usulan proyek</dt><dd class="mt-0.5 whitespace-pre-line">{{ $m->rekomendasi }}</dd></div>@endif
        </dl>
    </section>

    <section class="kartu col-span-12" aria-labelledby="h-mon-nilai">
        <div class="mb-3 flex flex-wrap items-baseline gap-x-4">
            <h3 id="h-mon-nilai" class="judul-panel mr-auto">Monitoring Penilaian Tim</h3>
            <span class="text-isi">Kloter <b>{{ $m->kloter ?? '–' }}</b></span>
            @if ($m->status_pleno)<span @class(['badge', 'bg-green-50 text-green-800 ring-green-600/40' => $m->status_pleno === 'SUDAH_PLENO', 'bg-amber-50 text-amber-900 ring-amber-600/40' => $m->status_pleno !== 'SUDAH_PLENO'])>{{ UsulanMonitoring::STATUS_PLENO[$m->status_pleno] }}</span>@endif
            <span class="text-isi">PIC penilai <b>{{ $m->pic_penilai ?? '–' }}</b></span>
            <span class="text-isi">Status MCA <b>{{ UsulanMonitoring::STATUS_MCA[$m->status_mca] ?? '–' }}</b></span>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
            <div class="rounded-lg border border-slate-200 p-3">
                <p class="label">Kriteria utama (gate)</p>
                <p class="mt-1">
                    @if ($m->kriteria_utama === 'LULUS')<span class="badge bg-green-50 text-green-800 ring-green-600/40"><span class="mr-1 inline-block h-1.5 w-1.5 rounded-full bg-green-600"></span>Lulus</span>
                    @elseif ($m->kriteria_utama === 'GAGAL')<span class="badge bg-red-50 text-red-800 ring-red-600/40"><span class="mr-1 inline-block h-1.5 w-1.5 rounded-full bg-red-600"></span>Gagal</span>
                    @else<span class="text-isi text-slate-600">{{ $m->kriteria_utama_teks ?? '–' }}</span>@endif
                </p>
            </div>
            @foreach (['Kriteria pendukung' => $m->kriteria_pendukung_persen, 'Kriteria kesiapan' => $m->kriteria_kesiapan_persen, 'Kriteria tambahan' => $m->kriteria_tambahan_persen, 'Nilai MCA' => $m->nilai_mca_persen] as $l => $v)
                <div @class(['rounded-lg border p-3', 'border-aksen/40 bg-aksen-50' => $l === 'Nilai MCA', 'border-slate-200' => $l !== 'Nilai MCA'])>
                    <p class="label">{{ $l }}</p>
                    <p class="angka mt-1 text-xl font-bold text-slate-900">{{ $persen($v) }}</p>
                </div>
            @endforeach
        </div>
        <div class="mt-3 flex flex-wrap gap-4 text-isi">
            <span>Form penilaian {!! $cek($m->ada_form_penilaian) !!}</span>
            <span>Ringkasan penilaian {!! $cek($m->ada_ringkasan_penilaian) !!}</span>
            <span>PPT tayangan {!! $cek($m->ada_ppt) !!}</span>
        </div>
        @if ($m->catatan_penilaian)<div class="mt-3"><p class="label">Catatan tambahan / tautan hasil penilaian</p><p class="mt-0.5 text-isi">{!! $tautan($m->catatan_penilaian) !!}</p></div>@endif
        <p class="label mt-3">Nilai di atas adalah hasil penilaian tim menurut Lembar Monitoring. Penilaian per kriteria di aplikasi ada di tab Penilaian.</p>
    </section>
</div>
