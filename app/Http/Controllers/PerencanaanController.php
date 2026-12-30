<?php

namespace App\Http\Controllers;

use App\Enums\Rekomendasi;
use App\Models\AuditLog;
use App\Models\IntegrasiPsiLog;
use App\Models\Penilaian;
use App\Models\PenilaianSkor;
use App\Models\PeriodeCutoff;
use App\Models\Pleno;
use App\Models\Psn;
use App\Models\UsulanMonitoring;
use App\Models\UsulanPsn;
use App\Services\AlurUsulan;
use App\Services\CriticalPathSifService;
use App\Services\JalurKritisPerencanaanService;
use App\Services\LembarMonitoringService;
use App\Services\PsiHasilService;
use App\Services\ScoringService;
use App\Support\ProsesBerat;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Halaman Perencanaan & Penilaian Usulan PSN.
 */
class PerencanaanController extends Controller
{
    public function __construct(protected ScoringService $scoring, protected AlurUsulan $alur, protected JalurKritisPerencanaanService $jalur) {}

    public function index(Request $r)
    {
        Gate::authorize('viewAny', UsulanPsn::class);
        $f = $r->validate([
            'instansi' => ['nullable', 'integer'],
            'klaster' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(['BELUM_DINILAI', 'DRAFT', 'FINAL'])],
            'rekomendasi' => ['nullable', Rule::in(array_column(Rekomendasi::cases(), 'value'))],
            'tahun' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'q' => ['nullable', 'string', 'max:100'],
            'sumber' => ['nullable', Rule::in(['PSI', 'MANUAL'])],
            'tahap' => ['nullable', Rule::in(array_keys(AlurUsulan::TAHAP))],
            'kelompok' => ['nullable', Rule::in(array_keys(config('psn_dashboard.lembar_monitoring.label_kelompok')))],
            'kloter' => ['nullable', 'string', 'max:30'],
            'pleno' => ['nullable', Rule::in(array_keys(UsulanMonitoring::STATUS_PLENO))],
            // Tautan ringkasan Lembar Monitoring.
            'mca' => ['nullable', Rule::in(['SELESAI'])],
            'ku' => ['nullable', Rule::in(['GAGAL'])],
            'kunjungan' => ['nullable', Rule::in(['1'])],
            'koordinat' => ['nullable', Rule::in(['belum'])],
            // Status jalur kritis tahap perencanaan.
            'jalur' => ['nullable', Rule::in(array_keys(config('psn_dashboard.jalur_kritis_perencanaan.status_usulan')))],
        ]);

        // Penilaian terakhir per usulan untuk pengurutan berdasarkan nilai akhir.
        $terakhir = DB::table('penilaian')->whereNull('deleted_at')->selectRaw('usulan_id, MAX(id) AS id')->groupBy('usulan_id');

