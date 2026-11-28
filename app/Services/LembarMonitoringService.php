<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;
use Throwable;

/**
 * Impor "Lembar Monitoring Penilaian Proyek PSN" (Excel tim perencanaan) ke usulan_psn + usulan_monitoring.
 * Docs: docs/lembar-monitoring.md. Baris dicocokkan ulang lewat kunci_lembar (kelompok + nama), lalu nama
 * dengan usulan yang sudah ada (PSI/legacy) agar tidak ganda. Nilai yang tidak terpetakan dilaporkan.
 */
class LembarMonitoringService
{
    /** Kolom lembar (nomor kolom 1-based) -> kunci. */
    public const KOLOM = [
        1 => 'no', 2 => 'pengusul', 3 => 'jenis', 4 => 'nama', 5 => 'klaster', 6 => 'pkpn', 7 => 'lokasi', 8 => 'capex', 9 => 'kluster',
        10 => 'sumber', 11 => 'catatan_psi', 12 => 'tanpa_judul_l', 13 => 'target_2029', 14 => 'status_usulan', 15 => 'surat', 16 => 'formulir',
        17 => 'kajian', 18 => 'dok_lain', 19 => 'kloter', 20 => 'status_pleno', 21 => 'pic', 22 => 'form_penilaian', 23 => 'ringkasan', 24 => 'ppt',
        25 => 'ku', 26 => 'kp', 27 => 'kk', 28 => 'kt', 29 => 'mca', 30 => 'status_mca', 31 => 'catatan_penilaian', 32 => 'rekomendasi',
        33 => 'surat_deputi', 34 => 'surat_menteri', 35 => 'rkp', 36 => 'kunjungan', 37 => 'kunjungan_waktu', 38 => 'kunjungan_pic',
    ];

    protected array $peringatan = [];

    /** @return array{sheet:string, baris: array<int, array>} baris: ['baris_excel', 'kelompok', ...KOLOM] */
    public function baca(string $path): array
    {
        try {
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            $buku = $reader->load($path);
        } catch (Throwable $e) {
            throw new RuntimeException('Berkas tidak dapat dibaca sebagai Excel (.xlsx): '.$e->getMessage());
        }
        $cfg = config('psn_dashboard.lembar_monitoring');
        $ws = $buku->getSheetByName($cfg['sheet']);
        foreach ($ws ? [] : $buku->getWorksheetIterator() as $kandidat) {
            if (str_contains(mb_strtoupper((string) $kandidat->getCell('A1')->getValue()), 'LEMBAR MONITORING')) {
                $ws = $kandidat;
                break;
            }
        }
        if (! $ws) {
            throw new RuntimeException("Sheet \"{$cfg['sheet']}\" tidak ditemukan.");
        }

        $baris = [];
        $kelompok = null;
        $maks = $ws->getHighestDataRow();
        for ($r = 1; $r <= $maks; $r++) {
            $sel = [];
            foreach (self::KOLOM as $c => $k) {
                $v = $ws->getCell([$c, $r])->getValue();
                $sel[$k] = is_string($v) ? trim(str_replace(["\u{202f}", "\u{a0}"], ' ', $v)) : $v;
            }
            $a = trim((string) $sel['no']);
            if (preg_match('/^([A-Z])\.\s+\S/u', $a, $m)) {
                $kelompok = $cfg['kelompok'][$m[1]] ?? null; // judul bagian "A. KLUSTER PROYEK USULAN BARU"

                continue;
            }
            if ($kelompok && ctype_digit($a) && filled($sel['nama'])) {
                $baris[] = ['baris_excel' => $r, 'kelompok' => $kelompok] + $sel;
            }
        }
        if (! $baris) {
            throw new RuntimeException('Tidak ada baris usulan yang terbaca (kolom A = nomor, kolom D = nama proyek).');
        }
        // Isian "sama seperti 65" = salin sel kolom yang sama dari baris Excel 65.
        $perBaris = collect($baris)->keyBy('baris_excel');
        foreach ($baris as $i => $b) {
            foreach ($b as $k => $v) {
                if (is_string($v) && preg_match('/^sama\s+(seperti|dengan)\s+(no\.?\s*)?(\d+)$/i', $v, $m)) {
                    $baris[$i][$k] = $perBaris[(int) $m[3]][$k] ?? $v;
                }
            }
        }

        return ['sheet' => $ws->getTitle(), 'baris' => $baris];
    }

