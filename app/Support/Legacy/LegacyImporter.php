<?php

namespace App\Support\Legacy;

use App\Support\Referensi\ReferensiImporter;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * ETL dari basis data SIRENDA PSN lama (koneksi `legacy`) ke skema v2.
 *
 * Prinsip:
 * - Hanya membaca dari `legacy`; tidak pernah menulis ke sana.
 * - Setiap baris inti menyimpan jejak asal (legacy_id / legacy_ref) agar
 *   impor dapat diulang (--fresh) dan ditelusuri.
 * - Kolom melebar per tahun/bulan diubah menjadi baris per periode.
 * - Data yang tidak dapat dipetakan tidak dibuang diam-diam: dicatat di laporan.
 */
class LegacyImporter
{
    public const LANGKAH = ['referensi', 'pengguna', 'psn', 'kinerja', 'kegiatan', 'risiko', 'monev', 'usulan', 'riwayat'];

    /** Tabel data (bukan referensi) yang dikosongkan oleh --fresh, urutan anak dulu. */
    public const TABEL_DATA = [
        'snapshot_critical_path', 'snapshot_kelengkapan', 'snapshot_risiko', 'snapshot_kegiatan', 'snapshot_psn', 'pengisian_psn_riwayat', 'pengisian_psn',
        'audit_log', 'login_log', 'penilaian_skor', 'penilaian', 'usulan_lokasi', 'usulan_psn',
        'monev_evaluasi', 'monev_dokumentasi', 'monev_regulasi', 'monev_risiko', 'monev_anggaran', 'monev_capaian', 'monev_kelembagaan', 'monev',
        'isu', 'regulasi_target_tahun', 'regulasi', 'risiko_pemantauan', 'risiko_perlakuan', 'risiko_tahun_perlakuan', 'risiko',
        'kegiatan_jadwal', 'kegiatan_target', 'kegiatan', 'trisula_target', 'trisula', 'penerima_manfaat_target', 'penerima_manfaat', 'indikator_target', 'indikator',
        'psn_stakeholder', 'psn_dokumen', 'psn_evaluasi_status', 'psn_fasilitas', 'psn_dukungan', 'psn_target_tahunan', 'psn_profil_item',
        'psn_sdgs', 'psn_sumber_dana', 'psn_lokasi', 'psn_unit_pengampu', 'psn_kelembagaan', 'psn',
    ];

    /** Tabel di TABEL_DATA yang tidak di-truncate oleh kosongkan() (dibersihkan selektif). */
    // pengisian_psn(_riwayat): alur pengajuan/verifikasi milik dashboard; isian angkanya dipulihkan dari peks3_keluar.
    public const TABEL_DIPERTAHANKAN = ['audit_log', 'penilaian_skor', 'penilaian', 'usulan_lokasi', 'usulan_psn', 'pengisian_psn_riwayat', 'pengisian_psn'];

    protected Connection $legacy;

    /** @var array<int,int> legacy psn.id -> psn.id v2 dari impor sebelumnya (diisi kosongkan()). */
    protected array $idPsnTetap = [];

    /**
     * Data milik dashboard pada tabel yang diimpor ulang (diisi kosongkan(), dipakai pulihkanMilikDashboard()):
     * 'isu' = baris isu lama (id lama => baris), 'opIsu' = id isu lama => id operasi ISU_BARU peks3_keluar.
     */
    protected array $milikDashboard = ['isu' => [], 'opIsu' => []];

    /** Kolom isu yang hanya diisi di dashboard (debottlenecking) dan tidak dikirim balik ke PEKS3. */
    public const KOLOM_ISU_DASHBOARD = ['akar_masalah', 'dampak', 'rekomendasi', 'penyelesaian', 'pic_unit_kerja_id'];

    /** Tabel yang menautkan ke isu.id dan dipetakan ulang setelah isu diimpor ulang. */
    public const TAUTAN_ISU = ['isu_tindak_lanjut', 'kunjungan_lapangan', 'psn_dokumen'];

    /** @var array<string, array<string,int>> peta kode -> id per tabel referensi */
    protected array $ref = [];

    /** @var array<string, array<int,int>> peta legacy id -> id baru per entitas */
    protected array $peta = [];

    /** @var array<string,int> */
    protected array $userId = [];

    /** Kolom FLOAT per tabel lama (cache per instans). */
    protected array $kolomFloat = [];

    protected array $laporan = ['jumlah' => [], 'peringatan' => []];

    protected ?\Closure $log = null;

    public function __construct(protected ReferensiImporter $referensi)
    {
        $this->legacy = DB::connection('legacy');
    }

    public function onLog(\Closure $log): static
    {
        $this->log = $log;

        return $this;
    }

