<?php

namespace App\Services;

use App\Enums\Rekomendasi;
use App\Models\AuditLog;
use App\Models\Penilaian;
use App\Models\UsulanPsi;
use App\Models\UsulanPsn;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Hasil proses SIRENDA untuk satu usulan PSI (kontrak "sirenda.hasil.v1"): penilaian FINAL,
 * catatan/keputusan pleno, dan rekomendasi resmi. Dikirim ke SIF lewat POST /{kode_usulan}/penilaian, /pleno,
 * dan /rekomendasi (payloadSif), dan tetap dapat diambil lewat API masuk SIRENDA GET /api/integrasi/psi/v1/usulan/{psi_id}/hasil.
 */
class PsiHasilService
{
    public function __construct(protected ScoringService $scoring, protected AlurUsulan $alur, protected PsiImportService $impor, protected SifClient $sif) {}

    public function payload(UsulanPsn $u): array
    {
        $u->loadMissing(['psi', 'plenoUsulan.pleno', 'rekomendasiFinal.penetap']);
        $penilaian = Penilaian::where('usulan_id', $u->id)->where('status', 'FINAL')->latest('id')->first();
        $hasil = $penilaian ? $this->scoring->hitungPenilaian($penilaian, simpan: false) : null;
        $temuan = $penilaian ? DB::table('penilaian_skor')->where('penilaian_id', $penilaian->id)->pluck('temuan', 'kriteria_id') : collect();
        $rek = $u->rekomendasiFinal;

        return [
            'skema' => 'sirenda.hasil.v1',
            'psi_id' => $u->psi?->psi_id,
            'sirenda_id' => $u->id,
            'versi_usulan' => $u->psi?->versi,
            'tahap' => $this->alur->tahap($u),
            'penilaian' => $penilaian ? [
                'id' => $penilaian->id,
                'forum' => $penilaian->forum,
                'tanggal' => $penilaian->tanggal?->toDateString(),
                'gate_lulus' => $hasil['gate']['lulus'],
                'gate_gagal' => $hasil['gate']['gagal'],
                'skor_komponen' => collect($hasil['komponen'])->map(fn ($k) => $k['skor'])->all(),
                'nilai_akhir' => $hasil['nilai_akhir'],
                'rekomendasi_sistem' => $hasil['rekomendasi']->value,
                'catatan' => $penilaian->catatan,
                'kriteria' => collect($hasil['kriteria'])->map(fn ($k) => [
                    'kode' => $k['kode'], 'kelompok' => $k['kelompok'], 'uraian' => $k['uraian'],
                    'berlaku' => $this->scoring->berlaku($k, ['jenis_pengusul' => $u->jenis_pengusul, 'is_infrastruktur' => (bool) $u->is_infrastruktur]),
                    'nilai' => $hasil['nilai'][$k['id']] ?? null, 'temuan' => $temuan[$k['id']] ?? null,
                ])->values()->all(),
            ] : null,
            'pleno' => $u->plenoUsulan->filter(fn ($p) => $p->keputusan)->map(fn ($p) => [
                'nama' => $p->pleno->nama, 'tanggal' => $p->pleno->tanggal->toDateString(),
                'keputusan' => $p->keputusan, 'keputusan_label' => $p->labelKeputusan(),
                'catatan' => $p->catatan, 'tindak_lanjut' => $p->tindak_lanjut,
            ])->values()->all(),
            'rekomendasi' => $rek ? [
                'nilai' => $rek->rekomendasi, 'label' => Rekomendasi::from($rek->rekomendasi)->label(),
                'catatan' => $rek->catatan, 'nomor_dokumen' => $rek->nomor_dokumen, 'tanggal' => $rek->tanggal->toDateString(),
                'ditetapkan_oleh' => $rek->penetap?->name, 'ditetapkan_at' => $rek->ditetapkan_at?->toIso8601String(),
            ] : null,
            'dibuat_at' => now()->toIso8601String(),
        ];
    }

    public function pushAktif(): bool
    {
        return $this->sif->aktif();
    }

