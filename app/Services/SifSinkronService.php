<?php

namespace App\Services;

use App\Models\UsulanPsi;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Mengambil usulan PSN dari API SIF dan memasukkannya lewat jalur impor yang sama dengan kontrak
 * "psi.usulan.v1" (PsiImportService): idempoten per kode_usulan. Versi naik hanya bila isi detail
 * dari SIF berubah (sidik jari sha256), sehingga penilaian FINAL ditandai "perlu tinjau ulang".
 */
class SifSinkronService
{
    public function __construct(protected SifClient $sif, protected PsiImportService $impor) {}

    /** Bila diisi, detail SIF terdekripsi disimpan di folder ini (opsi --simpan-mentah). */
    public ?string $folderMentah = null;

    /** @return array{baru:int, diperbarui:int, tetap:int, gagal:int, galat:string[]} */
    public function sinkron(bool $belumDinilai = false, ?\Closure $log = null): array
    {
        $hasil = ['baru' => 0, 'diperbarui' => 0, 'tetap' => 0, 'gagal' => 0, 'galat' => []];
        $halaman = 1;
        $terlihat = [];
        do {
            $daftar = $this->sif->daftar($halaman, $belumDinilai);
            foreach ($daftar['data'] ?? [] as $ringkas) {
                $kode = (string) ($ringkas['kode_usulan'] ?? '');
                $terlihat[] = $kode;
                try {
                    $status = $this->satu($kode, $ringkas);
                    $hasil[$status]++;
                    $log && $log("{$kode}: {$status}");
                } catch (Throwable $e) {
                    $hasil['gagal']++;
                    $hasil['galat'][] = "{$kode}: {$e->getMessage()}";
                    $this->impor->log('AMBIL_USULAN', $kode ?: null, null, $e instanceof SifException ? $e->getCode() : null, false, 'Gagal mengambil usulan dari SIF: '.$e->getMessage(), null, null, 'KELUAR');
                    $log && $log("{$kode}: GAGAL {$e->getMessage()}");
                }
            }
            $terakhir = (int) ($daftar['meta']['last_page'] ?? 1);
        } while (++$halaman <= $terakhir);

        // ERD 18 Des 2026: usulan berstatus revision_needed/approved/rejected tidak tampil di API untuk PMO. Usulan SIF yang
        // sudah tersimpan tetapi tidak ada lagi di daftar lengkap ditandai, agar PMO tahu kiriman ke SIF akan ditolak (404).
        if (! $belumDinilai) {
            $hasil['tidak_terlihat'] = UsulanPsi::where('psi_id', 'like', 'USL-%')->whereNotIn('psi_id', $terlihat ?: [''])
                ->where(fn ($q) => $q->whereNull('status_sif')->orWhere('status_sif', '!=', 'tidak_terlihat'))
                ->update(['status_sif' => 'tidak_terlihat']);
        }

        $this->impor->log('SINKRON', null, null, 200, $hasil['gagal'] === 0,
            sprintf('Sinkron SIF: %d baru, %d diperbarui, %d tetap, %d gagal.', $hasil['baru'], $hasil['diperbarui'], $hasil['tetap'], $hasil['gagal']), null, null, 'KELUAR');

        return $hasil;
    }