    /**
     * Kosongkan data hasil impor sebelum impor ulang. Data yang lahir di v2 dipertahankan:
     * usulan dari aplikasi PSI/input manual beserta penilaian, pleno, dan rekomendasinya;
     * akun pengguna (kata sandi & peran yang sudah diatur di v2); dan jejak audit aksi aplikasi
     * di luar tabel data PSN.
     */
    public function kosongkan(bool $transaksional = false, bool $pertahankanUsulan = false): void
    {
        // ID PSN dipertahankan antar-impor agar tautan /proyek/{id} tidak berubah (lihat langkahPsn).
        $this->idPsnTetap = DB::table('psn')->whereNotNull('legacy_id')->pluck('id', 'legacy_id')->map(fn ($id) => (int) $id)->all();

        if (! $pertahankanUsulan) {
            // Usulan hasil impor (psn_2027): hapus dengan FK aktif agar penilaian/pleno terkait ikut terhapus (cascade).
            DB::table('usulan_psn')->whereNotNull('legacy_id')->delete();
        }
        // Jejak aksi aplikasi pada isu & dokumen (debottlenecking, unggahan) dipertahankan; record_id isu dipetakan ulang.
        DB::table('audit_log')->where(fn ($q) => $q->where('sumber', 'IMPOR_LEGACY')
            ->orWhereIn('tabel', array_diff(self::TABEL_DATA, self::TABEL_DIPERTAHANKAN, ['isu', 'psn_dokumen'])))->delete();

        // Isu diimpor ulang dengan id baru: simpan baris lama agar isian debottlenecking, isu buatan dashboard,
        // dan tautan (aksi tindak lanjut, kunjungan lapangan, bukti dokumen) dapat dipulihkan.
        $this->milikDashboard = [
            'isu' => DB::table('isu')->orderBy('id')->get()->mapWithKeys(fn ($r) => [(int) $r->id => (array) $r])->all(),
            'opIsu' => Schema::hasTable('peks3_keluar')
                ? DB::table('peks3_keluar')->where('jenis', 'ISU_BARU')->whereNotNull('v2_id')->pluck('id', 'v2_id')->map(fn ($v) => (int) $v)->all()
                : [],
        ];

        // Mode transaksional (sinkron PEKS3): DELETE alih-alih TRUNCATE (TRUNCATE memicu commit implisit),
        // sehingga pembaca tetap melihat data lama sampai seluruh impor & snapshot selesai di-commit.
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        foreach (array_diff(self::TABEL_DATA, self::TABEL_DIPERTAHANKAN) as $tabel) {
            if ($tabel === 'psn_dokumen') {
                // Hanya dokumen hasil impor (tanpa jenis); unggahan dashboard (berjenis) dipertahankan.
                DB::table($tabel)->whereNull('jenis')->delete();

                continue;
            }
            $transaksional ? DB::table($tabel)->delete() : DB::table($tabel)->truncate();
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    /**
     * Setelah impor ulang (dan pemulihan isian Pengisian oleh Peks3KeluarService::pulihkan()):
     *  - isu hasil impor dicocokkan lewat legacy_id, isu baru dari menu Pengisian lewat operasi ISU_BARU;
     *  - isu yang lahir di dashboard (mis. dari temuan kunjungan lapangan) dimasukkan kembali, dengan id lama bila masih bebas;
     *  - kolom debottlenecking dipulihkan bila hasil impor mengosongkannya;
     *  - tautan isu_id di aksi tindak lanjut, kunjungan lapangan, bukti dokumen, dan jejak audit dipetakan ke id baru.
     * Isu yang sudah dihapus di PEKS3 tidak dipulihkan; tautannya di kunjungan & dokumen dikosongkan.
     *
     * @return array{dipetakan:int, dibuat_ulang:int, hilang:int}
     */
    public function pulihkanMilikDashboard(): array
    {
        $hasil = ['dipetakan' => 0, 'dibuat_ulang' => 0, 'hilang' => 0];
        $peta = [];
        $hilang = [];
        foreach ($this->milikDashboard['isu'] as $lama => $baris) {
            $baru = null;
            if ($baris['legacy_id'] !== null) {
                $baru = DB::table('isu')->where('legacy_id', $baris['legacy_id'])->value('id');
            } elseif ($op = $this->milikDashboard['opIsu'][$lama] ?? null) {
                $v2 = DB::table('peks3_keluar')->where('id', $op)->value('v2_id');
                $baru = $v2 && DB::table('isu')->where('id', $v2)->exists() ? $v2 : null;
            } elseif (DB::table('psn')->where('id', $baris['psn_id'])->exists()) {
                // Isu buatan dashboard yang tidak dikirim ke PEKS3: masukkan kembali utuh.
                $baru = DB::table('isu')->where('id', $lama)->exists()
                    ? DB::table('isu')->insertGetId(array_diff_key($baris, ['id' => 1]))
                    : DB::table('isu')->insertGetId($baris);
                $hasil['dibuat_ulang']++;
            }
            if (! $baru) {
                $hilang[] = $lama;

                continue;
            }
            $baru = (int) $baru;
            $isi = array_filter(array_intersect_key($baris, array_flip(self::KOLOM_ISU_DASHBOARD)), fn ($v) => $v !== null);
            $kini = (array) DB::table('isu')->where('id', $baru)->first(self::KOLOM_ISU_DASHBOARD);
            $isi = array_filter($isi, fn ($v, $k) => $kini[$k] === null, ARRAY_FILTER_USE_BOTH);
            $isi && DB::table('isu')->where('id', $baru)->update($isi);
            if ($baru !== $lama) {
                $peta[$lama] = $baru;
            }
            $hasil['dipetakan']++;
        }

        // Satu UPDATE ... CASE per tabel (tanpa dipecah): setiap baris dibaca dari nilai lamanya, sehingga id lama
        // & baru yang bertukar tempat tidak saling menimpa.
        if ($peta) {
            $kasus = 'CASE '.implode(' ', array_map(fn ($l, $b) => 'WHEN '.(int) $l.' THEN '.(int) $b, array_keys($peta), $peta)).' END';
            $ids = array_keys($peta);
            foreach (self::TAUTAN_ISU as $tabel) {
                DB::table($tabel)->whereIn('isu_id', $ids)->update(['isu_id' => DB::raw(str_replace('CASE ', 'CASE isu_id ', $kasus))]);
            }
            DB::table('audit_log')->where('tabel', 'isu')->whereIn('record_id', $ids)->update(['record_id' => DB::raw(str_replace('CASE ', 'CASE record_id ', $kasus))]);
        }
        if ($hilang) {
            DB::table('kunjungan_lapangan')->whereIn('isu_id', $hilang)->update(['isu_id' => null]);
            DB::table('psn_dokumen')->whereIn('isu_id', $hilang)->update(['isu_id' => null]);
            $this->peringatan('isu', count($hilang).' isu dashboard tidak ditemukan lagi di PEKS3; tautan kunjungan/dokumen dikosongkan, aksi tindak lanjutnya tidak tampil.');
        }
        $hasil['hilang'] = count($hilang);
        $this->milikDashboard = ['isu' => [], 'opIsu' => []];

        return $hasil;
    }

    /** @param string[] $langkah */
    public function jalankan(array $langkah = self::LANGKAH): array
    {
        foreach (self::LANGKAH as $l) {
            if (! in_array($l, $langkah, true)) {
                // Langkah berikutnya tetap butuh peta id dari langkah yang dilewati.
                $this->muatPetaTersimpan($l);

                continue;
            }
            $this->info("== {$l}");
            DB::transaction(fn () => $this->{'langkah'.Str::studly($l)}());
        }

        return $this->laporan;
    }

    // ------------------------------------------------------------------ langkah

    protected function langkahReferensi(): void
    {
        $data = [];
        foreach ($this->tabel('master')->get() as $r) {
            $tipe = $r->tipe_tabel === 'KABP1' ? 'KABP' : trim($r->tipe_tabel);
            $data[$tipe][trim($r->kode_tabel)] = ['kode' => trim($r->kode_tabel), 'nama' => $this->teks($r->keterangan) ?? '-'];
        }
        $data = array_map('array_values', $data);
        $data['PETA'] = $this->tabel('peta')->get()->map(fn ($r) => ['kode' => trim($r->code), 'hc_key' => $r->{'hc-key'}])->all();

        // Kriteria penilaian tetap dari berkas seeder (sudah dikodekan KU/KP/KK).
        $json = json_decode(file_get_contents(database_path('seeders/data/referensi.json')), true);
        $data['KRITERIA'] = $json['KRITERIA'] ?? [];
        $data['KOORDINAT_PROVINSI'] = $json['KOORDINAT_PROVINSI'] ?? [];

        foreach ($this->referensi->import($data) as $tabel => $n) {
            $this->hitung($tabel, $n);
        }
    }

    protected function langkahPengguna(): void
    {
        $peran = [
            'administrator' => 'Super Admin',
            'monev' => 'Tim Koordinasi/PMO',
            'user' => 'Direktorat Sektor',
            'kementerian' => 'Operator K/L',
        ];
        $dilihat = [];
        $emailDipakai = DB::table('users')->pluck('email')->map(fn ($e) => Str::lower($e))->flip()->all();

        foreach ($this->tabel('users')->orderBy('username')->get() as $u) {
            $username = Str::lower(trim($u->username));
            if ($username === '' || isset($dilihat[$username])) {
                $this->peringatan('pengguna', "username kosong/duplikat dilewati: {$u->username}");

                continue;
            }
            $dilihat[$username] = true;
            // Akun yang sudah ada (impor sebelumnya) dipertahankan: kata sandi & peran yang diatur di v2 tidak ditimpa.
            if (DB::table('users')->where('username', $username)->exists()) {
                $this->hitung('users_sudah_ada');

                continue;
            }
            $email = Str::lower(trim((string) $u->email));
            if ($email === '' || isset($emailDipakai[$email])) {
                $email = Str::slug($username, '.').'@pengguna-lama.invalid';
            }
            $emailDipakai[$email] = true;

            $id = DB::table('users')->insertGetId([
                'username' => $username,
                'name' => $this->teks($u->nama_pengguna) ?? $username,
                'email' => $email,
                // Hash kata sandi lama tidak dibawa: semua pengguna wajib reset.
                'password' => Hash::make(Str::random(40)),
                'wajib_ganti_password' => true,
                'unit_kerja_id' => $this->kode('ref_unit_kerja', $u->akses),
                'is_active' => $u->status === 'A',
                'last_login_at' => $this->waktu($u->last_login),
                'jumlah_login' => (int) $u->logins,
                'legacy_grup' => $u->grup,
                'legacy_akses' => $u->akses,
                'created_at' => $this->waktu($u->created_at) ?? now(),
                'updated_at' => now(),
            ]);

            if (isset($peran[$u->grup])) {
                $roleId = DB::table('roles')->where('name', $peran[$u->grup])->value('id');
                $roleId && DB::table('model_has_roles')->insert(['role_id' => $roleId, 'model_type' => 'App\\Models\\User', 'model_id' => $id]);
            } else {
                $this->peringatan('pengguna', "grup tidak dikenal untuk {$username}: {$u->grup}");
            }
            $this->hitung('users');
        }
        $this->muatPengguna();
    }

    protected function langkahPsn(): void
    {
        $this->muatRef();
        $min = config('psn_dashboard.investasi.min_rp');
        $max = config('psn_dashboard.investasi.max_rp');

        // ID eksplisit: PSN lama memakai ID sebelumnya, PSN baru melanjutkan setelah ID terbesar.
        $idBerikut = max([0, ...array_values($this->idPsnTetap), (int) DB::table('psn')->max('id')]) + 1;
        foreach ($this->tabel('psn')->orderBy('id')->get() as $p) {
            $nilai = $this->rupiah($p->nilai_investasi);
            $anomali = $nilai !== null && $nilai > 0 && ($nilai < $min || $nilai > $max);
            if ($anomali) {
                $this->peringatan('investasi_anomali', "psn#{$p->id} {$this->potong($p->proyek_psn)}: Rp".number_format((float) $nilai, 0, ',', '.'));
            }

            $id = DB::table('psn')->insertGetId([
                'id' => $this->idPsnTetap[(int) $p->id] ?? $idBerikut++,
                'legacy_id' => $p->id,
                'uuid' => $p->uuid ?: (string) Str::uuid(),
                'kode_psn' => $this->teks($p->kode_psn),
                'kode_krisna' => $this->teks($p->kode_krisna),
                'kode_rkp' => $this->teks($p->kode_rkp),
                'kode_sub' => $this->teks($p->kode_sub),
                'rkp_tahun' => $this->tahun($p->rkp),
                'kategori_rkp_id' => $this->refKode('KTGR', $p->kategori_rkp),
                'program_id' => $this->kode('ref_program', $p->program_psn, 'program psn#'.$p->id),
                'klaster_id' => $this->kode('ref_klaster', $this->klasterPsn($p), 'klaster psn#'.$p->id),
                'sub_klaster_id' => $this->kode('ref_sub_klaster', $p->sub_klaster, 'sub_klaster psn#'.$p->id),
                'klaster_pkpn_id' => $this->kode('ref_klaster_pkpn', $p->klaster_pkpn, 'klaster_pkpn psn#'.$p->id),
                'nama' => $this->teks($p->proyek_psn) ?? '(tanpa nama)',
                'sub_proyek' => $this->teks($p->sub_proyek),
                'deskripsi' => $this->teks($p->deskripsi),
                'output' => $this->teks($p->output),
                'dampak' => $this->teks($p->dampak),
                'dasar_penetapan' => $this->teks($p->dasar_penetapan),
                'kpu' => $this->teks($p->kpu),
                'status_psn_id' => $this->kode('ref_status_psn', $p->status_psn, 'status_psn psn#'.$p->id),
                'ket_status' => $this->potong($p->ket_status, 255),
                'ketersediaan_info_id' => $this->refKode('SKIF', $p->status),
                'tahun_selesai' => $this->tahun($p->tahun_selesai),
                'ket_tahun_selesai' => $this->potong($p->ket_tahun, 255),
                'tahun_terbit' => $this->tahun($p->tahun_terbit ?? null),
                'rencana_investasi_rp' => $this->rupiah($p->rencana_investasi),
                'nilai_investasi_rp' => $nilai,
                'investasi_anomali' => $anomali,
                'sumber_input' => $p->sumber,
                'pic_nama' => $this->potong($p->pic, 255),
                'catatan' => $this->potong($p->catatan, 500),
                'file_kerangka' => $this->teks($p->file_kerangka),
                'file_gambar' => $this->teks($p->file_gambar),
                'file_visualisasi' => $this->teks($p->file_visualisasi),
            ] + $this->jejak($p));
            $this->peta['psn'][$p->id] = $id;
            $this->hitung('psn');

            $this->kelembagaanPsn($id, $p);
            $this->sumberDanaDariKolom($id, $p);
        }

        // psn_penanggung_jawab (kode PJWB) -- tambahan di luar kolom psn.penanggung_jawab.
        foreach ($this->tabel('psn_penanggung_jawab')->whereNull('deleted_at')->get() as $r) {
            if (! $psn = $this->psnId($r->psn_id, 'psn_penanggung_jawab')) {
                continue;
            }
            $pj = $this->kode('ref_penanggung_jawab', $r->penanggung_jawab, 'psn_penanggung_jawab');
            $ada = DB::table('psn_kelembagaan')->where(['psn_id' => $psn, 'peran' => 'PENANGGUNG_JAWAB', 'penanggung_jawab_id' => $pj])->exists();
            if ($pj && ! $ada) {
                DB::table('psn_kelembagaan')->insert(['psn_id' => $psn, 'peran' => 'PENANGGUNG_JAWAB', 'penanggung_jawab_id' => $pj,
                    'urutan' => 1 + DB::table('psn_kelembagaan')->where(['psn_id' => $psn, 'peran' => 'PENANGGUNG_JAWAB'])->count()] + $this->jejak($r, false));
                $this->hitung('psn_kelembagaan');
            }
        }

        foreach ($this->tabel('unit_pengampu')->whereNull('deleted_at')->get() as $r) {
            $psn = $this->psnId($r->psn_id, 'unit_pengampu');
            $unit = $this->kode('ref_unit_kerja', $r->unit, 'unit_pengampu');
            if ($psn && $unit) {
                DB::table('psn_unit_pengampu')->insertOrIgnore(['psn_id' => $psn, 'unit_kerja_id' => $unit, 'keterangan' => $this->potong($r->keterangan, 255)] + $this->jejak($r, false));
                $this->hitung('psn_unit_pengampu');
            }
        }

        foreach ($this->tabel('lokasi_psn')->orderBy('id')->get() as $r) {
            if (! $psn = $this->psnId($r->psn_id, 'lokasi_psn')) {
                continue;
            }
            $prov = trim((string) $r->provinsi);
            if (! isset($this->ref['ref_wilayah'][$prov])) {
                $this->peringatan('lokasi', "lokasi#{$r->id}: kode provinsi tidak dikenal '{$prov}'");

                continue;
            }
            $kab = trim((string) $r->kabupaten);
            if ($kab !== '' && ! isset($this->ref['ref_wilayah'][$kab])) {
                $this->peringatan('lokasi', "lokasi#{$r->id}: kode kabupaten tidak dikenal '{$kab}'");
                $kab = '';
            }
            DB::table('psn_lokasi')->insert(['psn_id' => $psn, 'provinsi_kode' => $prov, 'kabupaten_kode' => $kab ?: null,
                'keterangan' => $this->potong($r->keterangan, 255)] + $this->jejak($r));
            $this->hitung('psn_lokasi');
        }

        $dirinci = []; // [psn][dana] => baris psn_pendanaan sudah dicatat (beberapa baris sumber sama dijumlahkan)
        // Urut tanpa kolom id: struktur lama psn_pendanaan berkunci (psn_id, pendanaan) tanpa id/nilai.
        foreach ($this->tabel('psn_pendanaan')->whereNull('deleted_at')->orderBy('psn_id')->orderBy('pendanaan')->get() as $r) {
            $psn = $this->psnId($r->psn_id, 'psn_pendanaan');
            $dana = $this->kode('ref_sumber_dana', $r->pendanaan, 'psn_pendanaan');
            if ($psn && $dana) {
                // nilai = nominal Rupiah dari sumber dana ini (0/kosong = belum dirinci).
                $nominal = $this->rupiah($r->nilai ?? null);
                $n = DB::table('psn_sumber_dana')->insertOrIgnore(['psn_id' => $psn, 'sumber_dana_id' => $dana, 'nilai_rp' => $nominal > 0 ? $nominal : null,
                    'keterangan' => $this->potong($r->keterangan, 255)] + $this->jejak($r, false));
                // Baris dari kolom psn.pendanaan (tanpa nominal) bisa sudah ada lebih dulu: lengkapi nominalnya.
                // Beberapa baris psn_pendanaan dengan sumber sama: nominalnya dijumlahkan (tidak hanya baris pertama).
                if (! $n && $nominal > 0) {
                    $q = DB::table('psn_sumber_dana')->where('psn_id', $psn)->where('sumber_dana_id', $dana);
                    isset($dirinci[$psn][$dana])
                        ? $q->update(['nilai_rp' => DB::raw('COALESCE(nilai_rp, 0) + '.$nominal)])
                        : $q->update(['nilai_rp' => $nominal]);
                    isset($dirinci[$psn][$dana]) && $this->peringatan('pendanaan_ganda', 'psn_pendanaan#'.($r->id ?? '?').": sumber {$r->pendanaan} ganda pada psn#{$r->psn_id}, nominal dijumlahkan");
                }
                $dirinci[$psn][$dana] = true;
                $this->hitung('psn_sumber_dana', $n);
            }
        }

        foreach ($this->tabel('psn_sdgs')->whereNull('deleted_at')->get() as $r) {
            $psn = $this->psnId($r->psn_id, 'psn_sdgs');
            $sdgs = $this->refKode('SDGS', $r->sdgs, 'psn_sdgs');
            if ($psn && $sdgs) {
                $this->hitung('psn_sdgs', DB::table('psn_sdgs')->insertOrIgnore(['psn_id' => $psn, 'sdgs_id' => $sdgs, 'keterangan' => $this->potong($r->keterangan, 255)] + $this->jejak($r, false)));
            }
        }

        $this->salinPerPsn('psn_item', 'psn_profil_item', fn ($r) => ($bagian = $this->refKode('TYIT', $r->jenis, 'psn_item')) ? [
            'legacy_id' => $r->id, 'bagian_id' => $bagian, 'isi' => $this->teks($r->keterangan),
            'catatan' => $this->teks($r->catatan), 'file_bukti' => $this->teks($r->file_bukti),
        ] : null);

        $this->salinPerPsn('target_psn', 'psn_target_tahunan', fn ($r) => ($this->tahun($r->tahun) && $this->teks($r->target)) ? [
            'tahun' => $this->tahun($r->tahun), 'uraian' => $this->teks($r->target),
        ] : null);

        $this->salinPerPsn('dukungan_psn', 'psn_dukungan', fn ($r) => ($u = $this->teks($r->dukungan)) ? ['uraian' => $u] : null);

        $this->salinPerPsn('psn_fasilitas', 'psn_fasilitas', fn ($r) => [
            'tahun' => $this->tahun($r->tahun), 'fasilitas_id' => $this->refKode('FAST', $r->fasilitas, 'psn_fasilitas'),
            'keterangan' => $this->teks($r->keterangan),
        ]);

        // psn_kebutuhan: jenis A = isu & kebutuhan dukungan, jenis B = kebutuhan status PSN tahun berikutnya.
        $this->salinPerPsn('psn_kebutuhan', 'isu', fn ($r) => ($r->jenis === 'A' && ($u = $this->teks($r->point))) ? [
            'legacy_id' => $r->id, 'uraian' => $u, 'kebutuhan_dukungan' => $this->teks($r->deskripsi),
            'file_bukti' => $this->teks($r->file_bukti),
            // Kolom pemantauan isu (ditambahkan PEKS3 untuk sinkron dua arah, §9); bila belum ada: TERBUKA.
            'status' => in_array($st = strtoupper(trim((string) ($r->status ?? ''))), ['TERBUKA', 'PROSES', 'SELESAI'], true) ? $st : 'TERBUKA',
            'pic_nama' => $this->potong($r->pic_nama ?? null, 255), 'tenggat' => $this->tanggalAman($r->tenggat ?? null),
            'tindak_lanjut' => $this->teks($r->tindak_lanjut ?? null), 'tanggal_selesai' => $this->tanggalAman($r->tanggal_selesai ?? null),
        ] : null);
        $this->salinPerPsn('psn_kebutuhan', 'psn_evaluasi_status', fn ($r) => ($r->jenis === 'B' && ($u = $this->teks($r->point))) ? [
            'kebutuhan_status' => $u, 'justifikasi' => $this->teks($r->deskripsi), 'file_bukti' => $this->teks($r->file_bukti),
        ] : null);

        $this->salinPerPsn('psn_dokumentasi', 'psn_dokumen', fn ($r) => [
            'judul' => $this->teks($r->dokumen) ?? '(tanpa judul)', 'deskripsi' => $this->teks($r->deskripsi),
            'kategori_id' => $this->refKode('KATD', $r->kategori, 'psn_dokumentasi'), 'path' => $this->teks($r->file),
        ]);

        $this->salinPerPsn('psn_stakeholder', 'psn_stakeholder', fn ($r) => [
            'legacy_id' => $r->id, 'jenis' => $this->teks($r->jenis), 'peran_id' => $this->refKode('PRAN', $r->kategori),
            'peran' => $this->teks($r->peran), 'instansi_utama' => $this->teks($r->instansi1), 'instansi_pendukung' => $this->teks($r->instansi2),
            'keterangan' => $this->teks($r->keterangan), 'catatan' => $this->teks($r->catatan), 'file_bukti' => $this->teks($r->file_bukti),
        ]);
    }

    protected function langkahKinerja(): void
    {
        $this->muatRef();
        $tahun = range(2026, 2030);

        foreach ($this->tabel('psn_indikator')->orderBy('id')->get() as $r) {
            if (! ($psn = $this->psnId($r->psn_id, 'psn_indikator')) || ! ($u = $this->teks($r->indikator))) {
                continue;
            }
            $id = DB::table('indikator')->insertGetId(['legacy_id' => $r->id, 'psn_id' => $psn, 'uraian' => $u,
                'satuan' => $this->potong($r->satuan, 100), 'baseline' => $this->potong($r->baseline, 100),
                'baseline_tahun' => $this->tahun($r->tahun), 'target_akhir' => $this->angka($r->target_akhir),
                'capaian' => $this->teks($r->capaian)] + $this->jejak($r));
            $this->hitung('indikator');
            $this->targetTahunan('indikator_target', 'indikator_id', $id, $r, $tahun);
        }

        foreach ($this->tabel('psn_penerima')->orderBy('id')->get() as $r) {
            if (! ($psn = $this->psnId($r->psn_id, 'psn_penerima')) || ! ($u = $this->teks($r->penerima))) {
                continue;
            }
            $id = DB::table('penerima_manfaat')->insertGetId(['legacy_id' => $r->id, 'psn_id' => $psn, 'uraian' => $u,
                'satuan' => $this->potong($r->satuan, 100), 'baseline' => $this->angka($r->baseline),
                'baseline_tahun' => $this->tahun($r->tahun), 'target_akhir' => $this->angka($r->target_akhir),
                'capaian' => $this->teks($r->capaian)] + $this->jejak($r));
            $this->hitung('penerima_manfaat');
            $this->targetTahunan('penerima_manfaat_target', 'penerima_manfaat_id', $id, $r, $tahun);
        }

        foreach ($this->tabel('psn_trisula')->orderBy('id')->get() as $r) {
            if (! $psn = $this->psnId($r->psn_id, 'psn_trisula')) {
                continue;
            }
            $id = DB::table('trisula')->insertGetId(['legacy_id' => $r->id, 'psn_id' => $psn,
                'kategori_id' => $this->refKode('KTAC', $r->kategori, 'psn_trisula'), 'indikator' => $this->teks($r->indikator),
                'kontribusi' => $this->teks($r->kontribusi), 'satuan' => $this->potong($r->satuan, 100), 'baseline' => $this->angka($r->baseline),
                'baseline_tahun' => $this->tahun($r->tahun), 'target_akhir' => $this->angka($r->target_akhir),
                'capaian' => $this->teks($r->capaian)] + $this->jejak($r));
            $this->peta['trisula'][$r->id] = $id;
            $this->hitung('trisula');
            $this->targetTahunan('trisula_target', 'trisula_id', $id, $r, $tahun, ['periode' => 'TAHUNAN', 'periode_ke' => 0]);
        }

        // Satu indikator Trisula dapat punya lebih dari satu baris triwulan untuk tahun yang sama (isian ganda di PEKS3):
        // baris yang paling akhir diperbarui yang dipakai, ganda dicatat di laporan ETL.
        foreach ($this->tabel('psn_trisula_triwulan')->whereNull('deleted_at')
            ->orderByRaw('COALESCE(updated_at, created_at) IS NULL DESC')->orderByRaw('COALESCE(updated_at, created_at)')->orderBy('id')->get() as $r) {
            if (! ($tid = $this->peta['trisula'][$r->trisula_id] ?? null) || ! ($th = $this->tahun($r->tahun))) {
                $this->peringatan('trisula_triwulan', "baris#{$r->id} tanpa trisula/tahun valid");

                continue;
            }
            foreach (range(1, 4) as $q) {
                [$t, $re] = [$this->angka($r->{"target_{$q}"}), $this->angka($r->{"realisasi_{$q}"})];
                if ($this->kosongSemua($t, $re)) {
                    continue;
                }
                $kunci = ['trisula_id' => $tid, 'tahun' => $th, 'periode' => 'TRIWULAN', 'periode_ke' => $q];
                $isi = ['target' => $t, 'realisasi' => $re, 'status' => $this->potong($r->status, 255)] + $this->jejak($r, false);
                if (DB::table('trisula_target')->where($kunci)->exists()) {
                    DB::table('trisula_target')->where($kunci)->update($isi);
                    $this->peringatan('trisula_ganda', "psn_trisula_triwulan#{$r->id}: triwulan {$q} tahun {$th} indikator trisula#{$r->trisula_id} ganda, dipakai baris terbaru");

                    continue;
                }
                DB::table('trisula_target')->insert($kunci + $isi);
                $this->hitung('trisula_target');
            }
        }
    }

    protected function langkahKegiatan(): void
    {
        $this->muatRef();

        foreach ($this->tabel('psn_kegiatan')->orderBy('id')->get() as $r) {
            if (! $psn = $this->psnId($r->psn_id, 'psn_kegiatan')) {
                continue;
            }
            $id = DB::table('kegiatan')->insertGetId([
                'legacy_ref' => "psn_kegiatan:{$r->id}", 'psn_id' => $psn,
                'jenis_id' => $this->refKode('TACT', $r->jenis, 'psn_kegiatan'),
                'nama' => $this->teks($r->kegiatan) ?? '(tanpa nama)', 'lokasi' => $this->teks($r->lokasi),
                'pelaksana' => $this->potong($r->pelaksana, 255),
                'satuan_1' => $this->potong($r->satuan1, 100), 'satuan_2' => $this->potong($r->satuan2, 100),
                'baseline_1' => $this->angka($r->baseline1), 'baseline_2' => $this->angka($r->baseline2),
                'baseline_tahun_1' => $this->tahun($r->tahun1), 'baseline_tahun_2' => $this->tahun($r->tahun2),
                'target_akhir_1' => $this->angka($r->target_akhir1), 'target_akhir_2' => $this->angka($r->target_akhir2),
                'is_critical_path' => (int) $r->kunci === 1,
                'sumber_dana_id' => $this->kode('ref_sumber_dana', $r->pendanaan),
                'status_teks' => $this->potong($r->status, 100), 'keterangan' => $this->teks($r->keterangan),
            ] + $this->jejak($r));
            $this->peta['kegiatan'][$r->id] = $id;
            $this->hitung('kegiatan');
            $this->targetKegiatanTahunan($id, $r);
        }

        // Critical path: turunan dari KP/RO (kegiatan_id) -- baris tanpa induk tetap diimpor sebagai CP mandiri.
        foreach ($this->tabel('psn_kegiatan_cp')->orderBy('id')->get() as $r) {
            if (! $psn = $this->psnId($r->psn_id, 'psn_kegiatan_cp')) {
                continue;
            }
            $parent = $r->kegiatan_id ? ($this->peta['kegiatan'][$r->kegiatan_id] ?? null) : null;
            if ($r->kegiatan_id && ! $parent) {
                $this->peringatan('kegiatan_cp', "cp#{$r->id}: induk psn_kegiatan#{$r->kegiatan_id} tidak ditemukan");
            }
            // Sejak Okt 2026 tabel lama memakai jadwal bulanan (tahun, bulan_mulai/akhir, target_1..12 & realisasi_1..11
            // bertanda 0/1) menggantikan kolom per tahun. Tanda jadwal bukan persentase progres: disimpan memanjang di
            // kegiatan_jadwal (dasar status critical path di dashboard) dan ringkasannya di keterangan.
            $jadwal = property_exists($r, 'bulan_mulai') ? $this->jadwalCp($r) : null;
            [$mulai, $akhir] = property_exists($r, 'bulan_mulai') ? $this->batasJadwalCp($r) : [null, null];
            $id = DB::table('kegiatan')->insertGetId([
                'legacy_ref' => "psn_kegiatan_cp:{$r->id}", 'psn_id' => $psn, 'parent_id' => $parent,
                'nama' => $this->teks($r->kegiatan) ?? '(critical path tanpa nama)', 'lokasi' => $this->teks($r->lokasi ?? null),
                'target_akhir_1' => $this->angka($r->target_akhir1 ?? null), 'target_akhir_2' => $this->angka($r->target_akhir2 ?? null),
                'is_critical_path' => true, 'sumber_dana_id' => $this->kode('ref_sumber_dana', $r->pendanaan ?? null),
                'status_teks' => $this->potong($r->status ?? null, 100),
                'keterangan' => implode("\n", array_filter([$this->teks($r->keterangan), $jadwal])) ?: null,
                'jadwal_mulai' => $mulai, 'jadwal_akhir' => $akhir,
            ] + $this->jejak($r));
            $this->peta['kegiatan_cp'][$r->id] = $id;
            $this->hitung('kegiatan');
            if (property_exists($r, 'bulan_mulai')) {
                $this->bulanJadwalCp($id, $r);
            }
            $this->targetKegiatanTahunan($id, $r);
        }

        foreach (['psn_kegiatan_detil' => ['kegiatan_id', 'kegiatan'], 'psn_kegiatan_detil_cp' => ['cp_id', 'kegiatan_cp']] as $tabel => [$fk, $peta]) {
            foreach ($this->tabel($tabel)->orderBy('id')->get() as $r) {
                $kid = $this->peta[$peta][$r->{$fk}] ?? null;
                if (! $kid || ! ($th = $this->tahun($r->tahun))) {
                    $this->peringatan('kegiatan_detil', "{$tabel}#{$r->id}: kegiatan/tahun tidak valid");

                    continue;
                }
                if ($koreksi = config('psn_dashboard.legacy.koreksi_tahun_kegiatan_detil')[$th] ?? null) {
                    $this->peringatan('koreksi_tahun', "{$tabel}#{$r->id}: tahun {$th} dibaca sebagai {$koreksi}");
                    $th = $koreksi;
                }
                // Target akhir tahun baris detail (target_akhir_*) -> target TAHUNAN, bila KP/RO belum punya target tahunan
                // dari psn_kegiatan (insertOrIgnore: data psn_kegiatan tetap diutamakan). Nilai 0 = belum diisi.
                $akhir = array_map(fn ($v) => $v > 0 ? $v : null, [
                    'target_1' => $this->angka($r->target_akhir_unit ?? null), 'target_persen' => $this->angka($r->target_akhir_persen ?? null),
                    'target_fisik' => $this->angka($r->target_akhir_fisik ?? null), 'pagu_rp' => $this->jutaRupiah($r->target_akhir_anggaran ?? null, "{$tabel}#{$r->id}"),
                ]);
                if (! $this->kosongSemua(...array_values($akhir))) {
                    $this->hitung('kegiatan_target', DB::table('kegiatan_target')->insertOrIgnore(['kegiatan_id' => $kid, 'tahun' => $th, 'periode' => 'TAHUNAN', 'periode_ke' => 0,
                        'metode' => $r->metode, 'status' => $this->potong($r->status, 50)] + $akhir + $this->jejak($r, false)));
                }
                foreach (range(1, 12) as $m) {
                    $v = [
                        'target_persen' => $this->angka($r->{"target_persen_{$m}"} ?? null),
                        'realisasi_persen' => $this->angka($r->{"realisasi_persen_{$m}"} ?? null),
                        'target_1' => $this->angka($r->{"target_unit_{$m}"} ?? null),
                        'realisasi_1' => $this->angka($r->{"realisasi_unit_{$m}"} ?? null),
                        // Form SIRENDA: "Target/Realisasi Anggaran (Juta Rupiah)".
                        'pagu_rp' => $this->jutaRupiah($r->{"target_anggaran_{$m}"} ?? null, "{$tabel}#{$r->id}"),
                        'realisasi_anggaran_rp' => $this->jutaRupiah($r->{"realisasi_anggaran_{$m}"} ?? null, "{$tabel}#{$r->id}"),
                        'target_fisik' => $this->angka($r->{"target_fisik_{$m}"} ?? null),
                        'realisasi_fisik' => $this->angka($r->{"realisasi_fisik_{$m}"} ?? null),
                    ];
                    if ($this->kosongSemua(...array_values($v))) {
                        continue;
                    }
                    DB::table('kegiatan_target')->insertOrIgnore(['kegiatan_id' => $kid, 'tahun' => $th, 'periode' => 'BULANAN', 'periode_ke' => $m,
                        'metode' => $r->metode, 'status' => $this->potong($r->status, 50),
                        'dilaporkan_at' => $this->kosongSemua($v['realisasi_persen'], $v['realisasi_1'], $v['realisasi_anggaran_rp'], $v['realisasi_fisik']) ? null : $this->waktu($r->updated_at),
                    ] + $v + $this->jejak($r, false));
                    $this->hitung('kegiatan_target');
                }
            }
        }
    }

    protected function langkahRisiko(): void
    {
        $this->muatRef();

        foreach ($this->tabel('psn_risiko')->orderBy('id')->get() as $r) {
            if (! ($psn = $this->psnId($r->psn_id, 'psn_risiko')) || ! ($u = $this->teks($r->risiko))) {
                continue;
            }
            if ($this->penandaKosong($u)) {
                $this->peringatan('risiko', "psn_risiko#{$r->id}: isian penanda '{$u}' (bukan risiko), dilewati");

                continue;
            }
            $kategori = trim((string) $r->kategori);
            $kategoriId = $kategori === 'Sosial' ? $this->refKode('RISK', 'A') : $this->refKode('RISK', $kategori, 'psn_risiko');
            $id = DB::table('risiko')->insertGetId([
                'legacy_id' => $r->id, 'psn_id' => $psn, 'uraian' => $u, 'kategori_id' => $kategoriId,
                'level_awal' => $this->level($r->risiko_awal ?: $r->level),
                'level_harapan' => $this->level($r->risiko_harapan),
                'rencana_perlakuan' => $this->teks($r->rencana), 'penanggung_jawab' => $this->teks($r->penanggung_jawab),
                'catatan' => $this->teks($r->catatan),
            ] + $this->jejak($r));
            $this->peta['risiko'][$r->id] = $id;
            $this->hitung('risiko');

            foreach ([2026, 2027, 2028, 2029] as $th) {
                if ((int) $r->{"cek_{$th}"} === 1) {
                    DB::table('risiko_tahun_perlakuan')->insertOrIgnore(['risiko_id' => $id, 'tahun' => $th]);
                }
            }

            $residual = $this->teks($r->risiko_residual);
            if ($r->progress !== null || $this->teks($r->status) || $residual) {
                DB::table('risiko_pemantauan')->insert([
                    'risiko_id' => $id, 'tanggal' => ($this->waktu($r->updated_at) ?? now())->toDateString(),
                    'tahun' => ($this->waktu($r->updated_at) ?? now())->year,
                    'level_aktual' => $this->level($residual), 'progres_persen' => $r->progress,
                    'status_perlakuan' => $this->potong($r->status, 50), 'sumber' => 'PELAPORAN',
                    'catatan' => $this->level($residual) ? null : $residual,
                ] + $this->jejak($r, false));
                $this->hitung('risiko_pemantauan');
            }
        }

        foreach ($this->tabel('psn_pj_perlakuan')->whereNull('deleted_at')->get() as $r) {
            if (! $rid = $this->peta['risiko'][$r->risk_id] ?? null) {
                $this->peringatan('risiko_perlakuan', "pj_perlakuan#{$r->id}: risiko#{$r->risk_id} tidak ditemukan");

                continue;
            }
            DB::table('risiko_perlakuan')->insert(['risiko_id' => $rid, 'uraian' => $this->potong($r->perlakuan, 255),
                'instansi_id' => $this->kode('ref_instansi', $r->pj_perlakuan, 'risiko_perlakuan'),
                'keterangan' => $this->potong($r->keterangan, 255)] + $this->jejak($r, false));
            $this->hitung('risiko_perlakuan');
        }

        foreach ($this->tabel('psn_regulasi')->orderBy('id')->get() as $r) {
            if (! ($psn = $this->psnId($r->psn_id, 'psn_regulasi'))) {
                continue;
            }
            if (! ($u = $this->teks($r->regulasi)) || $this->penandaKosong($u)) {
                $this->peringatan('regulasi', "psn_regulasi#{$r->id}: nama regulasi kosong atau penanda ('{$r->regulasi}'), dilewati");

                continue;
            }
            $id = DB::table('regulasi')->insertGetId(['legacy_id' => $r->id, 'psn_id' => $psn, 'nama' => $u,
                'justifikasi' => $this->teks($r->justifikasi), 'penanggung_jawab' => $this->teks($r->penanggung_jawab),
                'tahap' => 'IDENTIFIKASI', 'catatan' => $this->teks($r->catatan)] + $this->jejak($r));
            $this->peta['regulasi'][$r->id] = $id;
            $this->hitung('regulasi');
            foreach ([2026, 2027, 2028, 2029] as $th) {
                if ((int) $r->{"cek_{$th}"} === 1) {
                    DB::table('regulasi_target_tahun')->insertOrIgnore(['regulasi_id' => $id, 'tahun' => $th]);
                }
            }
        }
    }

    protected function langkahMonev(): void
    {
        $this->muatRef();
        $jenis = [1 => 'PENGENDALIAN', 2 => 'PERENCANAAN'];

        foreach ($this->tabel('monev_header')->orderBy('id')->get() as $r) {
            if (! $psn = $this->psnId($r->psn_id, 'monev_header')) {
                continue;
            }
            $id = DB::table('monev')->insertGetId(['legacy_id' => $r->id, 'psn_id' => $psn,
                'jenis' => $jenis[$r->jenis] ?? 'PENGENDALIAN', 'tanggal' => $r->tanggal ?? now()->toDateString(),
                'tanggal_mulai' => $r->tanggal_mulai, 'tanggal_akhir' => $r->tanggal_akhir, 'pelaksana' => $this->teks($r->pelaksana),
                'kepatuhan_pelaporan' => $this->potong($r->kepatuhan, 50), 'skor' => $r->skor,
                'nilai_rekomendasi' => $this->potong($r->nilai_rekomendasi, 50), 'kesimpulan' => $this->teks($r->kesimpulan),
                'rekomendasi_lanjutan' => $this->teks($r->rekomendasi_lanjutan), 'keterangan' => $this->teks($r->keterangan),
                'dokumen_path' => $this->teks($r->dokumen)] + $this->jejak($r));
            $this->peta['monev'][$r->id] = $id;
            $this->hitung('monev');
        }

        $anak = [
            'monev_kelembagaan' => fn ($r) => ['peran' => $this->potong($r->peran, 50) ?? '-', 'instansi_tercatat' => $this->potong($r->instansi_tercatat, 255),
                'instansi_aktual' => $this->potong($r->instansi_aktual, 255), 'kesesuaian' => $this->potong($r->kesesuaian, 20), 'catatan' => $this->teks($r->catatan)],
            'monev_capaian' => fn ($r) => ['uraian' => $this->teks($r->aktifitas), 'satuan' => $this->potong($r->satuan, 50), 'target' => $this->angka($r->target),
                'realisasi_klaim' => $this->angka($r->realisasi_klaim), 'realisasi_aktual' => $this->angka($r->realisasi_aktual),
                'kesesuaian' => $this->potong($r->kesesuaian, 20), 'catatan' => $this->teks($r->catatan), 'file_bukti' => $this->teks($r->file_bukti)],
            'monev_anggaran' => fn ($r) => ['uraian' => $this->teks($r->aktifitas), 'sumber' => $this->potong($r->sumber, 200), 'rencana_rp' => $this->angka($r->rencana_anggaran),
                'realisasi_klaim_rp' => $this->angka($r->realisasi_klaim), 'realisasi_aktual_rp' => $this->angka($r->realisasi_aktual),
                'kesesuaian' => $this->potong($r->kesesuaian, 20), 'bukti_tersedia' => $this->potong($r->bukti, 20), 'catatan' => $this->teks($r->catatan), 'file_bukti' => $this->teks($r->file_bukti)],
            'monev_risiko' => fn ($r) => ['uraian' => $this->teks($r->risiko), 'kategori' => $this->potong($r->kategori, 50), 'level_awal' => $this->level($r->risiko_awal),
                'level_harapan' => $this->level($r->risiko_harapan), 'level_aktual' => $this->level($r->risiko_aktual), 'rencana' => $this->teks($r->rencana),
                'progres_persen' => $r->progress, 'status' => $this->potong($r->status, 50), 'hasil_evaluasi' => $this->potong($r->hasil_evaluasi, 50), 'catatan' => $this->teks($r->catatan)],
            'monev_regulasi' => fn ($r) => ['uraian' => $this->teks($r->regulasi), 'justifikasi' => $this->teks($r->justifikasi), 'target_tahun' => $this->tahun($r->target_tahun),
                'status_klaim' => $this->potong($r->status_klaim, 50), 'status_aktual' => $this->potong($r->status_aktual, 50), 'penanggung_jawab' => $this->teks($r->penanggung_jawab),
                'bukti_tersedia' => $this->potong($r->bukti, 20), 'kesesuaian' => $this->potong($r->kesesuaian, 20), 'catatan' => $this->teks($r->catatan)],
            'monev_dokumentasi' => fn ($r) => ['judul' => $this->teks($r->dokumen), 'deskripsi' => $this->teks($r->deskripsi),
                'kategori_id' => $this->refKode('KATD', $r->kategori), 'path' => $this->teks($r->file)],
            'monev_evaluasi' => fn ($r) => ['hasil_evaluasi' => $this->teks($r->hasil_evaluasi), 'isu_tantangan' => $this->teks($r->isu_tantangan),
                'tindak_lanjut' => $this->teks($r->tindak_lanjut), 'status_pengendalian' => $this->teks($r->status_pengendalian)],
        ];
        foreach ($anak as $tabel => $map) {
            foreach ($this->tabel($tabel)->whereNull('deleted_at')->get() as $r) {
                if (! $mid = $this->peta['monev'][$r->monev_id] ?? null) {
                    $this->peringatan('monev', "{$tabel}#{$r->id}: monev#{$r->monev_id} tidak ditemukan");

                    continue;
                }
                DB::table($tabel)->insert(['monev_id' => $mid] + $map($r) + $this->jejak($r, false));
                $this->hitung($tabel);
            }
        }

        $detil = $this->tabel('monev_detil')->count();
        $detil && $this->peringatan('monev', "{$detil} baris monev_detil (jawaban kriteria) belum dipetakan ke penilaian_skor");
    }

    protected function langkahUsulan(): void
    {
        $this->muatRef();
        // Daftar usulan kini bersumber dari Lembar Monitoring Penilaian (perencanaan:impor-monitoring); psn_2027 lama tidak diimpor lagi.
        if (DB::getSchemaBuilder()->hasTable('usulan_monitoring') && DB::table('usulan_monitoring')->exists()) {
            $this->peringatan('usulan', 'psn_2027 dilewati: daftar usulan memakai Lembar Monitoring Penilaian');

            return;
        }
        foreach ($this->tabel('psn_2027')->orderBy('id')->get() as $r) {
            if (! $nama = $this->teks($r->proyek_psn)) {
                continue;
            }
            $id = DB::table('usulan_psn')->insertGetId(['legacy_id' => $r->id, 'tahun_rkp' => 2027, 'nama' => $nama,
                'klaster_id' => $this->kode('ref_klaster', $r->klaster), 'status' => 'DIAJUKAN'] + $this->jejak($r));
            $this->hitung('usulan_psn');
            $prov = trim((string) $r->provinsi);
            if (isset($this->ref['ref_wilayah'][$prov])) {
                $kab = trim((string) $r->kabupaten);
                DB::table('usulan_lokasi')->insert(['usulan_id' => $id, 'provinsi_kode' => $prov,
                    'kabupaten_kode' => isset($this->ref['ref_wilayah'][$kab]) ? $kab : null]);
                $this->hitung('usulan_lokasi');
            }
        }
    }

    /**
     * Tabel *_log lama berisi salinan baris + kolom `action` setiap kali disimpan.
     * Diubah menjadi audit_log: nilai_baru = salinan baris, nilai_lama = salinan
     * sebelumnya untuk id yang sama.
     */
    protected function langkahRiwayat(): void
    {
        $tabelBaru = [
            'psn_log' => ['psn', 'psn'], 'psn_risiko_log' => ['risiko', 'risiko'], 'psn_regulasi_log' => ['regulasi', 'regulasi'],
            'psn_kegiatan_log' => ['kegiatan', 'kegiatan'], 'psn_indikator_log' => ['indikator', null], 'psn_penerima_log' => ['penerima_manfaat', null],
            'psn_trisula_log' => ['trisula', 'trisula'], 'psn_item_log' => ['psn_profil_item', null], 'psn_kebutuhan_log' => ['isu', null],
            'psn_stakeholder_log' => ['psn_stakeholder', null], 'psn_dokumentasi_log' => ['psn_dokumen', null], 'psn_fasilitas_log' => ['psn_fasilitas', null],
            'psn_sdgs_log' => ['psn_sdgs', null], 'psn_pj_perlakuan_log' => ['risiko_perlakuan', null],
        ];
        $aksi = ['create' => 'CREATE', 'update' => 'UPDATE', 'delete' => 'DELETE'];

        foreach ($tabelBaru as $lama => [$baru, $peta]) {
            $sebelumnya = [];
            $rows = $this->tabel($lama)->get()
                ->sortBy(fn ($r) => ($r->updated_at ?? $r->created_at ?? $r->deleted_at ?? '').'|'.str_pad((string) ($r->id ?? 0), 10, '0', STR_PAD_LEFT));
            $batch = [];
            foreach ($rows as $r) {
                $baris = Arr::except((array) $r, ['action']);
                $legacyId = $r->id ?? null;
                $kunci = $legacyId ?? md5(json_encode($baris));
                // Stempel waktu tidak dikarang: bila baris lama tidak punya waktu sama sekali, dibiarkan null.
                $waktu = $this->waktu($r->action === 'delete' ? ($r->deleted_at ?? $r->updated_at ?? $r->created_at) : ($r->updated_at ?? $r->created_at));
                $lama = $sebelumnya[$kunci] ?? null;
                $abaikan = ['created_at', 'updated_at', 'created_by', 'updated_by'];
                if ($r->action === 'update' && $lama !== null) {
                    $beda = array_keys(array_filter(Arr::except($baris, $abaikan), fn ($v, $k) => ($lama[$k] ?? null) !== $v, ARRAY_FILTER_USE_BOTH));
                    [$nilaiLama, $nilaiBaru] = [Arr::only($lama, $beda), Arr::only($baris, $beda)];
                    if (! $beda) {
                        // Simpan ulang tanpa perubahan isi: bukan perubahan, tidak dicatat.
                        $sebelumnya[$kunci] = $baris;

                        continue;
                    }
                } else {
                    [$nilaiLama, $nilaiBaru] = [$r->action === 'delete' ? ($lama ?? $baris) : null, $r->action === 'delete' ? null : $baris];
                }
                $label = $r->action === 'delete' ? ($r->deleted_by ?? $r->updated_by) : ($r->updated_by ?? $r->created_by);
                $psnLegacy = $lama === 'psn_log' ? $legacyId : ($r->psn_id ?? null);
                $batch[] = [
                    'user_id' => $this->userId[Str::lower(trim((string) $label))] ?? null,
                    'user_label' => $this->potong($label, 255),
                    'tabel' => $baru,
                    'record_id' => $peta && $legacyId ? ($this->peta[$peta][$legacyId] ?? null) : null,
                    'psn_id' => $psnLegacy ? ($this->peta['psn'][$psnLegacy] ?? null) : null,
                    'aksi' => $aksi[$r->action] ?? Str::upper((string) $r->action),
                    'nilai_lama' => $nilaiLama !== null ? json_encode($nilaiLama, JSON_INVALID_UTF8_SUBSTITUTE) : null,
                    'nilai_baru' => $nilaiBaru !== null ? json_encode($nilaiBaru, JSON_INVALID_UTF8_SUBSTITUTE) : null,
                    'sumber' => 'IMPOR_LEGACY',
                    'created_at' => $waktu,
                ];
                $sebelumnya[$kunci] = $baris;
            }
            foreach (array_chunk($batch, 200) as $chunk) {
                DB::table('audit_log')->insert($chunk);
            }
            $this->hitung('audit_log', count($batch));
        }

        $batch = [];
        foreach ($this->tabel('user_logs')->orderBy('logged_at')->get() as $r) {
            $batch[] = ['user_id' => $this->userId[Str::lower(trim((string) $r->username))] ?? null, 'username' => $r->username,
                'aktivitas' => Str::upper((string) $r->aktivitas), 'ip_address' => $this->potong($r->ip_address, 45), 'created_at' => $r->logged_at];
        }
        foreach (array_chunk($batch, 500) as $chunk) {
            DB::table('login_log')->insert($chunk);
        }
        $this->hitung('login_log', count($batch));
    }

    // ------------------------------------------------------------------ bantu: PSN

    protected function kelembagaanPsn(int $psnId, object $p): void
    {
        $peran = [
            'PENGUSUL' => [$p->pengusul], 'PENANGGUNG_JAWAB' => [$p->penanggung_jawab], 'PELAKSANA' => [$p->pelaksana, $p->pelaksana_2],
            'PENGELOLA' => [$p->pengelola], 'KONTRAKTOR' => [$p->kontraktor], 'SUPERVISI' => [$p->supervisi],
        ];
        foreach ($peran as $nama => $nilai) {
            $urutan = 0;
            foreach ($nilai as $v) {
                if (! $v = $this->teks($v)) {
                    continue;
                }
                $pj = $this->ref['ref_penanggung_jawab'][$v] ?? null; // kolom pengusul/PJ berisi kode PJWB
                DB::table('psn_kelembagaan')->insert(['psn_id' => $psnId, 'peran' => $nama, 'penanggung_jawab_id' => $pj,
                    'nama_teks' => $pj ? null : $v, 'urutan' => ++$urutan] + $this->jejak($p, false));
                $this->hitung('psn_kelembagaan');
            }
        }
    }

    /** psn.pendanaan berformat campur (JSON array atau satu kode); dipakai sebagai pelengkap psn_pendanaan. */
    protected function sumberDanaDariKolom(int $psnId, object $p): void
    {
        $raw = trim((string) $p->pendanaan);
        if ($raw === '') {
            return;
        }
        $kode = Str::startsWith($raw, '[') ? (json_decode($raw, true) ?: []) : [$raw];
        foreach ($kode as $k) {
            if ($dana = $this->kode('ref_sumber_dana', $k, "psn.pendanaan psn#{$p->id}")) {
                $this->hitung('psn_sumber_dana', DB::table('psn_sumber_dana')->insertOrIgnore(['psn_id' => $psnId, 'sumber_dana_id' => $dana] + $this->jejak($p, false)));
            }
        }
    }

    protected function salinPerPsn(string $lama, string $baru, \Closure $map): void
    {
        foreach ($this->tabel($lama)->orderBy('id')->get() as $r) {
            if (! ($psn = $this->psnId($r->psn_id, $lama)) || ! ($v = $map($r))) {
                continue;
            }
            $softDelete = ! in_array($baru, ['psn_sdgs'], true);
            DB::table($baru)->insert(['psn_id' => $psn] + $v + $this->jejak($r, $softDelete));
            $this->hitung($baru);
        }
    }

    protected function targetTahunan(string $tabel, string $fk, int $id, object $r, array $tahun, array $extra = []): void
    {
        foreach ($tahun as $th) {
            [$t, $re] = [$this->angka($r->{"target_{$th}"} ?? null), $this->angka($r->{"realisasi_{$th}"} ?? null)];
            if ($this->kosongSemua($t, $re)) {
                continue;
            }
            DB::table($tabel)->insert([$fk => $id, 'tahun' => $th, 'target' => $t, 'realisasi' => $re] + $extra + $this->jejak($r, false));
            $this->hitung($tabel);
        }
    }

    protected function targetKegiatanTahunan(int $kegiatanId, object $r): void
    {
        foreach ([2026, 2027, 2028, 2029] as $th) {
            $v = [
                'target_1' => $this->angka($r->{"target_1_{$th}"} ?? null), 'target_2' => $this->angka($r->{"target_2_{$th}"} ?? null),
                'pagu_rp' => $this->angka($r->{"anggaran_{$th}"} ?? null),
                'realisasi_1' => $this->angka($r->{"realisasi_target_1_{$th}"} ?? null), 'realisasi_2' => $this->angka($r->{"realisasi_target_2_{$th}"} ?? null),
                'realisasi_anggaran_rp' => $this->angka($r->{"realisasi_anggaran_{$th}"} ?? null),
            ];
            if ($this->kosongSemua(...array_values($v))) {
                continue;
            }
            $adaRealisasi = ! $this->kosongSemua($v['realisasi_1'], $v['realisasi_2'], $v['realisasi_anggaran_rp']);
            DB::table('kegiatan_target')->insert(['kegiatan_id' => $kegiatanId, 'tahun' => $th, 'periode' => 'TAHUNAN', 'periode_ke' => 0,
                'dilaporkan_at' => $adaRealisasi ? $this->waktu($r->updated_at) : null] + $v + $this->jejak($r, false));
            $this->hitung('kegiatan_target');
        }
    }

    /** Ringkasan jadwal critical path format bulanan, mis. "Jadwal 2026: 2026-01 s.d. 2026-02; rencana bulan 1, 2; terealisasi bulan -". */
    protected function jadwalCp(object $r): ?string
    {
        $bulan = fn (string $awalan, int $n) => implode(', ', array_filter(range(1, $n), fn ($m) => (int) ($r->{"{$awalan}_{$m}"} ?? 0) === 1));
        $rencana = $bulan('target', 12);
        $realisasi = $bulan('realisasi', 12);
        if (! $r->tahun && ! $r->bulan_mulai && $rencana === '' && $realisasi === '') {
            return null;
        }

        return sprintf('Jadwal %s: %s s.d. %s; rencana bulan %s; terealisasi bulan %s',
            $r->tahun ?: '?', $r->bulan_mulai ?: '?', $r->bulan_akhir ?: '?', $rencana ?: '-', $realisasi ?: '-');
    }

    /**
     * Bulan mulai & akhir jadwal critical path sebagai tanggal 1. Menerima "YYYY-MM", "YYYY-MM-DD", atau nomor bulan
     * (digabung dengan kolom tahun). Nilai tidak terbaca dicatat sebagai peringatan.
     *
     * @return array{0: ?string, 1: ?string}
     */
    protected function batasJadwalCp(object $r): array
    {
        $baca = function ($v) use ($r): ?string {
            $v = trim((string) $v);
            if ($v === '' || $v === '0') {
                return null;
            }
            if (preg_match('/^(\d{4})-(\d{1,2})/', $v, $m) && (int) $m[2] >= 1 && (int) $m[2] <= 12) {
                return sprintf('%04d-%02d-01', $m[1], $m[2]);
            }
            if (ctype_digit($v) && (int) $v >= 1 && (int) $v <= 12 && ($th = $this->tahun($r->tahun ?? null))) {
                return sprintf('%04d-%02d-01', $th, $v);
            }
            $this->peringatan('kegiatan_cp', "cp#{$r->id}: bulan jadwal '{$v}' tidak terbaca");

            return null;
        };

        return [$baca($r->bulan_mulai ?? null), $baca($r->bulan_akhir ?? null)];
    }

    /** Tanda jadwal bulanan (target_n / realisasi_n = 1) -> kegiatan_jadwal, satu baris per bulan bertanda. */
    protected function bulanJadwalCp(int $kegiatanId, object $r): void
    {
        $th = $this->tahun($r->tahun ?? null);
        $baris = [];
        foreach (range(1, 12) as $m) {
            $rencana = (int) ($r->{"target_{$m}"} ?? 0) === 1;
            $realisasi = (int) ($r->{"realisasi_{$m}"} ?? 0) === 1;
            if ($rencana || $realisasi) {
                $baris[] = ['kegiatan_id' => $kegiatanId, 'tahun' => $th, 'bulan' => $m, 'is_rencana' => $rencana, 'is_realisasi' => $realisasi]
                    + $this->jejak($r, false);
            }
        }
        if ($baris && ! $th) {
            $this->peringatan('kegiatan_cp', "cp#{$r->id}: tanda jadwal tanpa tahun, tidak disimpan");

            return;
        }
        if ($baris) {
            DB::table('kegiatan_jadwal')->insert($baris);
            $this->hitung('kegiatan_jadwal', count($baris));
        }
    }

    // ------------------------------------------------------------------ bantu: peta & referensi

    protected function muatRef(): void
    {
        if ($this->ref) {
            return;
        }
        foreach (['ref_klaster', 'ref_sub_klaster', 'ref_klaster_pkpn', 'ref_program', 'ref_status_psn', 'ref_sumber_dana',
            'ref_unit_kerja', 'ref_instansi', 'ref_penanggung_jawab'] as $t) {
            $this->ref[$t] = DB::table($t)->pluck('id', 'kode')->all();
        }
        $this->ref['ref_wilayah'] = DB::table('ref_wilayah')->where('level', '<=', 2)->pluck('level', 'kode')->all();
        foreach (DB::table('ref_kode')->get() as $r) {
            $this->ref['ref_kode'][$r->tipe][$r->kode] = $r->id;
        }
        $this->muatPengguna();
    }

    protected function muatPengguna(): void
    {
        $this->userId = [];
        foreach (DB::table('users')->get(['id', 'username', 'email']) as $u) {
            $this->userId[Str::lower($u->username)] = $u->id;
            $this->userId[Str::lower($u->email)] = $u->id;
        }
    }

    /** Saat langkah dilewati (--only), muat ulang peta legacy_id -> id dari data yang sudah ada. */
    protected function muatPetaTersimpan(string $langkah): void
    {
        $sumber = [
            'pengguna' => fn () => $this->muatPengguna(),
            'psn' => fn () => $this->peta['psn'] = DB::table('psn')->whereNotNull('legacy_id')->pluck('id', 'legacy_id')->all(),
            'kinerja' => fn () => $this->peta['trisula'] = DB::table('trisula')->whereNotNull('legacy_id')->pluck('id', 'legacy_id')->all(),
            'kegiatan' => function () {
                foreach (DB::table('kegiatan')->whereNotNull('legacy_ref')->get(['id', 'legacy_ref']) as $k) {
                    [$t, $lid] = explode(':', $k->legacy_ref);
                    $this->peta[$t === 'psn_kegiatan' ? 'kegiatan' : 'kegiatan_cp'][(int) $lid] = $k->id;
                }
            },
            'risiko' => function () {
                $this->peta['risiko'] = DB::table('risiko')->whereNotNull('legacy_id')->pluck('id', 'legacy_id')->all();
                $this->peta['regulasi'] = DB::table('regulasi')->whereNotNull('legacy_id')->pluck('id', 'legacy_id')->all();
            },
            'monev' => fn () => $this->peta['monev'] = DB::table('monev')->whereNotNull('legacy_id')->pluck('id', 'legacy_id')->all(),
        ];
        isset($sumber[$langkah]) && $sumber[$langkah]();
    }

    protected function psnId($legacyPsnId, string $konteks): ?int
    {
        $id = $this->peta['psn'][(int) $legacyPsnId] ?? null;
        if (! $id) {
            $this->peringatan('psn_tidak_ditemukan', "{$konteks}: psn_id {$legacyPsnId}");
        }

        return $id;
    }

    protected function kode(string $tabel, $kode, ?string $konteks = null): ?int
    {
        $this->muatRef();
        $k = trim((string) $kode);
        if ($k === '' || $k === '.' || $k === '-') {
            return null;
        }
        $id = $this->ref[$tabel][$k] ?? null;
        if (! $id && $konteks) {
            $this->peringatan('kode_tidak_dikenal', "{$tabel} '{$k}' ({$konteks})");
        }

        return $id;
    }

    protected function refKode(string $tipe, $kode, ?string $konteks = null): ?int
    {
        $this->muatRef();
        $k = trim((string) $kode);
        if ($k === '') {
            return null;
        }
        $id = $this->ref['ref_kode'][$tipe][$k] ?? null;
        if (! $id && $konteks) {
            $this->peringatan('kode_tidak_dikenal', "ref_kode {$tipe} '{$k}' ({$konteks})");
        }

        return $id;
    }

    // ------------------------------------------------------------------ bantu: pembersihan nilai

    protected function jejak(object $r, bool $softDelete = true): array
    {
        $by = fn ($v) => $v ? ($this->userId[Str::lower(trim((string) $v))] ?? null) : null;
        $j = [
            'created_by' => $by($r->created_by ?? null),
            'updated_by' => $by($r->updated_by ?? null),
            'created_at' => $this->waktu($r->created_at ?? null) ?? now(),
            'updated_at' => $this->waktu($r->updated_at ?? null) ?? $this->waktu($r->created_at ?? null) ?? now(),
        ];
        if ($softDelete) {
            $j['deleted_by'] = $by($r->deleted_by ?? null);
            $j['deleted_at'] = $this->waktu($r->deleted_at ?? null);
        }

        return $j;
    }

    /** Teks bersih: buang karakter pengganti (U+FFFD) & NBSP hasil salah encoding, kosong -> null. */
    /** Teks penanda "tidak ada" (config legacy.penanda_kosong), bukan data sungguhan. */
    protected function penandaKosong(string $teks): bool
    {
        foreach (config('psn_dashboard.legacy.penanda_kosong', []) as $pola) {
            if (preg_match($pola, trim($teks))) {
                return true;
            }
        }

        return false;
    }

    protected function teks($v): ?string
    {
        if ($v === null) {
            return null;
        }
        $v = str_replace(["\u{FFFD}", "\u{00A0}", "\r\n"], [' ', ' ', "\n"], mb_convert_encoding((string) $v, 'UTF-8', 'UTF-8'));
        $v = trim(preg_replace('/[ \t]+/u', ' ', $v));

        return in_array($v, ['', '-', '.', 'NULL'], true) ? null : $v;
    }

    protected function potong($v, int $maks = 255): ?string
    {
        $v = $this->teks($v);

        return $v === null ? null : Str::limit($v, $maks - 3);
    }

    /**
     * Nilai Rupiah DECIMAL apa adanya (string), tanpa melewati float: nilai di atas ±10^15 (ratusan triliun)
     * kehilangan digit terakhir bila diubah ke float.
     */
    protected function rupiah($v): ?string
    {
        if ($v === null || $v === '' || ! is_numeric($v)) {
            return null;
        }
        $t = trim((string) $v);

        return preg_match('/^-?\d+(\.\d+)?$/', $t) ? $t : sprintf('%.2F', (float) $t);
    }

    /**
     * Anggaran rincian KP/RO bulanan diisi dalam juta Rupiah di SIRENDA -> Rupiah penuh. Isian yang jelas sudah
     * dalam Rupiah (>= legacy.anggaran_detil_maks_juta) dibiarkan dan dicatat di laporan ETL.
     */
    /**
     * Klaster PSN: kode di luar 14 klaster resmi (config klaster_resmi) dikoreksi dari prefiks kode PSN
     * (R.6-2026.1-30 -> R.6; DP.3-2026.1-13 -> DP) dan dicatat; bila prefiks tidak dikenali, kode asli dipakai dan dicatat.
     */
    protected function klasterPsn(object $p): ?string
    {
        $kode = $this->teks($p->klaster ?? null);
        $resmi = config('psn_dashboard.klaster_resmi', []);
        if ($kode === null || ! $resmi || in_array($kode, $resmi, true)) {
            return $kode;
        }
        $prefiks = preg_match('/^\s*(DP|R\.\d{1,2})(?=[.\-])/', (string) $p->kode_psn, $m) ? ($m[1] === 'DP' ? 'DP' : $m[1]) : null;
        if ($prefiks && in_array($prefiks, $resmi, true)) {
            $this->peringatan('klaster_koreksi', "psn#{$p->id} ({$p->kode_psn}): klaster '{$kode}' di luar 14 klaster resmi, dibaca sebagai {$prefiks} dari kode PSN; mohon dikoreksi di SIRENDA");

            return $prefiks;
        }
        $this->peringatan('klaster_koreksi', "psn#{$p->id} ({$p->kode_psn}): klaster '{$kode}' di luar 14 klaster resmi dan tidak dapat dibaca dari kode PSN; mohon dikoreksi di SIRENDA");

        return $kode;
    }

    /**
     * Query tabel lama. Kolom FLOAT (target/realisasi/anggaran SIRENDA) dibaca sebagai DOUBLE (`kolom + 0E0`):
     * MySQL mengirim FLOAT sebagai teks 6 digit bermakna, sehingga 17.574.884 terbaca 17.574.900.
     */
    protected function tabel(string $t): Builder
    {
        $this->kolomFloat[$t] ??= array_column($this->legacy->select(
            'SELECT column_name AS c FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND data_type = ? ORDER BY ordinal_position',
            [$t, 'float']), 'c');
        $q = $this->legacy->table($t);
        if ($this->kolomFloat[$t]) {
            $q->select("{$t}.*");
            foreach ($this->kolomFloat[$t] as $k) {
                $k = str_replace('`', '``', $k);
                $q->selectRaw("`{$k}` + 0E0 AS `{$k}`");
            }
        }

        return $q;
    }

    protected function jutaRupiah($v, string $asal): ?float
    {
        $n = $this->angka($v);
        if ($n === null || ! config('psn_dashboard.legacy.anggaran_detil_juta', true)) {
            return $n;
        }
        if (abs($n) >= config('psn_dashboard.legacy.anggaran_detil_maks_juta', 1e9)) {
            $this->peringatan('anggaran_satuan', "{$asal}: anggaran {$n} tampak sudah dalam Rupiah (bukan juta), tidak dikalikan");

            return $n;
        }

        return round($n * 1e6, 2);
    }

    protected function angka($v): ?float
    {
        if ($v === null || $v === '') {
            return null;
        }

        return is_numeric($v) ? (float) $v : null;
    }

    protected function tahun($v): ?int
    {
        $v = (int) $v;

        return $v >= 1900 && $v <= 2100 ? $v : null;
    }

    /** Tanggal Y-m-d dari isian bebas; null bila kosong atau tidak terbaca. */
    protected function tanggalAman($v): ?string
    {
        try {
            return $this->waktu($v)?->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    protected function waktu($v): ?Carbon
    {
        if (! $v || str_starts_with((string) $v, '0000')) {
            return null;
        }

        return Carbon::parse($v);
    }

    protected function level($v): ?string
    {
        $v = Str::lower(trim((string) $v));

        return ['rendah' => 'Rendah', 'sedang' => 'Sedang', 'tinggi' => 'Tinggi', 'sangat tinggi' => 'Sangat Tinggi'][$v] ?? null;
    }

    protected function kosongSemua(...$nilai): bool
    {
        foreach ($nilai as $n) {
            if ($n !== null && (float) $n != 0.0) {
                return false;
            }
        }

        return true;
    }

    // ------------------------------------------------------------------ laporan

    protected function hitung(string $tabel, int $n = 1): void
    {
        $this->laporan['jumlah'][$tabel] = ($this->laporan['jumlah'][$tabel] ?? 0) + $n;
    }

    protected function peringatan(string $jenis, string $pesan): void
    {
        $this->laporan['peringatan'][$jenis][] = $pesan;
    }

    protected function info(string $pesan): void
    {
        $this->log && ($this->log)($pesan);
    }
}