    /**
     * Isi kiriman ke SIF ("Payload API dari PMO ke SIF"), dikirim berurutan:
     * POST /{kode}/penilaian -> POST /{kode}/pleno (per keputusan pleno) -> POST /{kode}/rekomendasi.
     *
     * @return array{penilaian: array, pleno: list<array>, rekomendasi: ?array}
     */
    public function payloadSif(UsulanPsn $u): array
    {
        $h = $this->payload($u);
        $p = $h['penilaian'];
        $angka = fn ($v) => $v === null ? '-' : number_format((float) $v, 2, ',', '.');
        $baris = [];
        if ($p) {
            $baris[] = 'Nilai akhir '.$angka($p['nilai_akhir']).'; gate KU1-KU3 '.($p['gate_lulus'] === false ? 'tidak lulus ('.implode(', ', $p['gate_gagal']).')' : 'lulus').'.';
            $baris[] = 'Skor komponen: '.collect($p['skor_komponen'])->map(fn ($v, $k) => Str::headline(Str::lower($k)).' '.$angka($v))->implode('; ').'.';
            $p['catatan'] && $baris[] = "Catatan penilaian: {$p['catatan']}";
            $temuan = collect($p['kriteria'])->filter(fn ($k) => $k['berlaku'] && filled($k['temuan']))->map(fn ($k) => "{$k['kode']}: {$k['temuan']}");
            $temuan->isNotEmpty() && $baris[] = "Temuan per kriteria:\n".$temuan->implode("\n");
        }
        $teks = fn (?string $s) => blank($s) ? null : Str::limit($s, 10000, '');

        // pleno_id = id baris pleno_usulan: unik per usulan, sesuai syarat SIF (id tidak boleh dipakai usulan lain).
        $pleno = $u->plenoUsulan->filter(fn ($pu) => $pu->keputusan)
            ->sortBy(fn ($pu) => [$pu->pleno->tanggal->toDateString(), $pu->id])->values()
            ->map(fn ($pu) => array_filter([
                'pleno_id' => $pu->id,
                'tanggal' => $pu->pleno->tanggal->toDateString(),
                'keputusan' => $pu->keputusan,
                'catatan' => $teks($pu->catatan),
                'tindak_lanjut' => $teks($pu->tindak_lanjut),
                'penilaian_id' => $pu->penilaian_id,
            ], fn ($v) => $v !== null))->all();

        $rek = $u->rekomendasiFinal;
        $plenoTerkirim = array_column($pleno, 'pleno_id');
        $maks = (int) config('psn_dashboard.psi.sif.catatan_maks');
        // ERD 18 Des 2026: catatan per isian (field_notes) dan tinjauan per lampiran SIF (attachment_reviews).
        $catatanIsian = $u->catatanIsian()->get()->mapWithKeys(fn ($c) => [$c->path => Str::limit($c->catatan, $maks, '')])->all();
        $lampiranSif = $u->dokumen()->whereNotNull('sif_lampiran_id')->pluck('sif_lampiran_id')->all();
        $tinjauan = $u->tinjauanLampiran()->whereIn('sif_lampiran_id', $lampiranSif)->orderBy('sif_lampiran_id')->get()
            ->map(fn ($t) => array_filter(['id' => (int) $t->sif_lampiran_id, 'review_status' => $t->review_status,
                'review_note' => blank($t->review_note) ? null : Str::limit($t->review_note, $maks, '')], fn ($v) => $v !== null))->values()->all();

        return [
            'penilaian' => array_filter([
                'skor_pmo' => $p['nilai_akhir'] ?? null,
                'catatan_pmo' => $baris ? Str::limit(implode("\n", $baris), 10000, '') : null,
                'penilaian_id' => $p['id'] ?? null,
                'field_notes' => $catatanIsian ?: null,
                'attachment_reviews' => $tinjauan ?: null,
            ], fn ($v) => $v !== null),
            'pleno' => $pleno,
            'rekomendasi' => $rek ? array_filter([
                'rekomendasi_id' => $rek->id,
                'rekomendasi' => $rek->rekomendasi,
                'pleno_id' => in_array($rek->pleno_usulan_id, $plenoTerkirim, true) ? $rek->pleno_usulan_id : null,
                'status' => 'FINAL',
                'catatan' => $teks($rek->catatan),
                'nomor_dokumen' => $rek->nomor_dokumen,
                'tanggal' => $rek->tanggal->toDateString(),
            ], fn ($v) => $v !== null) : null,
        ];
    }