        $dasar = UsulanPsn::query()
            ->with(['klaster', 'unitKerja', 'pengusulInstansi', 'lokasi.provinsi', 'rekomendasiFinal'])
            ->leftJoinSub($terakhir, 'pt', 'pt.usulan_id', '=', 'usulan_psn.id')
            ->leftJoin('penilaian as p', 'p.id', '=', 'pt.id')
            ->leftJoin('usulan_psi as ps', fn ($j) => $j->on('ps.usulan_id', '=', 'usulan_psn.id')->whereNull('ps.deleted_at'))
            ->leftJoin('usulan_monitoring as um', fn ($j) => $j->on('um.usulan_id', '=', 'usulan_psn.id')->whereNull('um.deleted_at'))
            ->leftJoinSub($this->jalur->sqlRingkas(), 'jk', 'jk.usulan_id', '=', 'usulan_psn.id')
            ->select('usulan_psn.*', 'p.id as penilaian_id', 'p.status as penilaian_status', 'p.nilai_akhir', 'p.rekomendasi', 'p.gate_lulus',
                'ps.psi_id', 'ps.status_psi', 'ps.perlu_tinjau_ulang', 'ps.putaran', 'ps.diterima_at', 'ps.profil_psn as psi_profil',
                'um.kelompok as mon_kelompok', 'um.kloter as mon_kloter', 'um.status_pleno as mon_pleno', 'um.pic_penilai as mon_pic',
                'um.nilai_mca_persen as mon_mca', 'um.kriteria_utama as mon_ku', 'um.status_mca as mon_status_mca', 'jk.n as jk_n', 'jk.sisa as jk_sisa')
            ->selectRaw(AlurUsulan::sql().' AS tahap')
            ->selectRaw($this->jalur->sqlStatus().' AS jkp')
            // Titik koordinat lokasi (catatan 29 Des butir 8): usulan tanpa koordinat diberi peringatan.
            ->selectRaw('(SELECT COUNT(*) FROM usulan_titik ut WHERE ut.usulan_id = usulan_psn.id AND ut.deleted_at IS NULL) AS jml_titik')
            ->when($f['instansi'] ?? null, fn ($q, $v) => $q->where('usulan_psn.pengusul_instansi_id', $v))
            ->when($f['klaster'] ?? null, fn ($q, $v) => $q->where('usulan_psn.klaster_id', $v))
            ->when($f['tahun'] ?? null, fn ($q, $v) => $q->where('usulan_psn.tahun_rkp', $v))
            ->when($f['rekomendasi'] ?? null, fn ($q, $v) => $q->where('p.rekomendasi', $v))
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('usulan_psn.nama', 'like', "%{$v}%")
                ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(ps.profil_psn, '$.pemrakarsa')) LIKE ?", ["%{$v}%"])))
            ->when($f['status'] ?? null, fn ($q, $v) => $v === 'BELUM_DINILAI' ? $q->whereNull('p.id') : $q->where('p.status', $v))
            ->when($f['sumber'] ?? null, fn ($q, $v) => $v === 'PSI' ? $q->whereNotNull('ps.id') : $q->whereNull('ps.id'))
            ->when($f['kelompok'] ?? null, fn ($q, $v) => $q->where('um.kelompok', $v))
            ->when($f['kloter'] ?? null, fn ($q, $v) => $q->where('um.kloter', $v))
            ->when($f['pleno'] ?? null, fn ($q, $v) => $q->where('um.status_pleno', $v))
            ->when($f['mca'] ?? null, fn ($q, $v) => $q->where('um.status_mca', $v))
            ->when($f['ku'] ?? null, fn ($q, $v) => $q->where('um.kriteria_utama', $v))
            ->when($f['kunjungan'] ?? null, fn ($q) => $q->where('um.kunjungan_lapangan', true));

        // Rekap per tahap alur dihitung sebelum filter tahap, agar kartu alur tetap menunjukkan seluruh sebaran.
        $rekap = $this->alur->rekap($dasar);
        $rekapJalur = $this->rekapJalur($dasar);
        $tanpaKoordinat = (clone $dasar)->whereRaw('NOT EXISTS (SELECT 1 FROM usulan_titik ut WHERE ut.usulan_id = usulan_psn.id AND ut.deleted_at IS NULL)')->count();
        $usulan = $dasar->when($f['tahap'] ?? null, fn ($q, $v) => $q->whereRaw(AlurUsulan::sql().' = ?', [$v]))
            ->when($f['jalur'] ?? null, fn ($q, $v) => $q->whereRaw($this->jalur->sqlStatus().' = ?', [$v]))
            ->when($f['koordinat'] ?? null, fn ($q) => $q->whereRaw('NOT EXISTS (SELECT 1 FROM usulan_titik ut WHERE ut.usulan_id = usulan_psn.id AND ut.deleted_at IS NULL)'))
            ->orderByRaw('p.nilai_akhir IS NULL')->orderByDesc('p.nilai_akhir')
            // Usulan dari Lembar Monitoring: urutan lembar (usulan baru lalu pending, nomor urut).
            ->orderByRaw('um.id IS NULL')->orderByRaw("um.kelompok = 'PENDING'")->orderBy('um.no_urut')->orderBy('usulan_psn.nama')
            ->paginate(25)->withQueryString();

        return view('perencanaan.index', [
            'usulan' => $usulan,
            'rekap' => $rekap,
            'tanpaKoordinat' => $tanpaKoordinat,
            'rekapJalur' => $rekapJalur,
            'jumlahPsi' => UsulanPsn::query()->whereHas('psi')->count(),
            'filter' => $f,
            'opsi' => [
                'instansi' => DB::table('ref_instansi')->whereIn('id', UsulanPsn::query()->whereNotNull('pengusul_instansi_id')->select('pengusul_instansi_id'))->orderBy('nama')->pluck('nama', 'id'),
                'klaster' => DB::table('ref_klaster')->orderBy('urutan')->pluck('nama', 'id'),
                'tahun' => UsulanPsn::query()->distinct()->orderByDesc('tahun_rkp')->pluck('tahun_rkp'),
                'kloter' => DB::table('usulan_monitoring')->whereNull('deleted_at')->whereNotNull('kloter')->distinct()->orderBy('kloter')->pluck('kloter'),
            ],
            'monitoring' => $this->ringkasMonitoring(),
        ]);
    }

    /** Jumlah usulan per status jalur kritis perencanaan (sebelum filter tahap/jalur). */
    protected function rekapJalur($dasar): array
    {
        $q = (clone $dasar)->toBase()->reorder();
        $q->columns = null;
        $q->bindings['select'] = [];
        $hitung = $q->selectRaw($this->jalur->sqlStatus().' AS jkp, COUNT(*) AS n')->groupBy(DB::raw('jkp'))->pluck('n', 'jkp');

        return collect(config('psn_dashboard.jalur_kritis_perencanaan.status_usulan'))->map(fn ($l, $k) => (int) ($hitung[$k] ?? 0))->all();
    }

    /** Ringkasan Lembar Monitoring untuk kartu di daftar usulan. */
    protected function ringkasMonitoring(): array
    {
        $m = DB::table('usulan_monitoring')->whereNull('deleted_at');

        return [
            'total' => (clone $m)->count(),
            'kelompok' => (clone $m)->groupBy('kelompok')->pluck(DB::raw('COUNT(*)'), 'kelompok')->all(),
            'pleno' => (clone $m)->whereNotNull('status_pleno')->groupBy('status_pleno')->pluck(DB::raw('COUNT(*)'), 'status_pleno')->all(),
            'mca_selesai' => (clone $m)->where('status_mca', 'SELESAI')->count(),
            'ku_gagal' => (clone $m)->where('kriteria_utama', 'GAGAL')->count(),
            'kunjungan' => (clone $m)->where('kunjungan_lapangan', true)->count(),
            'terakhir' => (clone $m)->max('updated_at'),
        ];
    }

    /** Unggah Lembar Monitoring Penilaian (Excel) -> usulan_psn + usulan_monitoring. */
    public function imporMonitoring(Request $r, LembarMonitoringService $layanan)
    {
        Gate::authorize('kelola', UsulanPsn::class);
        $r->validate(['berkas' => ['required', 'file', 'mimes:xlsx', 'max:20480'], 'uji' => ['nullable', 'boolean']], [], ['berkas' => 'berkas lembar monitoring']);
        ProsesBerat::siapkan();
        try {
            $h = $layanan->terapkan($layanan->baca($r->file('berkas')->getRealPath()), $r->user(), true, $r->boolean('uji'));
        } catch (\RuntimeException $e) {
            return back()->withErrors(['berkas' => $e->getMessage()]);
        }
        $pesan = ($r->boolean('uji') ? 'UJI (tidak disimpan): ' : 'Lembar monitoring diimpor: ')
            ."{$h['baris']} baris · {$h['dibuat']} usulan baru · ".($h['diperbarui'] + $h['digabung']).' diperbarui/digabung · '
            ."{$h['dihapus_contoh']} contoh & {$h['dihapus_legacy']} usulan lama dibuang.";

        return redirect()->route('perencanaan.index')->with('status', $pesan)->with('peringatan_impor', $h['peringatan']);
    }

    public function create()
    {
        Gate::authorize('create', UsulanPsn::class);

        return view('perencanaan.form', ['usulan' => new UsulanPsn(['tahun_rkp' => now()->year + 1]), 'opsi' => $this->opsiForm()]);
    }

    public function store(Request $r)
    {
        Gate::authorize('create', UsulanPsn::class);
        $data = $this->validasiUsulan($r);

        $usulan = DB::transaction(function () use ($data) {
            $u = UsulanPsn::create(collect($data)->except('provinsi')->all() + ['status' => 'DIAJUKAN']);
            foreach ($data['provinsi'] ?? [] as $kode) {
                $u->lokasi()->create(['provinsi_kode' => $kode]);
            }

            return $u;
        });

        return redirect()->route('perencanaan.show', $usulan)->with('status', 'Usulan berhasil ditambahkan.');
    }

    public const TAB = ['surat' => 'Surat Pengusulan', 'umum' => 'Data Umum', 'lokasi' => 'Lokasi & Koordinat', 'rincian' => 'Rincian Usulan', 'jalur' => 'Jalur Kritis', 'kesiapan' => 'Kesiapan Proyek',
        'dokumen' => 'PDF & Lampiran', 'monitoring' => 'Lembar Monitoring', 'penilaian' => 'Penilaian', 'pleno' => 'Pleno', 'rekomendasi' => 'Rekomendasi & Kirim', 'riwayat' => 'Riwayat'];

    public function show(Request $r, UsulanPsn $usulan)
    {
        Gate::authorize('view', $usulan);
        $usulan->load(['klaster', 'unitKerja', 'pengusulInstansi', 'lokasi.provinsi', 'lokasi.kabupaten', 'titik', 'psi.surat', 'jalurKritis', 'tonggakKritis', 'dokumen',
            'plenoUsulan.pleno', 'plenoUsulan.penilaian', 'rekomendasiResmi.penetap', 'rekomendasiFinal', 'monitoring.klasterPkpn',
            'penilaian' => fn ($q) => $q->latest('id')->with('penilai')]);

        $dariPsi = $usulan->psi !== null;
        // Susunan tab sama untuk semua usulan (dari aplikasi PSI maupun impor Lembar Monitoring); tab yang datanya
        // belum ada menampilkan keterangan sumber data, bukan disembunyikan.
        $tabTersedia = self::TAB;
        $tabKosong = array_keys(array_filter([
            'surat' => ! $dariPsi, 'rincian' => ! $dariPsi, 'kesiapan' => ! $dariPsi && $usulan->jalurKritis->isEmpty(),
            'monitoring' => ! $usulan->monitoring,
        ]));
        $tab = array_key_exists($r->query('tab'), $tabTersedia) ? $r->query('tab') : ($dariPsi ? 'umum' : ($usulan->monitoring ? 'monitoring' : 'penilaian'));

        $penilaian = $r->query('penilaian')
            ? $usulan->penilaian->firstWhere('id', (int) $r->query('penilaian')) ?? abort(404)
            : $usulan->penilaian->first();
        $hasil = $penilaian ? $this->scoring->hitungPenilaian($penilaian, simpan: false) : null;
        $tahap = $this->alur->tahap($usulan);
        $penilaianFinal = $usulan->penilaian->firstWhere('status', 'FINAL');

        $data = [
            'usulan' => $usulan, 'dariPsi' => $dariPsi, 'tab' => $tab, 'tabTersedia' => $tabTersedia, 'tabKosong' => $tabKosong,
            'tahap' => $tahap, 'langkah' => $this->alur->langkah($tahap, $dariPsi),
            'penilaian' => $penilaian, 'hasil' => $hasil, 'penilaianFinal' => $penilaianFinal,
            'hasilFinal' => $penilaianFinal ? ($penilaianFinal->is($penilaian) ? $hasil : $this->scoring->hitungPenilaian($penilaianFinal, simpan: false)) : null,
        ];

        if ($tab === 'penilaian') {
            $temuan = $penilaian ? DB::table('penilaian_skor')->where('penilaian_id', $penilaian->id)->pluck('temuan', 'kriteria_id') : collect();
            $berlaku = $hasil ? collect($hasil['kriteria'])->mapWithKeys(fn ($k) => [$k['id'] => $this->scoring->berlaku($k, ['jenis_pengusul' => $usulan->jenis_pengusul, 'is_infrastruktur' => $usulan->is_infrastruktur])]) : collect();
            $data += [
                'temuan' => $temuan, 'berlaku' => $berlaku,
                // Sintesa (catatan 29 Des butir 4): hal yang masih kurang, tampil di bawah tombol Simpan skor.
                'sintesa' => $hasil ? $this->scoring->sintesa($hasil, $berlaku->all(), $temuan->all()) : null,
                'petaUsulan' => $this->petaUsulan($usulan),
                'perbandingan' => $this->perbandingan($usulan),
            ];
        }
        if (in_array($tab, ['jalur', 'penilaian'], true)) {
            $data['jkp'] = $this->jalur->analisis($usulan->tonggakKritis);
        }
        if ($tab === 'jalur') {
            $data += [
                'jenisJalur' => $this->jalur->jenis($usulan),
                'katalogJalur' => $this->jalur->katalog($this->jalur->jenis($usulan)),
                'tingkatTonggak' => $this->tingkatJalurKritis($usulan->tonggakKritis->where('status', '!=', 'NA')->values()),
                'layananJalur' => $this->jalur,
            ];
        }
        if ($tab === 'kesiapan' && ! in_array('kesiapan', $tabKosong, true)) {
            $data['tingkatJalur'] = $this->tingkatJalurKritis($usulan->jalurKritis);
        }
        if ($tab === 'pleno') {
            // Sidang terjadwal yang belum memuat usulan ini.
            $data['plenoTerbuka'] = Pleno::where('status', 'TERJADWAL')->whereDoesntHave('agenda', fn ($q) => $q->where('usulan_id', $usulan->id))->orderBy('tanggal')->get();
        }
        if ($tab === 'rekomendasi') {
            $data['pushAktif'] = app(PsiHasilService::class)->pushAktif();
            $data['wajibPleno'] = config('psn_dashboard.psi.wajib_pleno_sebelum_rekomendasi');
            $data['psnTerkait'] = $usulan->psn_id ? Psn::withoutGlobalScopes()->find($usulan->psn_id, ['id', 'kode_psn', 'nama']) : null;
            $data['cpSif'] = $usulan->psn_id ? DB::table('kegiatan')->where('psn_id', $usulan->psn_id)->where('sumber_cp', 'SIF')
                ->where('legacy_ref', 'like', "sif:{$usulan->id}:%")->whereNull('deleted_at')->count() : 0;
            $data['jkKritis'] = $usulan->jalurKritis->where('is_jalur_kritis', true)->count();
            if (Gate::allows('kelola', UsulanPsn::class)) {
                // PSN yang sudah ditautkan ke usulan lain tidak ditawarkan (satu PSN = satu usulan asal).
                $dipakai = UsulanPsn::withoutGlobalScopes()->whereNotNull('psn_id')->where('id', '!=', $usulan->id)->pluck('psn_id');
                $data['opsiPsn'] = Psn::query()->whereNotIn('id', $dipakai)->orderBy('nama')->get(['id', 'kode_psn', 'nama']);
            }
        }
        if ($tab === 'riwayat') {
            $data['logIntegrasi'] = IntegrasiPsiLog::where('usulan_id', $usulan->id)->latest('id')->limit(50)->get();
            $data['jejak'] = DB::table('audit_log')->where(fn ($q) => $q->where(fn ($w) => $w->where('tabel', 'usulan_psn')->where('record_id', $usulan->id))
                ->orWhere(fn ($w) => $w->where('tabel', 'penilaian')->whereIn('record_id', $usulan->penilaian->pluck('id')))
                ->orWhere(fn ($w) => $w->where('tabel', 'usulan_rekomendasi')->whereIn('record_id', $usulan->rekomendasiResmi->pluck('id')))
                ->orWhere(fn ($w) => $w->where('tabel', 'usulan_psi')->where('record_id', $usulan->psi?->id ?? 0)))
                ->orderByDesc('id')->limit(50)->get();
        }

        return view('perencanaan.show', $data);
    }

    /** Tetapkan direktorat pengampu & koreksi pemetaan (klaster, jenis pengusul, infrastruktur) usulan. */
    public function ubahPemetaan(Request $r, UsulanPsn $usulan)
    {
        Gate::authorize('kelola', UsulanPsn::class);
        $data = $r->validate([
            'unit_kerja_id' => ['nullable', Rule::exists('ref_unit_kerja', 'id')->where('jenis', 'DIREKTORAT')],
            'klaster_id' => ['nullable', 'exists:ref_klaster,id'],
            'jenis_pengusul' => ['nullable', Rule::in(array_keys(UsulanPsn::JENIS_PENGUSUL))],
            'is_infrastruktur' => ['boolean'],
        ], [], ['unit_kerja_id' => 'direktorat pengampu', 'jenis_pengusul' => 'jenis pengusul']);
        $data['is_infrastruktur'] = $r->boolean('is_infrastruktur');
        $usulan->update($data);

        return back()->with('status', 'Direktorat pengampu dan pemetaan usulan diperbarui.');
    }

    /**
     * Tautkan usulan ke PSN hasil penetapan (usulan_psn.psn_id). Jalur kritis SIF usulan (kegiatan bertanda kritis)
     * langsung menjadi butir critical path PSN tersebut (sumber_cp = SIF); melepas atau mengganti tautan
     * menghapus lunak butir pada PSN lama. Perubahan tercatat di audit_log (Auditable).
     */
    public function tautkanPsn(Request $r, UsulanPsn $usulan, CriticalPathSifService $cp)
    {
        Gate::authorize('kelola', UsulanPsn::class);
        $data = $r->validate([
            'psn_id' => ['nullable', 'integer', Rule::exists('psn', 'id')->whereNull('deleted_at'),
                Rule::unique('usulan_psn', 'psn_id')->ignore($usulan->id)->whereNull('deleted_at')],
        ], ['psn_id.unique' => 'PSN ini sudah ditautkan ke usulan lain.'], ['psn_id' => 'PSN']);
        $baru = $data['psn_id'] ?? null;
        if ((int) $usulan->psn_id === (int) $baru) {
            return back()->with('status', 'Tidak ada perubahan tautan PSN.');
        }

        $usulan->update(['psn_id' => $baru]);
        $h = $cp->terapkan($usulan->fresh());
        $pesan = $baru
            ? sprintf('Usulan ditautkan ke PSN. Critical path dari jalur kritis SIF: %d butir dibuat, %d diperbarui, %d dihapus.', $h['dibuat'], $h['diperbarui'], $h['dihapus'])
            : sprintf('Tautan PSN dilepas. %d butir critical path asal SIF dihapus dari PSN.', $h['dihapus']);

        return redirect()->route('perencanaan.show', [$usulan, 'tab' => 'rekomendasi'])->with('status', $pesan);
    }

    /**
     * Kolom diagram jalur kritis: tingkat = 1 + tingkat maksimum pendahulu (aman terhadap siklus).
     *
     * @return array<int, Collection> tingkat => langkah
     */
    protected function tingkatJalurKritis($langkah): array
    {
        $per = $langkah->keyBy('kode');
        $memo = [];
        $tingkat = function ($kode, $jejak = []) use (&$tingkat, &$memo, $per) {
            if (isset($memo[$kode])) {
                return $memo[$kode];
            }
            if (in_array($kode, $jejak, true) || ! isset($per[$kode])) {
                return 0;
            }
            $maks = 0;
            foreach ($per[$kode]->sebelumnya ?? [] as $p) {
                $maks = max($maks, $tingkat($p, [...$jejak, $kode]));
            }

            return $memo[$kode] = $maks + 1;
        };

        return $langkah->groupBy(fn ($l) => $tingkat($l->kode))->sortKeys()->all();
    }

    public function storePenilaian(Request $r, UsulanPsn $usulan)
    {
        Gate::authorize('update', $usulan);
        $data = $r->validate(['forum' => ['required', 'string', 'max:100'], 'tanggal' => ['required', 'date']], [], ['forum' => 'forum penilaian']);

        $p = $usulan->penilaian()->create($data + ['penilai_id' => Auth::id(), 'status' => 'DRAFT']);
        $this->scoring->hitungPenilaian($p);
        $usulan->update(['status' => 'DINILAI']);

        return redirect()->route('perencanaan.show', [$usulan, 'tab' => 'penilaian', 'penilaian' => $p->id])->with('status', 'Sesi penilaian dibuat. Silakan isi skor.');
    }

    public function simpanSkor(Request $r, Penilaian $penilaian)
    {
        Gate::authorize('nilai', $penilaian);
        $kriteria = DB::table('ref_kriteria')->where('is_aktif', true)->get()->keyBy('id');

        $aturan = ['nilai' => ['array'], 'temuan' => ['array'], 'temuan.*' => ['nullable', 'string', 'max:2000']];
        foreach ($kriteria as $k) {
            $aturan["nilai.{$k->id}"] = ['nullable', 'integer', 'min:0', 'max:'.($k->tipe_nilai === 'YA_TIDAK' ? 1 : 3)];
        }
        $data = $r->validate($aturan, ['nilai.*.max' => 'Nilai :attribute melebihi batas.'], collect($kriteria)->mapWithKeys(fn ($k) => ["nilai.{$k->id}" => $k->kode])->all());

        DB::transaction(function () use ($data, $kriteria, $penilaian) {
            foreach ($kriteria as $id => $k) {
                $nilai = $data['nilai'][$id] ?? null;
                $temuan = $data['temuan'][$id] ?? null;
                $skor = PenilaianSkor::firstOrNew(['penilaian_id' => $penilaian->id, 'kriteria_id' => $id]);
                if (! $skor->exists && $nilai === null && $temuan === null) {
                    continue;
                }
                $skor->fill(['nilai' => $nilai === null ? null : (int) $nilai, 'temuan' => $temuan])->save();
            }
            $this->scoring->hitungPenilaian($penilaian);
        });

        return redirect()->route('perencanaan.show', [$penilaian->usulan_id, 'tab' => 'penilaian', 'penilaian' => $penilaian->id])->withFragment('h-sintesa')->with('status', 'Skor tersimpan dan nilai dihitung ulang. Sintesa hasil penilaian diperbarui di bawah tombol Simpan skor.');
    }

    public function finalisasi(Penilaian $penilaian)
    {
        Gate::authorize('finalisasi', $penilaian);
        $hasil = $this->scoring->hitungPenilaian($penilaian);

        // Penilaian yang gugur di gate boleh difinalkan walau sub-kriteria lain belum diisi.
        if ($hasil['rekomendasi'] === Rekomendasi::BelumLengkap) {
            return back()->withErrors(['finalisasi' => 'Penilaian belum lengkap: isi seluruh kriteria yang berlaku dan jenis pengusul terlebih dahulu.']);
        }

        $penilaian->update(['status' => 'FINAL']);
        $this->audit($penilaian, 'VERIFY', ['status' => 'FINAL', 'nilai_akhir' => $hasil['nilai_akhir'], 'rekomendasi' => $hasil['rekomendasi']->value]);

        return back()->with('status', 'Penilaian ditetapkan FINAL dengan rekomendasi: '.$hasil['rekomendasi']->label().'.');
    }

    public function bukaKembali(Penilaian $penilaian)
    {
        Gate::authorize('kelola', UsulanPsn::class);
        $penilaian->update(['status' => 'DRAFT']);
        $this->audit($penilaian, 'RETURN', ['status' => 'DRAFT']);

        return back()->with('status', 'Penilaian dibuka kembali (DRAFT).');
    }

    /** Sebaran PSN eksisting di provinsi lokasi usulan (snapshot terbit terbaru). */
    protected function petaUsulan(UsulanPsn $usulan): array
    {
        $c = PeriodeCutoff::terbaru();
        $prov = DB::table('ref_wilayah')->where('level', 1)->get(['kode', 'nama', 'lat', 'lng'])->keyBy('kode');
        $hitung = collect();
        $sejenis = collect();
        if ($c) {
            DB::table('snapshot_psn')->where('periode_cutoff_id', $c->id)->where('is_aktif', true)->get(['provinsi_kode', 'klaster_id'])
                ->each(function ($r) use (&$hitung, &$sejenis, $usulan) {
                    foreach (json_decode($r->provinsi_kode ?? '[]', true) as $k) {
                        $hitung[$k] = ($hitung[$k] ?? 0) + 1;
                        if ($usulan->klaster_id && (int) $r->klaster_id === (int) $usulan->klaster_id) {
                            $sejenis[$k] = ($sejenis[$k] ?? 0) + 1;
                        }
                    }
                });
        }
        $lokasiUsulan = $usulan->lokasi->pluck('provinsi_kode')->unique()->values();

        return [
            'provinsi' => $prov->filter(fn ($p) => $p->lat !== null)->map(fn ($p) => [
                'kode' => $p->kode, 'label' => $p->nama, 'lat' => (float) $p->lat, 'lng' => (float) $p->lng,
                'jumlah' => $hitung[$p->kode] ?? 0, 'sejenis' => $sejenis[$p->kode] ?? 0, 'usulan' => $lokasiUsulan->contains($p->kode),
            ])->values()->all(),
            'lokasi_usulan' => $lokasiUsulan->map(fn ($k) => ['kode' => $k, 'label' => $prov[$k]->nama ?? $k, 'psn' => $hitung[$k] ?? 0, 'sejenis' => $sejenis[$k] ?? 0])->all(),
            'cutoff' => $c?->kode,
        ];
    }

    /** Nilai akhir usulan lain pada tahun RKP yang sama (penilaian terakhir). */
    protected function perbandingan(UsulanPsn $usulan): array
    {
        $terakhir = DB::table('penilaian')->whereNull('deleted_at')->selectRaw('usulan_id, MAX(id) AS id')->groupBy('usulan_id');

        return UsulanPsn::query()->where('tahun_rkp', $usulan->tahun_rkp)
            ->joinSub($terakhir, 'pt', 'pt.usulan_id', '=', 'usulan_psn.id')->join('penilaian as p', 'p.id', '=', 'pt.id')
            ->whereNotNull('p.nilai_akhir')->orderByDesc('p.nilai_akhir')->limit(15)
            ->get(['usulan_psn.id', 'usulan_psn.nama', 'p.nilai_akhir', 'p.rekomendasi'])
            ->map(fn ($r) => ['id' => $r->id, 'label' => $r->nama, 'nilai' => (float) $r->nilai_akhir, 'ini' => $r->id === $usulan->id, 'ditolak' => $r->rekomendasi === Rekomendasi::Ditolak->value])
            ->all();
    }

    protected function validasiUsulan(Request $r): array
    {
        $data = $r->validate([
            'nama' => ['required', 'string', 'max:500'],
            'tahun_rkp' => ['required', 'integer', 'min:2025', 'max:2100'],
            'klaster_id' => ['nullable', 'exists:ref_klaster,id'],
            'unit_kerja_id' => ['nullable', Rule::exists('ref_unit_kerja', 'id')->where('jenis', 'DIREKTORAT')],
            'pengusul_instansi_id' => ['nullable', 'exists:ref_instansi,id'],
            'pengusul_teks' => ['nullable', 'string', 'max:255'],
            'jenis_pengusul' => ['required', Rule::in(array_keys(UsulanPsn::JENIS_PENGUSUL))],
            'is_infrastruktur' => ['boolean'],
            'nilai_investasi_rp' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999999'],
            'provinsi' => ['array'],
            'provinsi.*' => [Rule::exists('ref_wilayah', 'kode')->where('level', 1)],
        ], [], [
            'nama' => 'nama usulan', 'tahun_rkp' => 'tahun RKP', 'jenis_pengusul' => 'jenis pengusul', 'unit_kerja_id' => 'direktorat pengampu',
        ]);
        $data['is_infrastruktur'] = $r->boolean('is_infrastruktur');

        // Pengguna dengan hak terbatas hanya dapat mengusulkan untuk direktorat/unitnya sendiri.
        if ($r->user()->ubahTerbatas()) {
            $data['unit_kerja_id'] = $r->user()->unit_kerja_id;
        }

        return $data;
    }

    protected function opsiForm(): array
    {
        return [
            'klaster' => DB::table('ref_klaster')->orderBy('urutan')->pluck('nama', 'id'),
            'direktorat' => DB::table('ref_unit_kerja')->where('jenis', 'DIREKTORAT')->orderBy('nama')->pluck('nama', 'id'),
            'instansi' => DB::table('ref_instansi')->orderBy('nama')->pluck('nama', 'id'),
            'provinsi' => DB::table('ref_wilayah')->where('level', 1)->orderBy('nama')->pluck('nama', 'kode'),
        ];
    }

    protected function audit(Penilaian $p, string $aksi, array $nilai): void
    {
        AuditLog::create(['user_id' => Auth::id(), 'user_label' => Auth::user()?->username, 'tabel' => 'penilaian', 'record_id' => $p->id,
            'psn_id' => $p->auditPsnId(), 'aksi' => $aksi, 'nilai_baru' => $nilai]);
    }
}