    /**
     * Terapkan baris lembar. $hapusContoh: buang data contoh (usulan "CONTOH …" beserta pleno CONTOH) dan usulan lama
     * psn_2027 (legacy) yang tidak ada di lembar. $uji: hitung saja, tidak disimpan.
     *
     * @return array{baris:int, dibuat:int, diperbarui:int, digabung:int, dihapus_contoh:int, dihapus_legacy:int, peringatan:string[]}
     */
    public function terapkan(array $bacaan, ?User $u, bool $hapusContoh = true, bool $uji = false): array
    {
        $this->peringatan = [];
        $hasil = ['baris' => count($bacaan['baris']), 'dibuat' => 0, 'diperbarui' => 0, 'digabung' => 0, 'dihapus_contoh' => 0, 'dihapus_legacy' => 0];
        $tahun = config('psn_dashboard.lembar_monitoring.tahun_rkp');

        DB::beginTransaction();
        try {
            $dipakai = [];
            $kunciTerlihat = [];
            foreach ($bacaan['baris'] as $b) {
                $kunci = $this->kunci($b, $kunciTerlihat);
                $m = DB::table('usulan_monitoring')->where('kunci_lembar', $kunci)->first();
                $usulanId = $m?->usulan_id;
                $usulan = $usulanId ? DB::table('usulan_psn')->where('id', $usulanId)->first() : null;
                if (! $usulan) {
                    $usulan = $this->cocokkan($b['nama'], $tahun, $dipakai);
                    $usulan && $hasil['digabung']++;
                }
                $dariPsi = $usulan && DB::table('usulan_psi')->where('usulan_id', $usulan->id)->exists();
                $isi = $this->isiUsulan($b, $tahun, $usulan, $dariPsi);
                if ($usulan) {
                    DB::table('usulan_psn')->where('id', $usulan->id)->update($isi + ['updated_by' => $u?->id, 'updated_at' => now()]);
                    $id = $usulan->id;
                    $hasil['diperbarui'] += $m ? 1 : 0;
                } else {
                    $id = DB::table('usulan_psn')->insertGetId($isi + ['created_by' => $u?->id, 'created_at' => now(), 'updated_at' => now()]);
                    $hasil['dibuat']++;
                }
                $dipakai[$id] = true;
                $this->lokasi($id, $b, $dariPsi);
                $mon = $this->isiMonitoring($b, $kunci);
                DB::table('usulan_monitoring')->updateOrInsert(['usulan_id' => $id], $mon + ['updated_by' => $u?->id, 'updated_at' => now(), 'deleted_at' => null]
                    + ($m ? [] : ['created_by' => $u?->id, 'created_at' => now()]));
            }

            if ($hapusContoh) {
                $contoh = DB::table('usulan_psn')->where('nama', 'like', 'CONTOH%')->pluck('id');
                $hasil['dihapus_contoh'] = $contoh->count();
                DB::table('usulan_psn')->whereIn('id', $contoh)->delete();
                DB::table('pleno')->where('nama', 'like', 'CONTOH%')->delete();
                $legacy = DB::table('usulan_psn')->whereNotNull('legacy_id')->whereNotIn('id', array_keys($dipakai))->pluck('id');
                $hasil['dihapus_legacy'] = $legacy->count();
                DB::table('usulan_psn')->whereIn('id', $legacy)->delete();
            }

            if ($uji) {
                DB::rollBack();
            } else {
                AuditLog::create(['user_id' => $u?->id, 'user_label' => $u?->username ?? 'console', 'tabel' => 'usulan_monitoring', 'aksi' => 'CREATE',
                    'sumber' => 'APLIKASI', 'nilai_baru' => ['impor_lembar_monitoring' => $hasil]]);
                DB::commit();
            }
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return $hasil + ['peringatan' => $this->peringatan];
    }

    // ------------------------------------------------------------------ pemetaan

    protected function isiUsulan(array $b, int $tahun, ?object $ada, bool $dariPsi): array
    {
        $cfg = config('psn_dashboard.lembar_monitoring');
        $klaster = $this->klaster($b['klaster'], $b);
        $capex = $this->rupiahMiliar($b['capex'], $b);
        $jenis = $cfg['jenis_pengusul'][mb_strtolower(trim((string) $b['jenis']))] ?? null;
        $jenis || ! filled($b['jenis']) || $this->catat($b, "jenis pengusul \"{$b['jenis']}\" tidak dikenal");
        $selesai = $this->status($b['status_mca'], ['selesai' => 'SELESAI']) === 'SELESAI';

        $isi = [
            'tahun_rkp' => $tahun,
            'klaster_id' => $klaster,
            'jenis_pengusul' => $jenis,
            'is_infrastruktur' => (bool) preg_match($cfg['pola_infrastruktur'], (string) $b['klaster']),
            'nilai_investasi_rp' => $capex,
            'legacy_id' => null,
        ];
        if (! $ada || ! $dariPsi) {
            // Usulan dari PSI: nama & pengusul tetap mengikuti PSI; usulan lain mengikuti lembar.
            $isi += ['nama' => $b['nama'], 'pengusul_teks' => Str::limit((string) $b['pengusul'], 250, '') ?: null];
        }
        if (! $ada) {
            $isi['status'] = $selesai ? 'DINILAI' : 'DIAJUKAN';
        } elseif ($selesai && $ada->status === 'DIAJUKAN') {
            $isi['status'] = 'DINILAI';
        }
        if ($ada && $dariPsi) {
            // Jangan menimpa isian PSI yang sudah ada dengan kosong.
            $isi = array_filter($isi, fn ($v, $k) => $v !== null || $k === 'legacy_id', ARRAY_FILTER_USE_BOTH);
        }

        return $isi;
    }

    protected function isiMonitoring(array $b, string $kunci): array
    {
        [$pkpnId, $pkpnTeks] = $this->pkpn($b['pkpn'], $b);
        $ku = mb_strtolower(trim((string) $b['ku']));

        return [
            'kunci_lembar' => $kunci,
            'kelompok' => $b['kelompok'],
            'no_urut' => ctype_digit((string) $b['no']) ? (int) $b['no'] : null,
            'status_usulan' => $this->teks($b['status_usulan'], 50),
            'klaster_pkpn_id' => $pkpnId,
            'klaster_pkpn_teks' => $pkpnTeks,
            'lokasi_teks' => $this->teks($b['lokasi'], 255),
            'nilai_capex_teks' => $this->teks($b['capex'], 255),
            'kluster' => $this->teks($b['kluster'], 255),
            'sumber_data' => $this->teks($b['sumber']),
            'catatan_psi' => $this->teks($b['catatan_psi']),
            'target_2029' => $this->teks($b['target_2029'], 100),
            'ada_surat_pengusulan' => $this->ya($b['surat']),
            'ada_formulir_pengusulan' => $this->ya($b['formulir']),
            'dokumen_kajian' => $this->teks($b['kajian'], 255),
            'dokumen_lainnya' => $this->teks($b['dok_lain']),
            'kloter' => $this->teks($b['kloter'], 30),
            'status_pleno' => $this->status($b['status_pleno'], ['sudah pleno' => 'SUDAH_PLENO', 'pendalaman' => 'PENDALAMAN'], $b, 'status pleno'),
            'pic_penilai' => $this->teks($b['pic'], 100),
            'ada_form_penilaian' => $this->ya($b['form_penilaian']),
            'ada_ringkasan_penilaian' => $this->ya($b['ringkasan']),
            'ada_ppt' => $this->ya($b['ppt']),
            'kriteria_utama' => match (true) {
                in_array($ku, ['yes', 'ya', 'lulus'], true) => 'LULUS', in_array($ku, ['fail', 'gagal', 'tidak'], true) => 'GAGAL', default => null
            },
            'kriteria_utama_teks' => $this->teks($b['ku'], 100),
            'kriteria_pendukung_persen' => $this->persen($b['kp'], $b, 'kriteria pendukung'),
            'kriteria_kesiapan_persen' => $this->persen($b['kk'], $b, 'kriteria kesiapan'),
            'kriteria_tambahan_persen' => $this->persen($b['kt'], $b, 'kriteria tambahan'),
            'nilai_mca_persen' => $this->persen($b['mca'], $b, 'nilai MCA'),
            'status_mca' => $this->status($b['status_mca'], ['selesai' => 'SELESAI', 'belum mulai' => 'BELUM_MULAI'], $b, 'status MCA'),
            'catatan_penilaian' => $this->teks($b['catatan_penilaian']),
            'rekomendasi' => $this->teks($b['rekomendasi']),
            'surat_deputi' => $this->ya($b['surat_deputi']),
            'surat_menteri' => $this->ya($b['surat_menteri']),
            'masuk_rkp' => $this->ya($b['rkp']),
            'kunjungan_lapangan' => $this->ya($b['kunjungan']),
            'kunjungan_waktu' => $this->teks($b['kunjungan_waktu'], 100),
            'kunjungan_pic' => $this->teks($b['kunjungan_pic'], 100),
            'data_asli' => json_encode(collect($b)->except(['baris_excel'])->map(fn ($v) => $v === null ? null : (string) $v)->all(), JSON_UNESCAPED_UNICODE),
        ];
    }

    /** Usulan yang sudah ada dengan nama sama (huruf & angka saja), atau salah satunya memuat yang lain (>= 15 karakter). */
    protected function cocokkan(string $nama, int $tahun, array $dipakai): ?object
    {
        $n = $this->ringkas($nama);
        $calon = DB::table('usulan_psn as u')->leftJoin('usulan_monitoring as m', 'm.usulan_id', '=', 'u.id')
            ->whereNull('m.id')->whereNull('u.deleted_at')->where('u.tahun_rkp', $tahun)->where('u.nama', 'not like', 'CONTOH%')
            ->get(['u.*'])->reject(fn ($r) => isset($dipakai[$r->id]));
        $sama = $calon->first(fn ($r) => $this->ringkas($r->nama) === $n);
        if ($sama || mb_strlen($n) < 15) {
            return $sama;
        }

        return $calon->first(function ($r) use ($n) {
            $c = $this->ringkas($r->nama);

            return mb_strlen($c) >= 15 && (str_contains($n, $c) || str_contains($c, $n));
        });
    }

    protected function lokasi(int $usulanId, array $b, bool $dariPsi): void
    {
        $kode = $this->provinsi($b['lokasi'], $b);
        if (! $kode || ($dariPsi && DB::table('usulan_lokasi')->where('usulan_id', $usulanId)->exists())) {
            return;
        }
        DB::table('usulan_lokasi')->where('usulan_id', $usulanId)->delete();
        DB::table('usulan_lokasi')->insert(['usulan_id' => $usulanId, 'provinsi_kode' => $kode]);
    }

    protected function provinsi($teks, array $b): ?string
    {
        $t = mb_strtolower(trim((string) $teks));
        if ($t === '' || preg_match('/beberapa|nasional|lintas|seluruh/', $t)) {
            return null;
        }
        $alias = config('psn_dashboard.lembar_monitoring.alias_provinsi');
        $prov = $this->provinsiRef ??= DB::table('ref_wilayah')->where('level', 1)->pluck('kode', 'nama')->mapWithKeys(fn ($k, $n) => [mb_strtolower($n) => $k])->all();
        foreach ([$t, trim(preg_split('/\s+[—–-]\s+|,|\(/u', $t)[0])] as $c) {
            if ($k = $prov[$c] ?? $alias[$c] ?? null) {
                return $k;
            }
        }
        $this->catat($b, "lokasi \"{$teks}\" tidak dikenali sebagai provinsi");

        return null;
    }

    protected ?array $provinsiRef = null;

    protected function klaster($teks, array $b): ?int
    {
        if (! filled($teks)) {
            return null;
        }
        $ref = DB::table('ref_klaster')->pluck('id', 'nama')->mapWithKeys(fn ($id, $n) => [$this->ringkas($n) => $id]);
        $id = $ref[$this->ringkas($teks)] ?? null;
        $id || $this->catat($b, "klaster \"{$teks}\" tidak ada di referensi");

        return $id;
    }

    /** @return array{0:?int,1:?string} klaster PKPN pertama yang dikenali + teks lengkap */
    protected function pkpn($teks, array $b): array
    {
        $t = trim(str_replace('"', '', (string) $teks));
        if ($t === '') {
            return [null, null];
        }
        foreach (DB::table('ref_klaster_pkpn')->orderBy('id')->get(['id', 'nama']) as $r) {
            $awal = $this->ringkas(preg_split('/[,(]/', $r->nama)[0]);
            if (str_starts_with($this->ringkas($t), $awal) || str_starts_with($this->ringkas($t), $this->ringkas($r->nama))) {
                return [$r->id, mb_substr($t, 0, 255)];
            }
        }
        $this->catat($b, "klaster PKPN \"{$t}\" tidak ada di referensi");

        return [null, mb_substr($t, 0, 255)];
    }

    /** Nilai capex (Rp miliar) -> Rupiah penuh. "40,50" = 40,5; "6.590 (…)" = 6.590; teks lain (NA, Bervariasi) = null. */
    protected function rupiahMiliar($v, array $b): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_int($v) || is_float($v)) {
            return number_format((float) $v * 1e9, 2, '.', '');
        }
        // "a. 865,07 b. 895,63" = beberapa ruas dalam satu usulan: dijumlahkan.
        if (preg_match_all('/(?:^|\s)[a-z]\.\s*(\d[\d.,]*)/i', (string) $v, $ruas) >= 2) {
            $total = array_sum(array_map(fn ($x) => (float) str_replace(',', '.', str_replace('.', '', preg_replace('/,(?=\d{3}\b)/', '', $x))), $ruas[1]));
            $this->catat($b, "nilai capex \"{$v}\" berisi beberapa ruas; dijumlahkan menjadi ".number_format($total, 2, ',', '.').' miliar');

            return number_format($total * 1e9, 2, '.', '');
        }
        if (! preg_match('/\d[\d.,]*/', (string) $v, $m)) {
            $this->catat($b, "nilai capex \"{$v}\" bukan angka (disimpan sebagai teks)");

            return null;
        }
        $a = $m[0];
        $a = match (true) {
            (bool) preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $a) => str_replace(['.', ','], ['', '.'], $a),        // 6.590 / 1.234,5
            (bool) preg_match('/^\d{1,3}(,\d{3})+,\d{1,2}$/', $a) => preg_replace('/,(?=.*,)/', '', $a) === null ? $a
                : str_replace(',', '.', preg_replace('/,(?=.*,)/', '', $a)),                                          // 2,100,73 = 2.100,73
            default => str_replace(',', '.', $a),                                                                    // 40,50
        };
        if (! is_numeric($a)) {
            $this->catat($b, "nilai capex \"{$v}\" tidak terbaca");

            return null;
        }
        if (preg_match_all('/\d+(?:[.,]\d+)*/', (string) $v) > 1) {
            $this->catat($b, "nilai capex \"{$v}\" berisi lebih dari satu angka; dipakai angka pertama");
        }

        return number_format((float) $a * 1e9, 2, '.', '');
    }

    /** Persen 0–100 dari "33,33%", "19,67%%", "0.83" (pecahan), "55,83" (persen tanpa tanda). */
    protected function persen($v, array $b, string $label): ?float
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_int($v) || is_float($v)) {
            return round($v <= 1 ? $v * 100 : (float) $v, 2);
        }
        $t = trim((string) $v);
        if (! preg_match('/^-?\d+([.,]\d+)?\s*%*$/', $t)) {
            preg_match('/dinilai|belum|tidak/i', $t) || $this->catat($b, "{$label} \"{$t}\" bukan angka");

            return null;
        }
        $n = (float) str_replace(',', '.', rtrim($t, '% '));

        return round(! str_contains($t, '%') && $n <= 1 ? $n * 100 : $n, 2);
    }

    protected function status($v, array $peta, ?array $b = null, string $label = ''): ?string
    {
        $t = mb_strtolower(trim((string) $v));
        if ($t === '') {
            return null;
        }
        $s = $peta[$t] ?? null;
        $s || ! $b || $this->catat($b, "{$label} \"{$v}\" tidak dikenal");

        return $s;
    }

    protected function ya($v): bool
    {
        return $v === true || in_array(mb_strtolower(trim((string) $v)), ['true', 'ya', 'yes', '1', 'v', '✓'], true);
    }

    protected function teks($v, ?int $maks = null): ?string
    {
        $t = trim((string) $v);

        return $t === '' ? null : ($maks ? mb_substr($t, 0, $maks) : $t);
    }

    protected function ringkas(?string $s): string
    {
        return preg_replace('/[^a-z0-9]/', '', Str::ascii(mb_strtolower((string) $s)));
    }

    /** kelompok + nama ringkas, ditambah urutan bila nama yang sama muncul lagi di kelompok yang sama. */
    protected function kunci(array $b, array &$terlihat): string
    {
        $dasar = $b['kelompok'].'|'.$this->ringkas($b['nama']);
        $terlihat[$dasar] = ($terlihat[$dasar] ?? 0) + 1;

        return hash('sha256', $dasar.($terlihat[$dasar] > 1 ? '|'.$terlihat[$dasar] : ''));
    }

    protected function catat(array $b, string $pesan): void
    {
        $this->peringatan[] = "Baris {$b['baris_excel']} (".Str::limit(preg_replace('/\s+/', ' ', $b['nama']), 80)."): {$pesan}";
    }
}