    /** Ambil & impor satu usulan; mengembalikan 'baru' | 'diperbarui' | 'tetap'. */
    public function satu(string $kode, array $ringkas = []): string
    {
        $detail = $this->sif->detail($kode);
        $statusSif = $this->statusSif($detail['status'] ?? $ringkas['status'] ?? null);
        $sudahDinilai = array_key_exists('sudah_dinilai', $ringkas) ? (bool) $ringkas['sudah_dinilai'] : null;
        if ($this->folderMentah !== null) {
            // Diagnosis: salinan JSON terdekripsi di folder privat (tidak ikut git, tidak dapat diakses web).
            @mkdir($this->folderMentah, 0700, true);
            file_put_contents($this->folderMentah.'/'.preg_replace('/[^\w.\-]/', '_', $kode).'.json', json_encode($detail, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
        // Status SIF (submitted/under_review) bukan isi usulan: perubahannya tidak menaikkan versi.
        $sidik = hash('sha256', json_encode($this->urutkan(Arr::except($detail, ['status']))));
        $psi = UsulanPsi::withTrashed()->where('psi_id', $kode)->first();
        if ($psi && ($psi->payload_terakhir['sif_sidik'] ?? null) === $sidik) {
            // Isi sama: hanya status alur SIF yang diperbarui (tanpa menaikkan versi).
            $psi->mulaiPutaranBaruBila($statusSif, null);
            $psi->forceFill(array_filter(['status_sif' => $statusSif, 'sudah_dinilai_sif' => $sudahDinilai], fn ($v) => $v !== null))->saveQuietly();

            return 'tetap';
        }

        $payload = $this->petakan($detail) + ['sif_sidik' => $sidik];
        $sudahDinilai !== null && $payload['sudah_dinilai_sif'] = $sudahDinilai;
        $payload['versi'] = ($psi?->versi ?? 0) + 1;
        $h = $this->impor->terima($payload);

        return $h['baru'] ? 'baru' : 'diperbarui';
    }

    /** Model data SIF (Dokumen Integrasi §3–4) -> kontrak psi.usulan.v1 (PsiImportService::aturan). */
    public function petakan(array $d): array
    {
        // SIF kadang mengirim objek/array sebagai string JSON, atau teks polos di tempat objek.
        $d = $this->normal($d);
        $du = $this->larik($d['data_umum'] ?? []);
        $ru = $this->larik($d['rincian_usulan'] ?? []);
        $profil = $this->larik($ru['profil_proyek'] ?? []);
        $proyek = $this->larik($d['proyek'] ?? []);
        $pengusul = $this->larik($d['proposer'] ?? []);
        $kesiapan = $this->larik($d['kesiapan'] ?? []);
        $d['surat'] = $this->larik($d['surat'] ?? []);
        $d['penandatangan'] = $this->larik($d['penandatangan'] ?? []);
        $submitted = $this->tanggal($d['submitted_at'] ?? null);
        $teks = fn ($v) => is_scalar($v) && trim((string) $v) !== '' ? trim((string) $v) : null;
        $profilPsn = $this->profilPsn($this->larik($d['profil_psn'] ?? []), $du);
        $jalur = $this->baris($kesiapan['jalur_kritis'] ?? [], 'kegiatan');

        return [
            'psi_id' => (string) $d['kode_usulan'],
            'status' => 'DIAJUKAN',
            'status_sif' => $this->statusSif($d['status'] ?? null),
            'profil_psn' => $profilPsn ?: null,
            'infomemo' => $this->infomemo($du['infomemo'] ?? null),
            // Titik koordinat lokasi (catatan 29 Des butir 8; usulan field profil_psn.titik_lokasi[] ke Dit. PSI, Q-40).
            'titik_lokasi' => $this->titikLokasi($this->larik($d['profil_psn'] ?? [])['titik_lokasi'] ?? $du['titik_lokasi'] ?? null),
            'diajukan_at' => $submitted?->toIso8601String(),
            'tahun_rkp' => (int) (config('psn_dashboard.psi.sif.tahun_rkp') ?: ($submitted ?? now())->year + 1),
            'surat' => array_filter([
                'psi_surat_id' => (string) $d['kode_usulan'],
                'nomor' => $teks($d['surat']['nomor'] ?? null), 'sifat' => $teks($d['surat']['sifat'] ?? null),
                'tempat' => $teks($d['surat']['tempat'] ?? null), 'tanggal' => $this->tanggal($d['surat']['tanggal'] ?? null)?->toDateString(),
                'ditujukan_kepada' => $teks($d['surat']['ditujukan_kepada'] ?? null),
                'perihal' => 'Usulan Proyek Strategis Nasional',
            ], fn ($v) => $v !== null),
            'pengusul' => [
                'instansi' => Str::limit($teks($du['instansi_pengusul'] ?? null) ?? $teks($pengusul['instansi'] ?? null) ?? '(instansi tidak diisi)', 250, ''),
                'jenis_instansi' => $teks($pengusul['jenis_instansi'] ?? null) ?? $teks($du['jenis_instansi'] ?? null),
                'kontak' => array_filter(['nama' => $teks($pengusul['nama'] ?? null), 'email' => filter_var($pengusul['email'] ?? null, FILTER_VALIDATE_EMAIL) ?: null,
                    'jabatan' => $teks($d['penandatangan']['jabatan'] ?? null)]),
            ],
            'data_umum' => [
                'nama' => Str::limit($teks($du['nama_usulan_psn'] ?? null) ?? $teks($proyek['nama'] ?? null) ?? (string) $d['kode_usulan'], 495, ''),
                'sektor' => $teks($du['sektor'] ?? null),
                'klaster' => ($du['klaster'] ?? null) === 'Lainnya (jelaskan)' || ($du['klaster'] ?? null) === 'Lainnya' ? ($teks($du['klaster_lainnya'] ?? null) ?? 'Lainnya') : $teks($du['klaster'] ?? null),
                'jenis_psn' => $teks($du['jenis_psn'] ?? null),
                // ERD 18 Des: profil_psn.nilai_investasi_miliar (fallback data_umum.psn_nilai_investasi, lalu CAPEX rincian tambahan).
                'nilai_investasi_rp' => $this->investasi($profilPsn['nilai_investasi_miliar'] ?? null) ?? $this->rupiah($this->larik($d['rincian_tambahan'] ?? [])['capex'] ?? null),
                // Provinsi terstruktur profil_psn.provinsi[] (fallback teks lokasi proyek).
                'lokasi' => array_map(fn ($k) => ['provinsi_kode' => $k], $this->provinsi(implode(' ; ', $profilPsn['provinsi'] ?? []))
                    ?: $this->provinsi(implode(' ', array_filter([$teks($profil['lokasi'] ?? null), $teks($proyek['lokasi'] ?? null)])))),
            ],
            'rincian' => [
                'tujuan' => $teks($profil['tujuan'] ?? null) ?? $teks($proyek['tujuan'] ?? null),
                'sasaran' => $teks($profil['sasaran'] ?? null),
                'lingkup_pekerjaan_html' => $this->paragraf($profil['rangkuman_lingkup'] ?? $proyek['lingkup'] ?? null),
                'bagian_lain' => array_values(array_filter([
                    $this->bagianProyekList($d),
                    $this->bagian('Kriteria Utama (isian pengusul)', $ru['kriteria_utama'] ?? null, fn ($a) => $this->bagianKriteriaUtama($a)),
                    $this->bagian('Kriteria Pendukung (isian pengusul)', $ru['kriteria_pendukung'] ?? null, fn ($a) => $this->bagianKriteriaPendukung($a)),
                    $this->bagian('Kriteria Kesiapan (isian pengusul)', $ru['kriteria_kesiapan'] ?? null, fn ($a) => $this->bagianKriteriaKesiapan($a)),
                    $this->bagian('Rincian Tambahan (CAPEX/OPEX/Pendapatan)', $d['rincian_tambahan'] ?? null, fn ($a) => $this->bagianKunciNilai('Rincian Tambahan (CAPEX/OPEX/Pendapatan)', $a)),
                    $this->bagian('Catatan Review Bappenas (SIF)', $d['catatan_review_bappenas'] ?? null, fn ($a) => $this->bagianCatatanBappenas($a)),
                ])),
            ],
            'kesiapan' => [
                'jalur_kritis' => $this->jalurKritis($jalur),
                'penjelasan_html' => $this->strategiJalurKritis($jalur),
                'anotasi' => $this->kanvasDaftar($this->baris($kesiapan['jalur_kritis_anotasi'] ?? [], 'teks')) ?: null,
                'struktur_kelembagaan' => $this->strukturKelembagaan($this->larik($kesiapan['struktur_kelembagaan'] ?? [])),
                'bagian_lain' => array_values(array_filter([
                    $this->bagian('Struktur Kelembagaan', $kesiapan['struktur_kelembagaan'] ?? null, fn ($a) => $this->bagianKelembagaan($a)),
                    $this->bagian('Manajemen Risiko', $kesiapan['manajemen_risiko'] ?? null, fn ($a) => $this->bagianRisiko($this->baris($a, 'risiko'))),
                    ($dl = $this->larikDaftar($kesiapan['dokumen_lampiran'] ?? [])) ? ['judul' => 'Dokumen Lampiran Kesiapan', 'isi_html' => $this->daftar($dl)] : null,
                ])),
            ],
            'dokumen' => $this->dokumen($d),
        ];
    }

    // ------------------------------------------------------------------ ERD 18 Des 2026

    /** Status alur SIF yang dikenal (docs ERD §3); selain itu null. */
    public function statusSif($v): ?string
    {
        $v = Str::lower(trim((string) $v));

        return in_array($v, config('psn_dashboard.psi.sif.status_dikenal'), true) ? $v : null;
    }

    /** profil_psn (fallback data_umum.psn_*): pemrakarsa, penanggung_jawab, sumber_pembiayaan, nilai_investasi_miliar, provinsi[]. */
    protected function profilPsn(array $p, array $du): array
    {
        $teks = fn ($v) => is_scalar($v) && trim((string) $v) !== '' ? Str::limit(trim((string) $v), 500, '') : null;
        $prov = $p['provinsi'] ?? $du['psn_provinsi'] ?? [];
        $prov = array_values(array_filter(array_map($teks, is_array($prov) ? $prov : preg_split('/\s*[,;]\s*/', (string) $prov))));
        $nilai = $p['nilai_investasi_miliar'] ?? $du['psn_nilai_investasi'] ?? null;
        $nilai = is_numeric($nilai) ? (float) $nilai : (is_string($nilai) && is_numeric($n = str_replace(['.', ','], ['', '.'], $nilai)) ? (float) $n : null);
        $sumber = $p['sumber_pembiayaan'] ?? $du['psn_sumber_pembiayaan'] ?? null;

        return array_filter([
            'pemrakarsa' => $teks($p['pemrakarsa'] ?? $du['psn_nama_pemrakarsa'] ?? null),
            'penanggung_jawab' => $teks($p['penanggung_jawab'] ?? $du['psn_penanggung_jawab'] ?? null),
            'sumber_pembiayaan' => $teks($sumber),
            'sumber_pembiayaan_label' => config('psn_dashboard.psi.sif.sumber_pembiayaan')[(string) $teks($sumber)] ?? null,
            'nilai_investasi_miliar' => $nilai !== null && $nilai >= 0 ? round($nilai, 2) : null,
            'provinsi' => $prov ?: null,
        ], fn ($v) => $v !== null);
    }

    /** profil_psn.titik_lokasi: larik objek (atau string JSON) diteruskan apa adanya; dibaca UsulanTitik::dariSif. */
    protected function titikLokasi($v): ?array
    {
        if (is_string($v) && ($j = json_decode($v, true)) !== null) {
            $v = $j;
        }
        if (is_array($v) && ($v['type'] ?? null) === 'FeatureCollection') {
            $v = $v['features'] ?? [];
        }

        return is_array($v) && $v ? array_values(array_filter($v, 'is_array')) : null;
    }

    protected function investasi($miliar): ?string
    {
        return is_numeric($miliar) && $miliar > 0 ? number_format((float) $miliar * 1e9, 2, '.', '') : null;
    }

    /** data_umum.infomemo -> hanya isian teks yang dikenal (urutan config), dipotong wajar. */
    protected function infomemo($v): ?array
    {
        $v = $this->larik($v);
        $hasil = [];
        foreach (array_keys(config('psn_dashboard.psi.sif.infomemo')) as $k) {
            if (is_scalar($v[$k] ?? null) && trim((string) $v[$k]) !== '') {
                $hasil[$k] = Str::limit(trim((string) $v[$k]), 20000, '');
            }
        }

        return $hasil ?: null;
    }

    /** Posisi & gaya kotak kanvas SIF yang aman disimpan (angka dibatasi, warna #rrggbb, enum bentuk). */
    protected function kanvas(array $j): ?array
    {
        $hasil = [];
        foreach (['x', 'y', 'w', 'h'] as $k) {
            if (is_numeric($j[$k] ?? null)) {
                $hasil[$k] = max(-100000, min(100000, round((float) $j[$k], 1)));
            }
        }
        foreach (['isi', 'tepi', 'warna_teks'] as $k) {
            if (is_string($j[$k] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $j[$k])) {
                $hasil[$k] = strtolower($j[$k]);
            }
        }
        if (in_array($j['bentuk'] ?? null, ['kotak', 'bulat', 'elips', 'teks', 'bingkai', 'garis'], true)) {
            $hasil['bentuk'] = $j['bentuk'];
        }
        if (isset($j['putus'])) {
            $hasil['putus'] = (bool) $j['putus'];
        }

        return $hasil ?: null;
    }

    /** Daftar elemen kanvas (anotasi / pihak) + teks & id. */
    protected function kanvasDaftar(array $daftar, string $kunciTeks = 'teks'): array
    {
        return array_values(array_map(fn ($a) => array_filter([
            'id' => Str::limit((string) ($a['id'] ?? ''), 30, ''),
            'teks' => Str::limit(trim((string) ($a[$kunciTeks] ?? '')), 500, ''),
        ] + ($this->kanvas($a) ?? []), fn ($v) => $v !== '' && $v !== null), array_slice($daftar, 0, 300)));
    }

    protected function strukturKelembagaan(array $s): ?array
    {
        $pihak = array_map(fn ($p, $i) => $this->kanvasDaftar([$p], 'nama')[0] + array_filter([
            'kategori' => is_scalar($p['kategori'] ?? null) ? Str::limit((string) $p['kategori'], 50, '') : null,
            'tingkat' => is_numeric($p['tingkat'] ?? null) ? (int) $p['tingkat'] : null,
        ], fn ($v) => $v !== null), $b = $this->baris($s['pihak'] ?? [], 'nama'), array_keys($b));
        $relasi = array_values(array_map(fn ($r) => array_filter([
            'dari' => Str::limit((string) ($r['dari'] ?? ''), 30, ''), 'ke' => Str::limit((string) ($r['ke'] ?? ''), 30, ''),
            'label' => Str::limit(trim((string) ($r['label'] ?? '')), 255, ''),
            'dua_arah' => (bool) ($r['dua_arah'] ?? false), 'putus' => (bool) ($r['putus'] ?? false), 'siku' => (bool) ($r['siku'] ?? false),
        ], fn ($v) => $v !== ''), array_slice($this->baris($s['relasi'] ?? []), 0, 500)));

        return $pihak || $relasi ? ['pihak' => array_slice($pihak, 0, 300), 'relasi' => $relasi] : null;
    }

    // ------------------------------------------------------------------ bantu

    protected function jalurKritis(array $items): array
    {
        $kode = [];
        foreach (array_values(array_slice($items, 0, 200)) as $i => $j) {
            $id = (string) ($j['id'] ?? $i + 1);
            $kode[$id] = strlen($id) <= 30 && preg_match('/^[\w.\-]+$/u', $id) ? $id : 'J'.($i + 1);
        }

        return array_values(array_map(fn ($j, $i) => [
            'kode' => $kode[(string) ($j['id'] ?? $i + 1)],
            'kegiatan' => Str::limit(trim((string) ($j['kegiatan'] ?? '')) ?: '(tanpa nama kegiatan)', 1990, ''),
            'target_selesai' => isset($j['periode']) ? Str::limit((string) $j['periode'], 100, '') : null,
            // Pendahulu yang tidak dikenal diteruskan apa adanya agar tercatat sebagai peringatan impor.
            'sebelumnya' => array_values(array_map(fn ($p) => $kode[(string) $p] ?? Str::limit((string) $p, 30, ''), (array) ($j['pendahulu'] ?? []))),
            'jalur_kritis' => (bool) ($j['kritis'] ?? false),
            'durasi_bulan' => is_numeric($j['durasi'] ?? null) && $j['durasi'] >= 0 && $j['durasi'] < 10000 ? round((float) $j['durasi'], 1) : null,
            'strategi' => filled($j['strategi'] ?? null) && is_scalar($j['strategi']) ? Str::limit(trim((string) $j['strategi']), 5000, '') : null,
            'kanvas' => $this->kanvas($j),
        ], array_values(array_slice($items, 0, 200)), array_keys(array_values(array_slice($items, 0, 200)))));
    }

    protected function strategiJalurKritis(array $items): ?string
    {
        $baris = array_filter(array_map(fn ($j) => filled($j['strategi'] ?? null) ? [$j['id'] ?? '', $j['kegiatan'] ?? '', $j['strategi']] : null, $items));

        return $baris ? '<p><b>Strategi pelaksanaan per kegiatan</b></p>'.$this->tabel(['Kode', 'Kegiatan', 'Strategi'], $baris) : null;
    }

    protected function dokumen(array $d): array
    {
        $hasil = [];
        if ($url = $d['files']['dokumen_usulan'] ?? null) {
            $hasil[] = ['jenis' => 'PDF_USULAN', 'judul' => 'Dokumen PDF Usulan', 'nama_berkas' => $d['kode_usulan'].'.pdf', 'url' => $url];
        }
        $meta = collect($d['attachments'] ?? [])->keyBy('id');
        $peta = config('psn_dashboard.psi.sif.jenis_lampiran');
        foreach ($d['files']['lampiran'] ?? [] as $l) {
            [$jenis, $judul] = $peta[$l['type'] ?? 'lainnya'] ?? ['LAMPIRAN', Str::headline((string) ($l['type'] ?? 'Lampiran'))];
            $m = $meta[$l['id'] ?? null] ?? [];
            $hasil[] = array_filter(['jenis' => $jenis, 'judul' => $judul, 'sif_lampiran_id' => is_numeric($l['id'] ?? null) ? (int) $l['id'] : null,
                'review_status_sif' => in_array($m['review_status'] ?? null, ['pending', 'sesuai', 'perlu_perbaikan'], true) ? $m['review_status'] : null, 'nama_berkas' => Str::limit((string) ($l['original_name'] ?? $m['original_name'] ?? ''), 250, '') ?: null,
                'url' => $l['url'] ?? null, 'ukuran' => isset($m['file_size']) ? (int) $m['file_size'] : null], fn ($v) => $v !== null);
        }

        return array_values(array_filter($hasil, fn ($x) => filled($x['url'] ?? null)));
    }

    protected function bagianProyekList(array $d): ?array
    {
        $daftar = $this->baris($d['proyek_list'] ?? [], 'nama_proyek');
        if (($d['template_variant'] ?? 'tunggal') !== 'jamak' || count($daftar) < 2) {
            return null;
        }

        return ['judul' => 'Daftar Proyek (usulan jamak)', 'isi_html' => $this->tabel(['Nama proyek', 'Lokasi', 'Tujuan', 'Pemilik', 'Lingkup', 'Indikasi jadwal'],
            array_map(fn ($p) => [$p['nama_proyek'] ?? '', $p['lokasi_proyek'] ?? '', $p['tujuan_proyek'] ?? '', $p['pemilik_proyek'] ?? '', $p['lingkup_proyek'] ?? '', $p['indikasi_jadwal'] ?? ''], $daftar))];
    }

    protected function bagianKriteriaUtama(array $k): ?array
    {
        $html = '';
        foreach (['rpjmn_17' => 'Dukungan terhadap sasaran RPJMN (17 butir)', 'hasil_cepat_8' => 'Program Hasil Terbaik Cepat (8 butir)'] as $kunci => $judul) {
            if ($baris = $this->barisYaTidak($this->baris($k[$kunci] ?? [], 'label'))) {
                $html .= "<p><b>{$judul}</b></p>".$this->tabel(['No', 'Butir', 'Ya/Tidak', 'Alasan'], $baris);
            }
        }
        $html .= $this->kunciNilai(['Konsentrasi dan sinergi' => $k['konsentrasi_sinergi'] ?? null, 'Selesai/berfungsi 2029' => $k['selesai_2029'] ?? null]);

        return $html !== '' ? ['judul' => 'Kriteria Utama (isian pengusul)', 'isi_html' => $html] : null;
    }

    protected function bagianKriteriaPendukung(array $k): ?array
    {
        $html = $this->kunciNilai(['Tematik, holistik, integratif, spasial' => $k['tematik_holistik'] ?? null, 'Persebaran kegiatan' => $k['persebaran_kegiatan'] ?? null,
            'RPJMN / RPJMD / RKAP' => $k['rpjmn_rpjmd_rkap'] ?? null]);
        if ($baris = $this->barisYaTidak($this->baris($k['multi_kontribusi'] ?? [], 'label'))) {
            $html .= '<p><b>Multi kontribusi</b></p>'.$this->tabel(['No', 'Butir', 'Ya/Tidak', 'Alasan'], $baris);
        }

        return $html !== '' ? ['judul' => 'Kriteria Pendukung (isian pengusul)', 'isi_html' => $html] : null;
    }

    protected function bagianKriteriaKesiapan(array $k): ?array
    {
        $html = $this->kunciNilai(['Rencana pembiayaan' => $k['rencana_pembiayaan'] ?? null,
            'Infrastruktur ekonomi berlaku' => isset($k['infrastruktur_ekonomi_applicable']) ? ($k['infrastruktur_ekonomi_applicable'] ? 'Ya' : 'Tidak') : null,
            'Infrastruktur ekonomi' => $k['infrastruktur_ekonomi'] ?? null, 'Pengadaan lahan' => $k['pengadaan_lahan'] ?? null]);

        return $html !== '' ? ['judul' => 'Kriteria Kesiapan (isian pengusul)', 'isi_html' => $html] : null;
    }

    protected function bagianKunciNilai(string $judul, array $data): ?array
    {
        $html = $this->kunciNilai($data);

        return $html !== '' ? ['judul' => $judul, 'isi_html' => $html] : null;
    }

    protected function bagianCatatanBappenas(array $c): ?array
    {
        $html = $this->kunciNilai(['Catatan umum' => $c['umum'] ?? null] + collect($this->larik($c['per_poin'] ?? []))->mapWithKeys(fn ($v, $k) => ["Poin {$k}" => $v])->all());

        return $html !== '' ? ['judul' => 'Catatan Review Bappenas (SIF)', 'isi_html' => $html] : null;
    }

    protected function bagianKelembagaan(array $s): ?array
    {
        $pihak = collect($this->baris($s['pihak'] ?? [], 'nama'))->keyBy('id');
        if ($pihak->isEmpty()) {
            return null;
        }
        $html = $this->tabel(['Pihak', 'Kategori', 'Tingkat'], $pihak->sortBy('tingkat')->map(fn ($p) => [$p['nama'] ?? '', Str::headline((string) ($p['kategori'] ?? '')), $p['tingkat'] ?? ''])->values()->all());
        if ($relasi = $this->baris($s['relasi'] ?? [])) {
            $html .= '<p><b>Relasi</b></p>'.$this->tabel(['Dari', 'Ke', 'Hubungan', 'Dua arah'], array_map(fn ($r) => [
                $pihak[$r['dari'] ?? null]['nama'] ?? ($r['dari'] ?? ''), $pihak[$r['ke'] ?? null]['nama'] ?? ($r['ke'] ?? ''), $r['label'] ?? '', ! empty($r['dua_arah']) ? 'Ya' : 'Tidak'], $relasi));
        }

        return ['judul' => 'Struktur Kelembagaan', 'isi_html' => $html];
    }

    protected function bagianRisiko(array $r): ?array
    {
        return $r ? ['judul' => 'Manajemen Risiko', 'isi_html' => $this->tabel(['Risiko', 'Jalur kritis', 'Penyebab', 'Kemungkinan', 'Dampak', 'Mitigasi'],
            array_map(fn ($x) => [$x['risiko'] ?? '', $x['kode_jalur_kritis'] ?? '', $x['penyebab'] ?? '', $x['kemungkinan'] ?? '', $x['dampak'] ?? '', $x['mitigasi'] ?? ''], $r))] : null;
    }

    protected function barisYaTidak(array $baris): array
    {
        return array_map(fn ($b) => [$b['no'] ?? '', $b['label'] ?? '', $this->yaTidak($b['ya_tidak'] ?? null), $b['alasan'] ?? ''], $baris);
    }

    protected function yaTidak($v): string
    {
        return match (true) {
            $v === true, in_array(Str::lower((string) $v), ['ya', 'y', '1', 'true'], true) => 'Ya',
            $v === false, in_array(Str::lower((string) $v), ['tidak', 't', '0', 'false'], true) => 'Tidak',
            default => (string) $v,
        };
    }

    /** Objek kunci-nilai (boleh bersarang) -> tabel dua kolom; nilai kosong dilewati. */
    protected function kunciNilai(array $data): string
    {
        $baris = [];
        foreach ($data as $k => $v) {
            if (is_array($v)) {
                $v = collect($v)->filter(fn ($x) => filled($x) && ! is_array($x))->map(fn ($x, $kk) => Str::headline((string) $kk).': '.(is_bool($x) ? ($x ? 'Ya' : 'Tidak') : $x))->implode('; ');
            } elseif (is_bool($v)) {
                $v = $v ? 'Ya' : 'Tidak';
            }
            if (filled($v)) {
                $baris[] = [is_string($k) && ! str_contains($k, ' ') ? Str::headline($k) : $k, $v];
            }
        }

        return $baris ? $this->tabel(['Butir', 'Isian'], $baris) : '';
    }

    protected function tabel(array $kepala, array $baris): string
    {
        $e = fn ($v) => nl2br(e(is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE)));

        return '<table><thead><tr>'.implode('', array_map(fn ($k) => '<th>'.$e($k).'</th>', $kepala)).'</tr></thead><tbody>'
            .implode('', array_map(fn ($b) => '<tr>'.implode('', array_map(fn ($v) => '<td>'.$e($v).'</td>', $b)).'</tr>', $baris)).'</tbody></table>';
    }

    protected function daftar(array $item): string
    {
        return '<ul>'.implode('', array_map(fn ($x) => '<li>'.e(is_scalar($x) ? (string) $x : json_encode($x, JSON_UNESCAPED_UNICODE)).'</li>', $item)).'</ul>';
    }

    /** Teks polos -> paragraf HTML; HTML dari SIF dibiarkan (disaring HtmlAman saat impor). */
    protected function paragraf($v): ?string
    {
        if (! is_string($v) || trim($v) === '') {
            return null;
        }

        return preg_match('/<(p|ul|ol|br|table|div)\b/i', $v) ? $v : '<p>'.nl2br(e(trim($v))).'</p>';
    }

    /** "Rp 12.500.000.000", "12,5 triliun", "800 miliar" -> rupiah penuh; selain itu null. */
    protected function rupiah($v): ?string
    {
        if (is_int($v) || is_float($v)) {
            return number_format((float) $v, 2, '.', '');
        }
        $t = Str::lower(trim((string) $v));
        if (! preg_match('/^(?:rp\.?\s*)?([\d.]+(?:,\d+)?|\d+(?:\.\d+)?)\s*(triliun|t|miliar|milyar|m|juta|jt)?\.?$/u', $t, $m)) {
            return null;
        }
        $angka = isset($m[2]) && $m[2] !== '' && preg_match('/^\d+\.\d{1,2}$/', $m[1]) ? (float) $m[1] : (float) str_replace(['.', ','], ['', '.'], $m[1]);
        $kali = ['triliun' => 1e12, 't' => 1e12, 'miliar' => 1e9, 'milyar' => 1e9, 'm' => 1e9, 'juta' => 1e6, 'jt' => 1e6][$m[2] ?? ''] ?? 1;

        return number_format($angka * $kali, 2, '.', '');
    }

    /** Kode provinsi yang namanya disebut di teks lokasi (nama terpanjang dicocokkan lebih dulu). */
    protected function provinsi(string $teks): array
    {
        $teks = ' '.Str::lower($teks).' ';
        $kode = [];
        foreach (DB::table('ref_wilayah')->where('level', 1)->get(['kode', 'nama'])->sortByDesc(fn ($p) => strlen($p->nama)) as $p) {
            $nama = Str::lower(preg_replace('/^(provinsi|prov\.?)\s+/i', '', $p->nama));
            if ($nama !== '' && preg_match('/\b'.preg_quote($nama, '/').'\b/u', $teks)) {
                $kode[] = (string) $p->kode;
                $teks = str_replace($nama, ' ', $teks);
            }
        }
        sort($kode);

        return $kode;
    }

    protected function tanggal($v): ?Carbon
    {
        try {
            return filled($v) ? Carbon::parse($v) : null;
        } catch (Throwable) {
            return null;
        }
    }

    /** Dekode rekursif string JSON objek/array yang dikirim SIF sebagai teks. */
    protected function normal($v)
    {
        if (is_string($v) && preg_match('/^\s*[\[{]/', $v)) {
            $j = json_decode($v, true);
            if (is_array($j)) {
                $v = $j;
            }
        }

        return is_array($v) ? array_map(fn ($x) => $this->normal($x), $v) : $v;
    }

    /** Nilai -> array asosiatif; teks polos menjadi ['keterangan' => teks]. */
    protected function larik($v): array
    {
        return is_array($v) ? $v : (is_scalar($v) && trim((string) $v) !== '' ? ['keterangan' => trim((string) $v)] : []);
    }

    /** Daftar item; item skalar dibungkus menjadi [$kunci => teks] agar tidak hilang. */
    protected function baris($v, string $kunci = 'keterangan'): array
    {
        $v = is_array($v) ? (array_is_list($v) ? $v : [$v]) : $this->larikDaftar($v);

        return array_values(array_map(fn ($x) => is_array($x) ? $x : [$kunci => (string) $x], array_filter($v, fn ($x) => is_array($x) || (is_scalar($x) && trim((string) $x) !== ''))));
    }

    protected function larikDaftar($v): array
    {
        return is_array($v) ? array_values(array_filter($v, fn ($x) => filled($x))) : (is_scalar($v) && trim((string) $v) !== '' ? [trim((string) $v)] : []);
    }

    /** Bagian rincian: objek diproses $fn; teks polos ditampilkan apa adanya sebagai paragraf. */
    protected function bagian(string $judul, $v, \Closure $fn): ?array
    {
        if (is_scalar($v)) {
            return ($html = $this->paragraf((string) $v)) ? ['judul' => $judul, 'isi_html' => $html] : null;
        }
        if (! is_array($v) || $v === []) {
            return null;
        }

        return $fn($v) ?? (($html = $this->kunciNilai($v)) !== '' ? ['judul' => $judul, 'isi_html' => $html] : null);
    }

    protected function urutkan($v)
    {
        if (! is_array($v)) {
            return $v;
        }
        if (! array_is_list($v)) {
            ksort($v);
        }

        return array_map(fn ($x) => $this->urutkan($x), $v);
    }
}