    /**
     * Kirim penilaian, keputusan pleno, dan rekomendasi resmi ke SIF secara berurutan. Berhenti pada langkah
     * pertama yang ditolak (langkah berikutnya bergantung status pmo_assessed / pleno_id di SIF). Setiap langkah dicatat.
     */
    public function kirim(UsulanPsn $u): array
    {
        $psi = $u->psi ?? throw new RuntimeException('Usulan ini tidak berasal dari aplikasi PSI.');
        if ($k = $this->sif->kendala()) {
            throw new RuntimeException($k);
        }
        $payload = $this->payloadSif($u);
        if (! isset($payload['penilaian']['skor_pmo'])) {
            throw new RuntimeException('Nilai akhir penilaian FINAL belum tersedia, sehingga skor PMO belum dapat dikirim.');
        }
        $psi->increment('kirim_percobaan');

        $langkah = [['KIRIM_PENILAIAN', 'Hasil penilaian', fn ($b) => $this->sif->kirimPenilaian($psi->psi_id, $b), $payload['penilaian']]];
        foreach ($payload['pleno'] as $pl) {
            $langkah[] = ['KIRIM_PLENO', "Hasil pleno #{$pl['pleno_id']} ({$pl['keputusan']})", fn ($b) => $this->sif->kirimPleno($psi->psi_id, $b), $pl];
        }
        // Alur ERD 18 Des 2026: penilaian dapat dikirim lebih dulu (status SIF -> pmo_assessed); pleno & rekomendasi menyusul.
        if ($payload['rekomendasi']) {
            $langkah[] = ['KIRIM_REKOMENDASI', "Rekomendasi {$payload['rekomendasi']['rekomendasi']}", fn ($b) => $this->sif->kirimRekomendasi($psi->psi_id, $b), $payload['rekomendasi']];
        }

        $gagal = null;
        foreach ($langkah as [$aksi, $judul, $kirim, $body]) {
            try {
                $r = $kirim($body);
                $this->impor->log($aksi, $psi->psi_id, $u->id, 200, true, "{$judul} terkirim ke SIF.", $body, null, 'KELUAR', json_encode($r['data'] ?? null));
            } catch (Throwable $e) {
                $pesan = $e->getMessage();
                if ($e instanceof SifException && $e->getCode() === 404) {
                    $pesan .= ' '.$this->jelaskan404($psi->psi_id, $aksi);
                }
                $gagal = "{$judul}: {$pesan}";
                $this->impor->log($aksi, $psi->psi_id, $u->id, $e instanceof SifException ? $e->getCode() : null, false, 'Gagal mengirim ke SIF: '.$pesan, $body, null, 'KELUAR');
                break;
            }
        }

        $ok = $gagal === null;
        $psi->forceFill(['kirim_status' => $ok ? 'TERKIRIM' : 'GAGAL', 'kirim_terakhir_at' => now()] + ($ok ? ['status_sif' => 'pmo_assessed', 'sudah_dinilai_sif' => true] : []))->save();
        AuditLog::create(['user_id' => Auth::id(), 'user_label' => Auth::user()?->username ?? 'sistem', 'tabel' => 'usulan_psi', 'record_id' => $psi->id,
            'psn_id' => $u->psn_id, 'aksi' => 'PUBLISH', 'nilai_baru' => ['kirim_status' => $ok ? 'TERKIRIM' : 'GAGAL', 'skor_pmo' => $payload['penilaian']['skor_pmo'],
                'pleno' => array_column($payload['pleno'], 'keputusan', 'pleno_id'), 'rekomendasi' => $u->rekomendasiFinal?->rekomendasi,
                'catatan_isian' => count($payload['penilaian']['field_notes'] ?? []), 'tinjauan_lampiran' => count($payload['penilaian']['attachment_reviews'] ?? [])]]);

        if (! $ok) {
            throw new RuntimeException('Pengiriman ke SIF gagal pada langkah '.rtrim($gagal, '. ').'. Lihat tab Riwayat untuk rinciannya; coba kirim ulang.');
        }

        return $payload;
    }

    /**
     * HTTP 404 dari SIF bisa berarti usulan tidak dapat diakses PMO atau endpoint kirim belum dipasang di server SIF.
     * Bedakan dengan membaca detail usulan (GET /{kode}): bila terbaca, yang belum ada adalah alamat kirimnya.
     */
    public function jelaskan404(string $kode, string $aksi): string
    {
        $alamat = match ($aksi) {
            'KIRIM_PLENO' => 'pleno',
            'KIRIM_REKOMENDASI' => 'rekomendasi',
            default => 'penilaian',
        };
        try {
            $d = $this->sif->detail($kode);
            $status = $d['status'] ?? 'tidak diketahui';

            return "Diagnosis: usulan {$kode} terbaca di SIF (status {$status}), tetapi alamat POST /{$kode}/{$alamat} tidak ditemukan. "
                .'Endpoint kirim belum dipasang/diaktifkan di server SIF untuk client ini; mohon Dit. PSI memeriksanya.';
        } catch (SifException $e) {
            if ($e->getCode() === 404) {
                try {
                    UsulanPsi::where('psi_id', $kode)->update(['status_sif' => 'tidak_terlihat']);
                } catch (Throwable $e) {
                    report($e); // penanda hanya bantuan tampilan; diagnosis tetap dikembalikan
                }

                return "Diagnosis: usulan {$kode} juga tidak dapat dibaca (GET /{$kode} = 404), jadi usulan ini tidak lagi terlihat oleh PMO di SIF. "
                    .'Menurut ERD SIF, usulan berstatus revision_needed (dikembalikan untuk revisi), approved, atau rejected tidak tampil di API; '
                    ."kemungkinan lain usulan belum/tidak lagi diteruskan staf Bappenas ke PMO. Mohon Dit. PSI memeriksa status usulan {$kode}";
            }

            return 'Diagnosis lanjutan gagal: '.$e->getMessage();
        } catch (Throwable $e) {
            return 'Diagnosis lanjutan gagal: '.$e->getMessage();
        }
    }
}
