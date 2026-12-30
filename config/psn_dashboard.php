<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Dashboard PSN
|--------------------------------------------------------------------------
| Semua ambang, bobot, pemetaan kode, dan TTL cache disimpan di sini --
| jangan di-hardcode di service/controller. Definisi indikator lengkap ada di
| docs/kamus-indikator.md. Butir bertanda TODO menunggu keputusan pemilik produk
| (lihat docs/rancangan-aplikasi.md bagian "Keputusan terbuka").
*/

return [

    // Status progres proyek/RO. Deviasi = realisasi - rencana (poin persentase).
    'status_progres' => [
        'on_track_min_deviasi' => -5,    // deviasi > -5 pp  => ON_TRACK
        'terlambat_max_deviasi' => -20,  // deviasi < -20 pp => TERLAMBAT; di antaranya BERISIKO
        'tanpa_data_hari' => 35,         // tidak ada pembaruan > 35 hari dari cut-off => TANPA_DATA
    ],

    // Level risiko residual dari skor kemungkinan (1-5) x dampak (1-5).
    'risiko' => [
        'level' => [
            'Rendah' => [1, 4],
            'Sedang' => [5, 9],
            'Tinggi' => [10, 16],
            'Sangat Tinggi' => [17, 25],
        ],
        // Untuk risiko yang hanya punya label (data lama), label dipetakan ke
        // skor representatif agar dapat diurutkan & dihitung pada K4.
        'skor_dari_label' => [
            'Rendah' => 4,
            'Sedang' => 9,
            'Tinggi' => 16,
            'Sangat Tinggi' => 25,
        ],
        'kritis_min_level' => 'Tinggi',
    ],

    // K3: metode rata-rata progres fisik -- 'tertimbang' (bobot investasi) atau 'sederhana'.
    'k3_metode' => 'tertimbang',

    // Pemetaan kode STAT lama ke 4 tahap dashboard. Kode tidak terdaftar = tidak aktif.
    'tahap' => [
        '1' => 'OPERASI',     // Kumulatif Proyek Selesai
        '2' => 'OPERASI',     // Proyek Beroperasi Sebagian
        '3' => 'KONSTRUKSI',
        '4' => 'TRANSAKSI',
        '5' => 'PERENCANAAN', // Proyek Dalam Tahap Penyiapan
        // '6' Proyek Keluar dari PSN => tidak aktif, tidak dihitung pada K1
    ],

    // Pengelompokan sumber dana (master DANA) untuk P6.
    // TODO: master lama tidak memiliki kode KPBU -- konfirmasi pemetaan C/D.
    // Sumber penetapan PSN dari psn.sumber_input (kolom `psn.sumber` aplikasi lama: "1=rkp,2=permenko").
    // Dimensi filter global `sumber` dan kolom snapshot_psn.sumber.
    'sumber_psn' => [1 => 'RKP', 2 => 'PERMENKO'],
    'label_sumber_psn' => ['RKP' => 'RKP', 'PERMENKO' => 'Permenko'],

    'skema_dana' => [
        'A' => 'APBN',
        'B' => 'APBD',
        'C' => 'LAINNYA', // BUMN
        'D' => 'KPBU',    // Badan Usaha/Swasta -- asumsi sementara
        'E' => 'LAINNYA',
        'F' => 'LAINNYA', // Danantara -- muncul di dump 28 Okt 2026; disamakan dengan BUMN (Q-03)
    ],

    // Kategori PSN/PKPN: PSN dianggap PKPN bila klaster_pkpn terisi (asumsi, TODO konfirmasi).
    'kategori_pkpn_dari_klaster_pkpn' => true,

    // Validasi kewajaran nilai investasi (Rupiah penuh). Di luar rentang => investasi_anomali.
    'investasi' => [
        'min_rp' => 1_000_000,                   // < Rp1 juta: hampir pasti salah satuan
        'max_rp' => 2_000_000_000_000_000,       // > Rp2.000 triliun: hampir pasti salah satuan
        'kecualikan_anomali_dari_k2' => true,
        // Dasar K2 (Total Investasi), komposisi skema, dan investasi per klaster di Ikhtisar:
        // 'indikasi' = Σ Indikasi Pendanaan per sumber dana (SIRENDA psn_pendanaan), sama dengan SIRENDA;
        // 'nilai_investasi' = Nilai Investasi profil PSN.
        'k2_sumber' => 'indikasi',
        // true: PSN yang indikasi pendanaannya belum dirinci memakai Nilai Investasi (bukan 0).
        'k2_cadangan_nilai_investasi' => false,
    ],

    // 14 klaster PSN resmi di SIRENDA (opsi filter & baris matriks klaster). PSN berkode klaster lain dikoreksi saat
    // impor dari prefiks kode PSN (mis. R.6-2026.1-30 -> R.6, DP.3-... -> DP) dan dicatat di laporan ETL (klaster_koreksi).
    'klaster_resmi' => ['DP', 'R.1', 'R.2', 'R.3', 'R.4', 'R.5', 'R.6', 'R.7', 'R.8', 'R.9', 'R.10', 'R.11', 'R.12', 'R.13'],

    // P1: jumlah klaster teratas sebelum digabung menjadi "Lainnya".
    'p1_top_n' => 8,

    // Penilaian usulan PSN (Permen PPN/Bappenas No. 4/2025).
    'penilaian' => [
        'bobot' => [
            'PENDUKUNG' => 0.35,
            'KESIAPAN' => 0.35,
            'LOKASI' => 0.15,
            'TRISULA' => 0.15,
        ],
        'skor_maks_sub_kriteria' => 3,
        // Sintesa hasil penilaian (catatan 29 Des butir 4): sub-kriteria dengan skor ini, yang belum dinilai, dan
        // Kriteria Utama "Tidak" ditampilkan sebagai hal yang masih kurang, dikelompokkan per komponen.
        'sintesa_skor_kurang' => [0, 1],
        // TODO: ambang rekomendasi belum ditetapkan.
        'ambang' => [
            'direkomendasikan' => null,
            'dipertimbangkan' => null,
        ],
    ],

    // Kualitas data: field wajib per bagian profil. Kunci bagian = kode TYIT
    // pada ref_kode (item narasi) atau 'gambaran_umum' (kolom tabel psn).
    'field_wajib' => [
        'gambaran_umum' => ['nama', 'klaster_id', 'status_psn_id', 'deskripsi', 'output', 'nilai_investasi_rp', 'tahun_selesai'],
        'item_profil' => ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L'],
        'relasi' => ['psn_lokasi', 'psn_sumber_dana', 'psn_unit_pengampu', 'kegiatan', 'risiko'],
    ],

    // Hak akses. Peran pada daftar ini hanya MELIHAT PSN yang diampu unit kerjanya
    // (L¹). Peran pada daftar ubah_terbatas hanya boleh input/verifikasi PSN
    // dalam cakupannya (I¹/V¹). Cakupan = psn_unit_pengampu.unit_kerja_id = users.unit_kerja_id.
    'rbac' => [
        'peran_lihat_terbatas' => ['Operator K/L'],
        'peran_ubah_terbatas' => ['Operator K/L', 'Direktorat Sektor'],
        // Peran pimpinan tertinggi (tindak lanjut rapat serah terima 18 Des 2026): topbar hanya menampilkan menu
        // di 'menu' (URL) dan halaman awal setelah login = 'halaman_awal'. Izin tetap dari Pengaturan > Peran;
        // Profile/Detail tingkat lihat dipakai untuk klik telusur dari kartu dashboard tanpa memunculkan menunya.
        // Tab menu Dashboard yang dapat dicentang per peran (Pengaturan > Peran & Hak Akses). Izin: dashboard.{kode}.
        // Peran yang belum pernah diatur per tab (tanpa satu pun izin dashboard.*) tetap membuka semua tab.
        // 'api' = endpoint /api/v1/dashboard/* khusus tab itu (endpoint bersama seperti kpi tetap ringkasan.lihat).
        'tab_dashboard' => [
            'pimpinan' => ['label' => 'Ringkasan Pimpinan', 'rute' => 'dashboard.pimpinan', 'api' => ['pimpinan']],
            'ikhtisar' => ['label' => 'Ikhtisar Profile', 'rute' => 'dashboard', 'api' => ['ikhtisar']],
            'pelaksanaan' => ['label' => 'Pemantauan Pelaksanaan', 'rute' => 'dashboard.pelaksanaan', 'api' => ['pelaksanaan']],
            'peringatan' => ['label' => 'Peringatan Dini', 'rute' => 'dashboard.peringatan', 'api' => ['ews']],
            'critical-path' => ['label' => 'Critical Path', 'rute' => 'dashboard.critical-path', 'api' => ['critical-path']],
            'manfaat' => ['label' => 'Manfaat & Dampak', 'rute' => 'dashboard.manfaat', 'api' => ['manfaat']],
        ],
        'tab_dashboard_awal' => 'ikhtisar', // tujuan menu Dashboard di topbar bila diizinkan
        // Panel (visual) per tab Dashboard yang dapat disembunyikan per peran (izin panel.{tab}.{kode}, penanda panel.diatur).
        // 'baris' = susunan asli grid 24 kolom pada layar >= 1536 px: [kode => [judul, lebar]]. Panel tersembunyi -> panel lain
        // di barisnya melebar proporsional; baris kosong -> baris lain mengisi tinggi layar. 'md_lebar' = panel 2 kolom di tablet.
        'panel_dashboard' => [
            'pimpinan' => ['kartu' => 'Kartu angka utama', 'md_lebar' => ['PIM_PESAN', 'PIM_KEPUTUSAN'], 'baris' => [
                ['PIM_PESAN' => ['Pesan Kunci', 9], 'PIM_KEPUTUSAN' => ['Isu yang Membutuhkan Keputusan Pimpinan', 15]],
                ['PIM_PERHATIAN' => ['PSN Perlu Perhatian Pimpinan', 9], 'PIM_KLASTER' => ['Status PSN per Klaster', 8], 'PIM_RESMI' => ['PSN Selesai / Siap Diresmikan', 7]],
            ]],
            'ikhtisar' => ['kartu' => 'Kartu angka utama', 'md_lebar' => ['IKH_RKP'], 'baris' => [
                ['IKH_RKP' => ['Perjalanan Daftar PSN dalam RKP', 15], 'IKH_SKEMA' => ['Porsi Skema Pendanaan', 9]],
                ['IKH_WILAYAH' => ['Sebaran PSN menurut Wilayah', 14], 'IKH_STATUS' => ['Status Tahapan & Target Selesai', 10]],
            ]],
            'pelaksanaan' => ['kartu' => 'Kartu angka utama', 'md_lebar' => [], 'baris' => [
                ['PL_KURVA' => ['Kurva S Realisasi Anggaran', 7], 'PL_KUADRAN' => ['Peta Prioritas: Nilai Investasi vs Deviasi', 8], 'PL_PERHATIAN' => ['Daftar Perhatian Pimpinan', 9]],
                ['PL_MATRIKS' => ['Status Pelaksanaan per Klaster', 9], 'PL_KEPATUHAN' => ['Kepatuhan Pelaporan per K/L', 8], 'PL_HAMBATAN' => ['Hambatan Utama (Isu Terbuka)', 7]],
            ]],
            'peringatan' => ['kartu' => 'Kartu angka utama', 'md_lebar' => [], 'baris' => [
                ['EWS_PEMICU' => ['Pemicu Peringatan', 8], 'EWS_DAFTAR' => ['Daftar Peringatan Dini (Merah & Oranye)', 16]],
                ['EWS_WAKTU' => ['KPI Waktu: Rencana vs Perkiraan Selesai', 8], 'EWS_MUNDUR' => ['PSN dengan Jadwal Paling Mundur', 8], 'EWS_MILESTONE' => ['Capaian Milestone', 8]],
            ]],
            'critical-path' => ['kartu' => 'Kartu angka utama', 'md_lebar' => [], 'baris' => [
                ['CP_DAFTAR' => ['Critical Path Perlu Penanganan', 15], 'CP_PSN' => ['PSN dengan Critical Path Bermasalah', 9]],
                ['CP_KLASTER' => ['Status Critical Path per Klaster', 9], 'CP_ISU' => ['Isu Penghambat Critical Path', 15]],
            ]],
            'manfaat' => ['kartu' => 'Kartu angka utama', 'md_lebar' => [], 'baris' => [
                ['MD_KATEGORI' => ['Capaian Trisula Pembangunan per Kategori', 9], 'MD_SEBARAN' => ['Sebaran Capaian Manfaat PSN', 7], 'MD_DAMPAK_ASPEK' => ['Dampak Ekonomi & Sosial', 8]],
                ['MD_TERENDAH' => ['PSN dengan Capaian Manfaat Terendah', 13], 'MD_KLASTER' => ['Capaian Manfaat per Klaster', 11]],
            ]],
        ],
        // Menu yang dapat dicentang tersendiri per peran (izin menu.{kode}, penanda menu.diatur).
        // 'syarat' = izin modul yang tetap wajib dimiliki; peran yang belum pernah diatur membuka semua menu ini.
        'menu_atur' => [
            'pengisian' => ['label' => 'Pengisian & Verifikasi', 'syarat' => 'detail.input', 'syarat_label' => 'Detail Proyek & Pengisian tingkat Input'],
            'lapangan' => ['label' => 'Monitoring Lapangan', 'syarat' => 'risiko.lihat', 'syarat_label' => 'Risiko, Isu & Regulasi tingkat Lihat'],
            'peta' => ['label' => 'Peta Sebaran', 'syarat' => 'ringkasan.lihat', 'syarat_label' => 'Dashboard & Peta tingkat Lihat'],
            'kamus' => ['label' => 'Kamus Indikator', 'syarat' => null, 'syarat_label' => null],
        ],
        'peran_menu_ringkas' => [
            'Menteri' => ['menu' => ['/dashboard', '/laporan'], 'halaman_awal' => '/dashboard/pimpinan'],
        ],
        // Pengaturan > Peran & Hak Akses: label modul, menu yang dibuka, dan tingkat yang dipakai aplikasi.
        // Tingkat bersifat kumulatif (lihat < input < verifikasi < kelola); hanya tingkat di 'aksi' yang ditampilkan.
        'modul' => [
            'ringkasan' => ['label' => 'Dashboard & Peta', 'menu' => ['Dashboard', 'Peta Sebaran'], 'aksi' => ['lihat' => 'Melihat dashboard dan peta sebaran']],
            'portofolio' => ['label' => 'Profile PSN', 'menu' => ['Profile PSN'], 'aksi' => ['lihat' => 'Melihat daftar PSN dan profilnya']],
            'detail' => ['label' => 'Detail Proyek & Pengisian', 'menu' => ['Detail Proyek', 'Pengisian & Verifikasi (mulai tingkat Input)'], 'aksi' => [
                'lihat' => 'Melihat detail proyek', 'input' => 'Mengisi pemutakhiran per cut-off', 'verifikasi' => 'Memverifikasi isian', 'kelola' => 'Mengelola seluruh data proyek']],
            'perencanaan' => ['label' => 'Perencanaan', 'menu' => ['Perencanaan (usulan, penilaian, pleno)'], 'aksi' => [
                'lihat' => 'Melihat usulan dan penilaian', 'input' => 'Membuat usulan dan mengisi penilaian', 'verifikasi' => 'Memverifikasi penilaian', 'kelola' => 'Memfinalkan, pleno, dan rekomendasi']],
            'evaluasi' => ['label' => 'Evaluasi Status PSN', 'menu' => ['Evaluasi Status PSN'], 'aksi' => [
                'lihat' => 'Melihat pemantauan evaluasi', 'input' => 'Mengisi formulir dan kertas kerja', 'verifikasi' => 'Pengecekan dan analisis', 'kelola' => 'Menetapkan indikasi status']],
            'risiko' => ['label' => 'Risiko, Isu & Regulasi', 'menu' => ['Risiko, Isu & Regulasi'], 'aksi' => ['lihat' => 'Melihat register risiko dan isu', 'input' => 'Memperbarui pemantauan risiko, isu, dan debottlenecking (analisis & tindak lanjut)']],
            'kualitas' => ['label' => 'Kualitas Data', 'menu' => ['Kualitas Data'], 'aksi' => ['lihat' => 'Melihat keterisian dan kualitas data']],
            'laporan' => ['label' => 'Laporan', 'menu' => ['Laporan'], 'aksi' => ['lihat' => 'Melihat dan mengunduh laporan']],
            'info' => ['label' => 'Info PSN', 'menu' => ['Info PSN (berita, galeri foto, video)'], 'aksi' => ['lihat' => 'Membaca info PSN', 'kelola' => 'Menulis, menerbitkan, dan menghapus info']],
            'pengaturan' => ['label' => 'Pengaturan', 'menu' => ['Pengaturan (pengguna, peran, cut-off, master data, integrasi)'], 'aksi' => ['kelola' => 'Mengelola seluruh pengaturan aplikasi']],
        ],
    ],

    // Snapshot per cut-off.
    // Batas PHP untuk proses berat (ekspor/unggah Excel, peks3:terapkan, peks3:isi-cermin). Hosting cPanel
    // umumnya memory_limit 128M, tidak cukup untuk 380 PSN. Hanya dinaikkan, tidak pernah diturunkan.
    'proses_berat' => [
        'memori' => env('PROSES_BERAT_MEMORI', '1024M'),
        'waktu_detik' => (int) env('PROSES_BERAT_WAKTU_DETIK', 600),
    ],

    'snapshot' => [
        // Bila KP/RO hanya punya target volume tahunan (tanpa % rencana), rencana
        // s.d. bulan cut-off diasumsikan linear: bulan/12 x 100%. (Keputusan Q-04)
        'rencana_linear_jika_kosong' => true,
        // Bobot agregasi progres KP/RO ke tingkat PSN: 'pagu' (fallback sederhana) atau 'sederhana'.
        'bobot_progres_kegiatan' => 'pagu',
        // Target/Realisasi Anggaran bulanan di form SIRENDA diisi kumulatif s.d. bulan tersebut: snapshot memakai
        // isian bulan terakhir s.d. cut-off (false = isian per bulan dijumlahkan).
        'anggaran_bulanan_kumulatif' => true,
        // Satuan yang menandai kolom progres (persen), bukan volume output KP/RO (huruf kecil).
        'satuan_persen' => ['persen', '%', 'persentase'],
        // Jadwal bulanan (tanggal 1) membuat snapshot bulan lalu dan langsung menerbitkannya agar cut-off dashboard
        // selalu mutakhir; false = DRAFT, diterbitkan manual.
        'terbit_otomatis' => (bool) env('SNAPSHOT_TERBIT_OTOMATIS', true),
    ],

    // Kelompok pulau untuk peta ringkas dashboard (prefiks kode provinsi Kemendagri), urutan barat -> timur.
    'pulau' => [
        'Sumatera' => ['11', '12', '13', '14', '15', '16', '17', '18', '19', '21'],
        'Jawa' => ['31', '32', '33', '34', '35', '36'],
        'Bali & Nusa Tenggara' => ['51', '52', '53'],
        'Kalimantan' => ['61', '62', '63', '64', '65'],
        'Sulawesi' => ['71', '72', '73', '74', '75', '76'],
        'Maluku' => ['81', '82'],
        'Papua' => ['91', '92', '93', '94', '95', '96'],
    ],

    // Kelas ukuran simbol provinsi pada peta ringkas dashboard (jumlah PSN, batas bawah inklusif).
    // Dashboard "Ikhtisar Profile" (gaya paparan Bahan Rapat 16 Nov 2026). docs/kamus-indikator.md bagian Ikhtisar.
    'ikhtisar' => [
        // Wilayah paparan (slide 6). PSN dengan lokasi di tepat satu wilayah masuk wilayah itu; PSN di beberapa
        // wilayah atau tanpa lokasi masuk "Nasional & Lintas Pulau", sehingga jumlah seluruh wilayah = jumlah PSN.
        'wilayah' => [
            'Sumatera' => ['11', '12', '13', '14', '15', '16', '17', '18', '19', '21'],
            'Jawa' => ['31', '32', '33', '34', '35', '36'],
            'Kalimantan' => ['61', '62', '63', '64', '65'],
            'Sulawesi' => ['71', '72', '73', '74', '75', '76'],
            'Bali & Nusa Tenggara' => ['51', '52', '53'],
            'Maluku & Papua' => ['81', '82', '91', '92', '93', '94', '95', '96'],
        ],
        'wilayah_lintas' => 'Nasional & Lintas Pulau',

        // Porsi skema pendanaan 3 kelompok (slide 6), dari kode sumber dana PEKS3 (master DANA).
        // Hanya APBN/APBD = "APBN/APBD"; tanpa APBN/APBD = "Non-APBN"; campuran keduanya = "APBN & Non-APBN".
        'dana_pemerintah' => ['A', 'B'],
        'skema_tiga' => ['NON_APBN' => 'Non-APBN', 'CAMPURAN' => 'APBN & Non-APBN', 'APBN_APBD' => 'APBN/APBD', 'TANPA' => 'Belum ada data'],

        // Kebutuhan status PSN tahun berikutnya untuk PSN Kumulatif Selesai (slide 21): dibaca dari isian K/L di
        // SIRENDA PEKS3 (psn_kebutuhan jenis B -> psn_evaluasi_status). Pola diuji berurutan (TIDAK dulu);
        // teks yang tidak cocok atau kosong = Perlu konfirmasi. Bila kosong, dipakai isian D1 menu Evaluasi.
        'kebutuhan_status' => [
            'TIDAK' => ['/tidak\s+(lagi\s+)?(me(merlukan|mbutuhkan)|perlu|diperlukan|dibutuhkan)/iu', '/\btidak\s+perlu\b/iu', '/(bisa|dapat|diusulkan)\s+dikeluarkan/iu', '/keluar\s+dari\s+(status\s+)?psn/iu'],
            'MASIH' => ['/\bmasih\b/iu', '/\btetap\b/iu', '/\b(ber)?lanjut\b/iu', '/\bselanjutnya\b/iu', '/\b(diperlukan|dibutuhkan|memerlukan|membutuhkan|dipertahankan)\b/iu', '/sebagai\s+psn/iu'],
        ],
        'label_kebutuhan' => ['TIDAK' => 'Tidak lagi memerlukan status PSN', 'MASIH' => 'Masih memerlukan status PSN', 'KONFIRMASI' => 'Perlu konfirmasi'],

        // Target tahun selesai dibanding batas RPJMN 2025-2029 (slide 13, 25-31).
        'tahun_batas' => 2029,

        // Perjalanan daftar PSN dalam RKP (slide 4). Tahap bersejarah = angka dokumen resmi (tidak berubah);
        // dua tahap terakhir dihitung dari basis data: 'live' => 'daftar' (PSN bersumber RKP) dan 'proyeksi'.
        // Jumlah tahap maksimum di panel (daftar FINAL menu Perencanaan > Pemutakhiran RKP ditambahkan otomatis di akhir).
        'riwayat_rkp_maks' => 5,
        'riwayat_rkp' => [
            ['kode' => 'PERMENKO_12_2024', 'dasar' => 'Permenko Perekonomian 12/2024', 'judul' => 'Basis awal PSN dalam RKP', 'jumlah' => 228,
                'catatan' => 'proyek + 16 program (kumpulan proyek)', 'perubahan' => []],
            ['kode' => 'PERPRES_79_2025', 'dasar' => 'Perpres 79/2025', 'judul' => 'Pemutakhiran RKP 2025', 'jumlah' => null, 'catatan' => null,
                'perubahan' => [['+', 17, 'Direktif Presiden', 'MBG, Sekolah Rakyat, KDMP, Digitalisasi Pendidikan, Pengentasan Kemiskinan (+2), Pengelolaan Sampah Terpadu (+11)']]],
            ['kode' => 'PERPRES_117_2025', 'dasar' => 'Perpres 117/2025', 'judul' => 'RKP 2026', 'jumlah' => 267, 'catatan' => null,
                'perubahan' => [['+', 1, 'Direktif Presiden', 'Mobil Nasional'], ['+', 6, 'PSN baru non direktif', 'Propelan Merah Putih, Brass Mill dan Brass Cup, KSPEAN Papua Selatan, Pengembangan Sawit'],
                    ['+', 46, 'PSN carryover', 'Perincian kumpulan proyek Permenko 12/2024, antara lain KEK, Jalan Tol, KSPN'], ['-', 47, 'PSN dikeluarkan', 'Termasuk PIK 2 dan PSEL yang dipindah ke Direktif Presiden']]],
            ['kode' => 'PERPRES_68_2026', 'dasar' => 'Perpres 68/2026', 'judul' => 'Pemutakhiran RKP 2026', 'jumlah' => 298, 'live' => 'daftar', 'catatan' => '31 program (141 sub proyek), 157 proyek',
                'perubahan' => [['+', 8, 'Direktif Presiden', 'MBG (+1 sub proyek), Pengelolaan Sampah Terpadu (+3), Tata Kelola Agribisnis Kelapa Sawit (3), Motor Listrik Nasional'],
                    ['+', 53, 'PSN baru non direktif', 'Antara lain PKPN Program 3 Juta Rumah (14 proyek), Daging Sapi'], ['+', 12, 'PSN carryover', 'Antara lain perincian kumpulan KEK'],
                    ['-', 42, 'PSN dikeluarkan', 'Termasuk 2 PSN Direktif Presiden (PSEL Manado, penggabungan PSEL Tangerang dan Tangsel) dan penggabungan PSN Kemhan']]],
            // Tahap 'live' => 'proyeksi' (jumlah dihitung dari usulan berekomendasi final & PSN keluar) tetap didukung bila diperlukan lagi.
            ['kode' => 'PERPRES_109_2026', 'dasar' => 'Perpres 109/2026', 'judul' => 'RKP 2027', 'jumlah' => 302, 'catatan' => '298 PSN carry over dari Perpres 68/2026',
                'perubahan' => [['+', 5, 'PSN baru', 'PKPN Kampung Nelayan Merah Putih; PKPN Modernisasi Kapal Perikanan; Pembangunan Pelabuhan Perikanan Nusantara Pengambengan; Kawasan Industri Fasilitas Pengolahan dan Pemurnian Komoditas Bauksit; Rehabilitasi Hutan dan Lahan pada DTA Waduk Mrica/DAS Serayu'],
                    ['-', 1, 'PSN dikeluarkan', 'LNG Kupang']]],
        ],
    ],

    'peta_kelas' => [
        ['min' => 51, 'label' => '> 50 PSN'],
        ['min' => 21, 'label' => '21 – 50 PSN'],
        ['min' => 6, 'label' => '6 – 20 PSN'],
        ['min' => 1, 'label' => '1 – 5 PSN'],
    ],

    // Jumlah baris panel ringkas dashboard.
    'dashboard_top' => ['direktorat' => 5, 'dp_proyek' => 6],

    // Menu Info PSN (berita, galeri, video sematan). Host iframe sematan = CSP frame-src; gambar pratinjau YouTube = img-src.
    'info' => [
        'per_halaman' => 12,
        'foto_maks_kb' => 5120,
        'foto_maks_jumlah' => 40,
        'foto_ekstensi' => ['jpg', 'jpeg', 'png', 'webp'],
        'frame_src' => ['https://www.youtube-nocookie.com', 'https://player.vimeo.com', 'https://www.instagram.com', 'https://www.tiktok.com',
            'https://www.facebook.com', 'https://drive.google.com'],
        'img_src' => ['https://i.ytimg.com'],
    ],

    // Perencanaan > impor Lembar Monitoring Penilaian Proyek PSN (Excel tim perencanaan). Lihat docs/lembar-monitoring.md.
    'lembar_monitoring' => [
        'tahun_rkp' => (int) env('PERENCANAAN_TAHUN_RKP', 2027),
        'sheet' => 'Monitoring Sheet',
        // Bagian lembar -> kelompok (teks judul bagian diawali huruf berikut).
        'kelompok' => ['A' => 'USULAN_BARU', 'B' => 'PENDING'],
        'label_kelompok' => ['USULAN_BARU' => 'Usulan baru', 'PENDING' => 'Pending'],
        // Nama provinsi pada lembar yang berbeda dengan ref_wilayah.
        'alias_provinsi' => ['nanggroe aceh darussalam' => '11', 'aceh' => '11', 'yogyakarta' => '34', 'di yogyakarta' => '34', 'jakarta' => '31'],
        'jenis_pengusul' => ['k/l' => 'KL', 'kl' => 'KL', 'bumn/swasta' => 'BUMN_SWASTA', 'bumn' => 'BUMN_SWASTA', 'swasta' => 'BUMN_SWASTA', 'pemda' => 'PEMDA', 'pemerintah daerah' => 'PEMDA'],
        // Klaster yang dianggap proyek infrastruktur (kriteria kondisional INFRASTRUKTUR).
        'pola_infrastruktur' => '/konektivitas|infrastruktur|perumahan|swasembada air|swasembada energi/i',
    ],

    // Dashboard > Pemantauan Pelaksanaan (tampilan pengambilan keputusan pimpinan). Lihat docs/kamus-indikator.md.
    'pelaksanaan' => [
        // Daftar Perhatian Pimpinan: skor = jumlah bobot alasan; investasi = bobot x peringkat persentil nilai investasi.
        'prioritas' => [
            'jumlah' => 10,
            'bobot' => [
                'TERLAMBAT' => 40, 'BERISIKO' => 20, 'TANPA_DATA' => 10,
                'risiko_sangat_tinggi' => 25, 'risiko_tinggi' => 15,
                'isu_jalur_kritis' => 15, 'isu_banyak' => 10, 'investasi' => 20,
            ],
            'isu_banyak_min' => 5,              // isu terbuka >= n => alasan "Isu menumpuk"
            'investasi_besar_persentil' => 90,  // persentil >= n => alasan "Investasi besar"
        ],
        // Matriks status: n klaster terbanyak, sisanya digabung "Lainnya".
        'matriks_top_n' => null,     // null = semua klaster resmi ditampilkan (tanpa baris "Lainnya")
        // Kepatuhan pelaporan: n K/L terendah yang ditampilkan (CSV memuat semua).
        'kepatuhan_top_n' => 8,
        // Pergerakan status: n PSN memburuk/berhenti melapor yang ditampilkan (investasi terbesar dulu).
        'pergerakan_top_n' => 4,
        // Kategori hambatan isu: pola regex atas uraian + kebutuhan dukungan, urutan = prioritas (pertama cocok).
        'kategori_isu' => [
            'LAHAN' => ['label' => 'Lahan', 'pola' => '/lahan|tanah|pembebasan|bidang|penlok|ganti rugi|konsinyasi|relokasi|kawasan hutan|ppkh|okupasi/i'],
            'PERIZINAN' => ['label' => 'Perizinan & regulasi', 'pola' => '/izin|perizinan|amdal|persetujuan|rekomendasi|regulasi|perpres|permen|perda|peraturan|kebijakan|tata ruang|rtrw|rdtr|kkpr|statuta|penetapan/i'],
            'PENDANAAN' => ['label' => 'Pendanaan', 'pola' => '/dana|pendanaan|anggaran|pembiayaan|biaya|investor|mitra|kpbu|apbn|harga|tarif|blokir/i'],
            'SOSIAL' => ['label' => 'Sosial & lingkungan', 'pola' => '/warga|masyarakat|sosial|demo|penolakan|adat|konflik|lingkungan|banjir|limbah/i'],
            'TEKNIS' => ['label' => 'Teknis & infrastruktur pendukung', 'pola' => '/teknis|konstruksi|desain|\bded\b|kontraktor|material|jaringan|listrik|gas|air baku|akses|jalan|transmisi|interkoneksi/i'],
        ],
        'kategori_isu_lainnya' => 'Lainnya',
    ],

    // Integrasi usulan PSN dengan aplikasi permohonan Dit. PSI (Fase 8). Lihat docs/integrasi-psi.md.
    // Form Pengendalian PSN (cetak per PSN; /proyek/{id}/form-pengendalian). Isian terisi dari data SIRENDA,
    // sisanya dilengkapi PIC. Teks batas pengembalian diubah per putaran evaluasi.
    'form_pengendalian' => [
        'batas_kembali' => env('FORM_PENGENDALIAN_BATAS', 'Selasa, 17 November 2026'),
        // Templat Word resmi untuk unduhan .docx terisi (FormPengendalianWord). Ganti berkas ini tiap putaran form baru.
        'templat_word' => resource_path('templates/form-pengendalian-psn.docx'),
        // ref_status_psn.kode -> tahapan butir B1.
        'tahapan' => ['5' => 'PENYIAPAN', '4' => 'TRANSAKSI', '3' => 'KONSTRUKSI', '2' => 'BEROPERASI_SEBAGIAN', '1' => 'KUMULATIF_SELESAI'],
        'maks_isu' => 10,          // isu terbuka yang dicetak di C2 (jalur kritis dulu, lalu tenggat terdekat)
        'baris_isu_kosong' => 2,   // baris kosong tambahan di C2 untuk diisi PIC
        'baris_lampiran' => 8,
        // B2 "Output utama": volume KP/RO dijumlahkan per satuan; satuan terbanyak dicetak, sisanya diringkas.
        'output_satuan_maks' => 6,
        // A12 Jenis PSN bawaan per kode klaster (fisik = aset terbangun, nonfisik = layanan/program/kelembagaan).
        // Klaster yang tidak tercantum: kedua versi B2/B3 dicetak. Pilihan di form (?jenis=) selalu diutamakan.
        'jenis_per_klaster' => [
            'R.2' => 'fisik', 'R.3' => 'fisik', 'R.4' => 'fisik', 'R.5' => 'fisik', 'R.6' => 'fisik', 'R.7' => 'fisik',
            'R.8' => 'fisik', 'R.9' => 'fisik', 'R.10' => 'fisik', 'R.11' => 'fisik', 'R.12' => 'fisik',
            'DP' => 'nonfisik', 'R.1' => 'nonfisik', 'R.13' => 'nonfisik',
        ],
    ],

    // ETL dari SIRENDA lama (legacy:import).
    'legacy' => [
        // Koreksi tahun realisasi bulanan KP/RO (psn_kegiatan_detil). Aplikasi lama menyimpan seluruh baris
        // dengan tahun 2029 (dump 7 & 28 Okt 2026), padahal isiannya realisasi 2026 (dibuat Sep-Okt 2026,
        // terisi s.d. bulan berjalan). Setiap baris yang dikoreksi dicatat di laporan ETL. Kosongkan [] untuk mematikan.
        // Isian penanda "tidak ada" (bukan data sungguhan) pada uraian risiko & nama regulasi: dilewati saat impor
        // dan dicatat di laporan ETL. Contoh: "Belum ada", "Tidak ada kebutuhan regulasi tambahan", "Test".
        // Target/realisasi anggaran rincian KP/RO (psn_kegiatan_detil*) diisi dalam juta Rupiah di SIRENDA.
        // Nilai >= batas ini dianggap sudah dalam Rupiah (Rp 1.000 T per KP/RO per bulan tidak wajar).
        'anggaran_detil_juta' => true,
        'anggaran_detil_maks_juta' => 1e9,
        'penanda_kosong' => ['/^(belum|tidak)\s+ada\b/iu', '/^test(ing)?$/iu'],
        'koreksi_tahun_kegiatan_detil' => [2029 => 2026],
    ],

    // Filter "Kementerian/Lembaga": unit pengampu berjenis berikut dikelompokkan ke kementerian/lembaga induknya.
    // Nama induk diturunkan dari nama unit (bagian setelah koma terakhir bila berupa nama K/L; "Menteri X" -> "Kementerian X";
    // awalan "Kepala " dibuang), lalu disatukan dengan aturan regex di bawah (dicek pada nama unit, lalu nama turunan).
    'kementerian' => [
        'jenis_unit' => ['KL'],
        'aturan' => [
            '/^B?BWS\b/i' => 'Kementerian Pekerjaan Umum',
            '/\bBP BUMN\b|^Badan Pengaturan BUMN/i' => 'Badan Pengaturan BUMN',
            '/^Kement(erian|eiran) Investasi dan Hilirisasi/i' => 'Kementerian Investasi dan Hilirisasi/BKPM',
            '/^Kementerian Koordinator Bidang Perekonomian/i' => 'Kementerian Koordinator Bidang Perekonomian',
            '/^Kementerian Lingkungan Hidup/i' => 'Kementerian Lingkungan Hidup',
            '/^Kemendagri$/i' => 'Kementerian Dalam Negeri',
        ],
    ],
    'psi' => [
        // Autentikasi utama: JWT RS256 ditandatangani kunci privat klien PSI, diverifikasi dengan kunci publiknya.
        // PSI_KUNCI_PUBLIK = path berkas PEM (relatif terhadap root proyek atau absolut), mis. storage/app/private/kunci/psi-public.pem.
        'client_id' => env('PSI_CLIENT_ID'),
        'kunci_publik' => env('PSI_KUNCI_PUBLIK'),
        'jwt_audiens' => env('PSI_JWT_AUDIENS'),   // bila diisi dan token membawa "aud", nilainya harus sama
        'jwt_umur_maks_detik' => 300,              // exp - iat maksimum
        'jwt_toleransi_detik' => 60,               // toleransi selisih jam server
        // Alternatif/transisi: token statis (Authorization: Bearer ...). Keduanya kosong = API masuk nonaktif (503).
        'token_masuk' => env('PSI_TOKEN_MASUK'),
        // Pembatasan alamat IP pemanggil (pisahkan dengan koma); kosong = tidak dibatasi.
        'ip_diizinkan' => array_filter(array_map('trim', explode(',', (string) env('PSI_IP_DIIZINKAN', '')))),
        // API SIF (Portal PSN dan KPBU, Dit. PSI): SIRENDA (PMO) MENGAMBIL usulan dan MENGIRIM hasil penilaian.
        // Spesifikasi: "Dokumen Integrasi API Usulan PSN untuk PMO" v1.3 (13 Okt 2026). Lihat docs/integrasi-psi.md.
        'sif' => [
            'url' => env('SIF_BASE_URL'),          // https://<host-sif>/api/v1/external/usulan-psn
            'api_key' => env('SIF_API_KEY'),       // header X-API-Key
            'client_id' => env('SIF_CLIENT_ID'),   // header X-Client-Id
            // Kunci publik RSA untuk membungkus kunci sesi (X-Session-Key). Kunci privat TIDAK diperlukan SIRENDA.
            'kunci_publik' => env('SIF_KUNCI_PUBLIK', 'storage/app/private/kunci/sif-public.pem'),
            'timeout_detik' => 30,
            'per_halaman' => 100,                  // maks. 100 menurut SIF
            // Tahun RKP usulan (SIF tidak mengirimkannya). Kosong = tahun submitted_at + 1.
            'tahun_rkp' => env('SIF_TAHUN_RKP'),
            // Ambil usulan otomatis setiap jam (scheduler). Bisa juga manual: php artisan psi:sinkron.
            'sinkron_otomatis' => (bool) env('SIF_SINKRON_OTOMATIS', false),
            // Status usulan_psns.status di SIF (ERD 18 Des 2026 §3); hanya submitted/under_review/pmo_assessed yang terlihat di API.
            'status_dikenal' => ['submitted', 'under_review', 'pmo_assessed', 'revision_needed', 'approved', 'rejected'],
            'status_label' => [
                'submitted' => 'Diajukan (siap dinilai)', 'under_review' => 'Ditinjau SIF', 'pmo_assessed' => 'Sudah dinilai Dashboard PSN',
                'revision_needed' => 'Dikembalikan untuk revisi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak',
                // Penanda dashboard (bukan status SIF): usulan tidak lagi muncul di daftar/detail API SIF untuk PMO.
                'tidak_terlihat' => 'Tidak terlihat di API SIF',
            ],
            // Kode profil_psn.sumber_pembiayaan SIF -> label. Kosong = ditampilkan sebagai kode (menunggu konfirmasi Dit. PSI, Q-26).
            'sumber_pembiayaan' => [],
            // Isian data_umum.infomemo (profil proyek) yang disimpan dan ditampilkan, berurutan.
            'infomemo' => [
                'subjudul' => 'Subjudul', 'deskripsi_singkat' => 'Deskripsi singkat', 'tujuan_dan_manfaat_proyek' => 'Tujuan dan manfaat proyek',
                'output_yang_dihasilkan' => 'Output yang dihasilkan', 'lingkup_pekerjaan' => 'Lingkup pekerjaan', 'pihak_terkait_dan_perannya' => 'Pihak terkait dan perannya',
                'prioritas_nasional' => 'Prioritas nasional', 'program_prioritas' => 'Program prioritas', 'kegiatan_prioritas' => 'Kegiatan prioritas',
                'trisula_sdm' => 'Trisula: SDM', 'trisula_ekonomi' => 'Trisula: pertumbuhan ekonomi', 'trisula_kemiskinan' => 'Trisula: pengentasan kemiskinan',
                'estimasi_opex' => 'Estimasi OPEX', 'eirr' => 'EIRR', 'firr' => 'FIRR', 'npv' => 'NPV', 'bcr' => 'BCR',
                'dukungan_diperlukan' => 'Dukungan yang diperlukan', 'hal_yang_diperhatikan' => 'Hal yang perlu diperhatikan',
            ],
            // Isian yang dapat diberi catatan PMO (field_notes pada POST /{kode}/penilaian): path SIF => label. Path lain di bawah
            // data_umum.*, rincian_usulan.*, rincian_tambahan.*, kesiapan.*, profil_psn.*, surat.*, proyek.* juga diterima.
            'catatan_isian' => [
                'data_umum.nama_usulan_psn' => 'Nama usulan PSN', 'data_umum.klaster' => 'Klaster', 'data_umum.sektor' => 'Sektor', 'data_umum.jenis_psn' => 'Jenis PSN',
                'profil_psn.pemrakarsa' => 'Pemrakarsa', 'profil_psn.penanggung_jawab' => 'Penanggung jawab', 'profil_psn.sumber_pembiayaan' => 'Sumber pembiayaan',
                'profil_psn.nilai_investasi_miliar' => 'Nilai investasi', 'profil_psn.provinsi' => 'Provinsi',
                'data_umum.infomemo.deskripsi_singkat' => 'Infomemo: deskripsi singkat', 'data_umum.infomemo.tujuan_dan_manfaat_proyek' => 'Infomemo: tujuan dan manfaat',
                'data_umum.infomemo.output_yang_dihasilkan' => 'Infomemo: output', 'data_umum.infomemo.lingkup_pekerjaan' => 'Infomemo: lingkup pekerjaan',
                'data_umum.infomemo.eirr' => 'Infomemo: EIRR', 'data_umum.infomemo.firr' => 'Infomemo: FIRR', 'data_umum.infomemo.npv' => 'Infomemo: NPV', 'data_umum.infomemo.bcr' => 'Infomemo: BCR',
                'data_umum.infomemo.dukungan_diperlukan' => 'Infomemo: dukungan diperlukan',
                'rincian_usulan.kriteria_utama' => 'Kriteria utama', 'rincian_usulan.kriteria_pendukung' => 'Kriteria pendukung', 'rincian_usulan.kriteria_kesiapan' => 'Kriteria kesiapan',
                'rincian_tambahan.capex' => 'CAPEX', 'rincian_tambahan.opex' => 'OPEX', 'rincian_tambahan.target_penyelesaian' => 'Target penyelesaian',
                'kesiapan.jalur_kritis' => 'Jalur kritis', 'kesiapan.struktur_kelembagaan' => 'Struktur kelembagaan', 'kesiapan.manajemen_risiko' => 'Manajemen risiko',
            ],
            'catatan_maks' => 5000,       // field_notes & review_note (SIF: maks. 5.000 karakter)
            // Jalur kritis usulan SIF -> butir critical path PSN hasil penetapan (Dashboard > Critical Path). Hanya kegiatan kritis=true.
            'cp_dari_sif' => true,
            // Jenis lampiran SIF -> jenis dokumen SIRENDA + judul.
            'jenis_lampiran' => [
                'surat_persetujuan_menteri' => ['SURAT_PENGUSULAN', 'Surat Persetujuan Menteri'],
                'surat_rekomendasi' => ['SURAT_PENGUSULAN', 'Surat Rekomendasi'],
                'studi_kelayakan' => ['LAMPIRAN', 'Studi Kelayakan'],
                'prastudi_kelayakan' => ['LAMPIRAN', 'Prastudi Kelayakan'],
                'amdal' => ['LAMPIRAN', 'AMDAL'],
                'ded' => ['LAMPIRAN', 'DED'],
                'andalalin' => ['LAMPIRAN', 'Andalalin'],
                'dokumen_teknis' => ['LAMPIRAN', 'Dokumen Teknis'],
                'surat_komitmen' => ['LAMPIRAN', 'Surat Komitmen'],
                'lainnya' => ['LAMPIRAN', 'Lampiran Lainnya'],
            ],
        ],
        // Rekomendasi resmi hanya dapat ditetapkan setelah keputusan pleno dicatat.
        'wajib_pleno_sebelum_rekomendasi' => true,
        // Pemetaan "Jenis Instansi" PSI -> usulan_psn.jenis_pengusul (pencocokan teks tanpa beda huruf besar/kecil).
        'jenis_instansi' => [
            'kementerian/lembaga' => 'KL', 'kementerian' => 'KL', 'lembaga' => 'KL', 'kl' => 'KL', 'kementerian_lembaga' => 'KL',
            'pemerintah daerah' => 'PEMDA', 'pemerintah_daerah' => 'PEMDA', 'pemda' => 'PEMDA', 'provinsi' => 'PEMDA', 'kabupaten/kota' => 'PEMDA',
            'bumn' => 'BUMN_SWASTA', 'bumd' => 'BUMN_SWASTA', 'badan usaha' => 'BUMN_SWASTA', 'swasta' => 'BUMN_SWASTA', 'bumn/swasta' => 'BUMN_SWASTA',
        ],
        // "Jenis PSN" PSI yang dianggap infrastruktur (sub-kriteria KK3-KK4 berlaku).
        'jenis_psn_infrastruktur' => ['infrastruktur', 'psn infrastruktur'],
        'keputusan_pleno' => [
            'DISETUJUI' => 'Disetujui untuk direkomendasikan',
            'DISETUJUI_CATATAN' => 'Disetujui dengan catatan',
            'DITUNDA' => 'Ditunda / perlu kelengkapan',
            'DITOLAK' => 'Tidak disetujui',
        ],
    ],

    // Keamanan HTTP. CSP dapat dimatikan sementara (CSP_AKTIF=false) bila mengganggu integrasi.
    'keamanan' => [
        'csp' => (bool) env('CSP_AKTIF', true),
    ],

    // Pengisian & verifikasi pemutakhiran per PSN per cut-off (Fase 7).
    'pengisian' => [
        // Batas pengisian default = tanggal cut-off + N hari bila periode_cutoff.batas_pengisian kosong.
        'batas_hari_setelah_cutoff' => 10,
        // Pengajuan ditolak bila ada KP/RO bertarget tahun berjalan tanpa realisasi % periode ini.
        'wajib_realisasi_semua_ro' => true,
        // Bukti dukung: disimpan di disk 'public' folder bukti/{psn_id}; ukuran maksimum (KB) & ekstensi.
        'bukti_maks_kb' => 10240,
        'bukti_ekstensi' => ['pdf', 'jpg', 'jpeg', 'png'],
        'status_perlakuan' => ['BELUM' => 'Belum dilaksanakan', 'BERJALAN' => 'Sedang berjalan', 'SELESAI' => 'Selesai'],
        'status_isu' => ['TERBUKA' => 'Terbuka', 'PROSES' => 'Dalam proses', 'SELESAI' => 'Selesai'],
    ],

    // Peta sebaran. GeoJSON provinsi belum ditetapkan (Q-12): bila berkas berikut ada,
    // halaman /peta menampilkan choropleth (properti kode provinsi = 'kode_prop');
    // jika tidak, simbol lingkaran proporsional di titik tengah provinsi.
    // Laporan Presiden (menu Laporan): ringkasan eksekutif 1–2 halaman per cut-off + lampiran per PSN prioritas.
    // Unduh PDF (/laporan/presiden.pdf) dan Word (/laporan/presiden.docx). Angka dibaca dari snapshot cut-off.
    'laporan_presiden' => [
        'judul' => 'Laporan Perkembangan Proyek Strategis Nasional',
        'kepada' => 'Presiden Republik Indonesia',
        'dari' => 'Menteri PPN/Kepala Bappenas',
        'tempat' => 'Jakarta',
        'keputusan_top_n' => 10,      // isu yang membutuhkan keputusan pimpinan (hanya isu yang mencantumkan kebutuhan dukungan)
        'keputusan_per_psn_maks' => 1, // isu teratas per PSN pada daftar keputusan (isu lain tetap di lampiran PSN)
        'peresmian_top_n' => 10,      // daftar PSN selesai/siap diresmikan
        'siap_resmi_persen' => 90,    // progres fisik ≥ nilai ini (belum berstatus selesai) = siap diresmikan
        'lampiran_maks' => 10,        // lampiran per PSN prioritas (PSN kritis K4, indikasi pendanaan terbesar dulu)
        'lampiran_isu_maks' => 5,
        'lintas_kl_min' => 2,         // kategori hambatan dianggap lintas K/L bila dialami ≥ n K/L
        'teks_maks' => 200,           // pemotongan uraian isu/dukungan agar ringkasan tetap 1–2 halaman
        'peta_label_top_n' => 8,      // provinsi berlabel pada peta gelembung
    ],

    // Debottlenecking (konsep §6.5.4, BR-10): rantai Isu → Akar Masalah → Dampak → Rekomendasi → PIC → Target → Status → Penyelesaian.
    'debottlenecking' => [
        'status_tindak_lanjut' => ['RENCANA' => 'Rencana', 'PROSES' => 'Dalam proses', 'SELESAI' => 'Selesai', 'BATAL' => 'Dibatalkan'],
        'tindak_lanjut_maks' => 20,    // aksi per isu
        'teks_maks' => 2000,           // panjang maksimum isian teks
    ],

    // Matriks Daftar PSN (konsep §6.10): kolom waktu, biaya, manfaat, isu, tindak lanjut, keberlanjutan di Profile PSN & ekspornya.
    'matriks' => [
        'kode_status_selesai' => '1',  // ref_status_psn.kode "Selesai" (status waktu = Selesai)
        'manfaat_capaian_maks' => 100, // capaian per indikator manfaat dibatasi agar satu indikator tidak mendominasi rata-rata
        'manfaat_baik_min' => 90,      // capaian manfaat ≥ nilai ini = hijau
        'manfaat_waspada_min' => 60,   // ≥ nilai ini = kuning; di bawahnya merah
    ],

    // Early Warning System 4 level (konsep §6.12) dan KPI Waktu (§6.11.3). Level PSN = level tertinggi dari aturan
    // yang terpenuhi; tanpa aturan terpenuhi = HIJAU. Ambang jumlah: nilai >= ambang memberi level tersebut.
    'ews' => [
        'level' => [
            'HIJAU' => ['label' => 'Hijau', 'kondisi' => 'Sesuai rencana', 'tindakan' => 'Monitoring'],
            'KUNING' => ['label' => 'Kuning', 'kondisi' => 'Potensi deviasi', 'tindakan' => 'Perhatian'],
            'ORANYE' => ['label' => 'Oranye', 'kondisi' => 'Deviasi signifikan', 'tindakan' => 'Intervensi'],
            'MERAH' => ['label' => 'Merah', 'kondisi' => 'Kondisi kritis', 'tindakan' => 'Eskalasi'],
        ],
        'aturan' => [
            // Progres di bawah rencana: status Berisiko = Kuning, deviasi <= oranye_deviasi = Oranye, status Terlambat = Merah.
            'progres' => ['label' => 'Progres di bawah rencana', 'oranye_deviasi' => -10],
            'tanpa_data' => ['label' => 'Tidak ada pembaruan progres', 'level' => 'KUNING'],
            // Perkiraan selesai mundur dari target (bulan); melewati target tahun selesai = level lewat_target.
            'waktu' => ['label' => 'Jadwal penyelesaian mundur', 'kuning' => 1, 'oranye' => 6, 'merah' => 12, 'lewat_target' => 'MERAH'],
            'milestone' => ['label' => 'Milestone terlambat', 'kuning' => 1, 'oranye' => 2, 'merah' => 4],
            // Level risiko tertinggi pada snapshot (label config risiko.level) => level EWS.
            'risiko' => ['label' => 'Risiko tinggi', 'peta' => ['Tinggi' => 'ORANYE', 'Sangat Tinggi' => 'MERAH']],
            'isu' => ['label' => 'Isu melewati tenggat', 'kuning' => 1, 'oranye' => 3, 'merah' => 5],
            'tindak_lanjut' => ['label' => 'Tindak lanjut melewati target', 'kuning' => 1, 'oranye' => 3, 'merah' => 5],
        ],
        'eskalasi_oranye' => 3,        // >= n aturan berlevel Oranye/Merah sekaligus => Merah (eskalasi)
        'daftar_top_n' => 12,          // daftar peringatan di dashboard
        'mundur_top_n' => 8,           // PSN dengan perkiraan selesai paling mundur
        // Perkiraan selesai bila Evaluasi Status PSN belum mengisi D3: proyeksi linier laju progres fisik
        // dari maksimal n cut-off terbit terakhir; laju <= 0 atau sisa > batas bulan = tidak dapat diproyeksikan.
        'proyeksi_cutoff' => 6,
        'proyeksi_maks_bulan' => 240,
        'status_waktu' => [
            'SELESAI' => 'Selesai', 'SESUAI' => 'Sesuai jadwal', 'MUNDUR' => 'Perkiraan mundur', 'LEWAT_TARGET' => 'Melewati target',
            'TANPA_PROYEKSI' => 'Belum dapat diproyeksikan', 'TANPA_TARGET' => 'Target belum diisi',
        ],
    ],

    // Dashboard > Manfaat & Dampak (konsep §6.11.5–6.11.6, BR-07). Ambang capaian memakai 'matriks' di atas.
    'manfaat_dampak' => [
        'terendah_top_n' => 8,         // PSN dengan capaian manfaat terendah yang ditampilkan
        'klaster_top_n' => 8,          // klaster teratas (jumlah PSN) di panel capaian per klaster
        'teks_maks' => 3000,           // panjang maksimum isian uraian dampak
        'tahun_mundur' => 5,           // pilihan tahun penilaian: tahun berjalan - n s.d. tahun berjalan
        // Aspek KPI Dampak: kolom dampak_psn => label
        'aspek' => [
            'dampak_ekonomi' => 'Dampak ekonomi',
            'dampak_sosial' => 'Dampak sosial',
            'kontribusi_nasional' => 'Kontribusi pembangunan nasional',
            'prioritas_wilayah' => 'Keterkaitan prioritas wilayah',
        ],
        // Hasil sampling penilaian manfaat PSN terhadap Trisula pembangunan
        'penilaian' => ['TINGGI' => 'Tinggi', 'SEDANG' => 'Sedang', 'RENDAH' => 'Rendah'],
    ],

    // Laporan Semester PSN (konsep §6.5.5/§6.22/§6.29): rekap kinerja Semester I (Jan–Jun) / II (Jul–Des).
    // Posisi akhir = cut-off terbit terakhir dalam semester; pembanding = cut-off terbit terakhir sebelum semester.
    // Bukti dokumen per PSN (§6.17). Berkas disimpan di disk privat dan hanya diunduh lewat rute berizin (cakupan PSN).
    'dokumen' => [
        'disk' => 'local',
        'folder' => 'dokumen',
        'maks_kb' => 20480,
        'maks_berkas' => 10,                 // berkas per sekali unggah
        'ekstensi' => ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'],
        'tampil_inline' => ['pdf', 'jpg', 'jpeg', 'png'],
        'jenis' => [
            'PERENCANAAN' => 'Dokumen perencanaan',
            'LAPORAN_PROGRES' => 'Laporan progres',
            'LAPORAN_MONITORING' => 'Laporan monitoring',
            'BERITA_ACARA' => 'Berita acara',
            'VERIFIKASI' => 'Dokumen verifikasi',
            'FOTO_LAPANGAN' => 'Foto lapangan',
            'REKOMENDASI' => 'Rekomendasi',
            'TINDAK_LANJUT' => 'Bukti tindak lanjut',
            'PENDUKUNG' => 'Dokumen pendukung',
        ],
    ],

    // Monitoring lapangan (§6.16): kunjungan → verifikasi → temuan → isu/tindak lanjut.
    'monitoring_lapangan' => [
        'hasil_verifikasi' => [
            'SESUAI' => ['label' => 'Sesuai laporan', 'nada' => 'ON_TRACK'],
            'SEBAGIAN' => ['label' => 'Sebagian sesuai', 'nada' => 'BERISIKO'],
            'TIDAK_SESUAI' => ['label' => 'Tidak sesuai', 'nada' => 'TERLAMBAT'],
        ],
        'teks_maks' => 5000,
        'per_halaman' => 25,
        'tahun_mundur' => 5,
    ],

    // Panduan & SOP (halaman /panduan): dokumen serah terima dibaca dari folder docs/. 'izin' null = semua pengguna.
    'panduan' => [
        'dokumen' => [
            'sop-penggunaan' => ['judul' => 'SOP Penggunaan Dashboard', 'berkas' => 'docs/sop-penggunaan.md', 'ringkas' => 'Pemanfaatan dashboard per peran: pimpinan, PMO, direktorat sektor, operator K/L.', 'izin' => null],
            'sop-pemutakhiran-data' => ['judul' => 'SOP Pemutakhiran Data', 'berkas' => 'docs/sop-pemutakhiran-data.md', 'ringkas' => 'Siklus bulanan pengisian, verifikasi, cut-off, penerbitan, dan koreksi data.', 'izin' => null],
            'tata-kelola-data' => ['judul' => 'Tata Kelola Data', 'berkas' => 'docs/tata-kelola-data.md', 'ringkas' => 'Prinsip, peran tata kelola (Data Owner s.d. Decision Maker), RACI, dan dimensi kualitas data.', 'izin' => null],
            'akses-peran' => ['judul' => 'Panduan Akses per Peran', 'berkas' => 'docs/panduan-akses-peran.md', 'ringkas' => 'Cara masuk, menu, dan alamat halaman yang dapat dibuka setiap peran.', 'izin' => null],
            'kamus-indikator' => ['judul' => 'Kamus Indikator', 'berkas' => 'docs/kamus-indikator.md', 'ringkas' => 'Definisi, rumus, dan sumber setiap indikator dashboard.', 'izin' => null],
            'dokumen-lapangan' => ['judul' => 'Bukti Dokumen & Monitoring Lapangan', 'berkas' => 'docs/dokumen-monitoring-lapangan.md', 'ringkas' => 'Unggah bukti berjenis dan alur kunjungan lapangan → temuan → isu.', 'izin' => null],
            'kabupaten-kota' => ['judul' => 'Tingkat Kabupaten/Kota', 'berkas' => 'docs/kabupaten-kota.md', 'ringkas' => 'Titik lokasi proyek, peta titik, daftar kab/kota, dan kolom wilayah di matriks.', 'izin' => null],
            'gap-analisis' => ['judul' => 'Gap Analisis & Capaian Trisula', 'berkas' => 'docs/gap-analisis.md', 'ringkas' => 'Rasio target–realisasi RO, anggaran, dan indikator Trisula per PSN; isian analisis gap.', 'izin' => null],
            'ringkasan-pimpinan' => ['judul' => 'Ringkasan Pimpinan', 'berkas' => 'docs/ringkasan-pimpinan.md', 'ringkas' => 'Tampilan satu layar untuk top level (Menteri/pimpinan) dan cara menyesuaikannya atas masukan pimpinan.', 'izin' => null],
            'critical-path-dashboard' => ['judul' => 'Critical Path di Dashboard', 'berkas' => 'docs/critical-path-dashboard.md', 'ringkas' => 'Status critical path pelaksanaan per cut-off dari SIRENDA: jadwal bulanan, progres, dan isu penghambat.', 'izin' => null],
            'jalur-kritis-perencanaan' => ['judul' => 'Jalur Kritis Tahap Perencanaan', 'berkas' => 'docs/jalur-kritis-perencanaan.md', 'ringkas' => 'Titik kesiapan pra-konstruksi per usulan, prakiraan mulai, dan uji KU3.', 'izin' => null],
            'debottlenecking' => ['judul' => 'Debottlenecking Isu', 'berkas' => 'docs/debottlenecking.md', 'ringkas' => 'Alur analisis isu dan aksi tindak lanjut.', 'izin' => null],
            'panduan-administrator' => ['judul' => 'Panduan Administrator', 'berkas' => 'docs/panduan-administrator.md', 'ringkas' => 'Pengguna & peran, cut-off, integrasi, cadangan, pembaruan, dan penanganan masalah.', 'izin' => 'pengaturan.kelola'],
        ],
    ],

    // Pemetaan peran tata kelola data (Bab 6 §6.18.2) ke peran aplikasi; ditampilkan di Pengaturan → Peran & Hak Akses.
    'tata_kelola' => [
        'peran' => [
            'Data Owner' => ['tugas' => 'Pemilik informasi; menetapkan kebenaran substansi dan menyetujui koreksi material', 'pelaksana' => 'Pimpinan K/L penanggung jawab PSN; Kedeputian Sarana dan Prasarana Bappenas', 'peran_aplikasi' => []],
            'Data Steward' => ['tugas' => 'Pengelola kualitas data; memantau keterisian, konsistensi, ketepatan waktu', 'pelaksana' => 'Tim Koordinasi/PMO PSN', 'peran_aplikasi' => ['Tim Koordinasi/PMO']],
            'Data Provider' => ['tugas' => 'Penyedia data; mengisi dan memutakhirkan data beserta bukti', 'pelaksana' => 'Unit pengampu di K/L', 'peran_aplikasi' => ['Operator K/L']],
            'Verifier' => ['tugas' => 'Memverifikasi atau mengembalikan isian dengan catatan', 'pelaksana' => 'Direktorat sektor pengampu Bappenas', 'peran_aplikasi' => ['Direktorat Sektor']],
            'Dashboard Administrator' => ['tugas' => 'Administrasi sistem: akun, peran, cut-off, integrasi, cadangan', 'pelaksana' => 'Pengelola TI/Pusdatin Bappenas', 'peran_aplikasi' => ['Super Admin']],
            'Decision Maker' => ['tugas' => 'Pemanfaatan informasi untuk keputusan dan arahan tindak lanjut', 'pelaksana' => 'Pimpinan Bappenas dan Kemenko terkait', 'peran_aplikasi' => ['Pimpinan']],
        ],
    ],

    'laporan_semester' => [
        'judul' => 'Laporan Semester Proyek Strategis Nasional',
        'penyusun' => 'Kementerian PPN/Bappenas',
        'daftar_top_n' => 10,         // daftar PSN memburuk / membaik / selesai pada isi laporan (lampiran Excel memuat semua PSN)
    ],

    'peta' => [
        'geojson' => 'geo/provinsi.geojson',
        'kode_prop' => 'kode',
        'tile_url' => env('PETA_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'tile_atribusi' => env('PETA_TILE_ATRIBUSI', '&copy; kontributor OpenStreetMap'),
        // Titik lokasi PSN (tabel psn_titik, tingkat kabupaten/kota): batas koordinat wilayah Indonesia untuk validasi
        // isian, jumlah titik maksimum per PSN, dan jumlah titik maksimum yang dikirim ke peta.
        'titik' => [
            'lat' => [-11.5, 6.5],
            'lng' => [94.0, 141.5],
            'maks_per_psn' => 50,
            'maks_peta' => 5000,
        ],
    ],

    // TTL cache dalam detik. Cache per cut-off dibatalkan saat snapshot baru diterbitkan.
    'cache' => [
        'dashboard' => 86400,
        'portofolio' => 300,
        'kualitas_data' => 86400,
    ],

    // Sinkron data dari SIRENDA PEKS3 (aplikasi input profil PSN) ke dashboard. Lihat docs/integrasi-peks3.md.
    // PEKS3 mengirim paket per PSN (HMAC-SHA256) -> basis data cermin (koneksi `legacy`) -> diterapkan atomik
    // lewat LegacyImporter + bangun ulang snapshot semua cut-off.
    'peks3' => [
        'aktif' => (bool) env('PEKS3_AKTIF', false),
        'client_id' => env('PEKS3_CLIENT_ID', 'sirenda-peks3'),
        'rahasia' => env('PEKS3_RAHASIA'),                       // kunci HMAC bersama, min. 32 karakter
        'ip_diizinkan' => array_values(array_filter(array_map('trim', explode(',', (string) env('PEKS3_IP_DIIZINKAN', ''))))),
        'toleransi_detik' => 300,                                // selisih X-Timestamp yang diterima
        'jeda_terapkan_detik' => (int) env('PEKS3_JEDA_DETIK', 60),          // tunggu tidak ada kiriman baru selama ini
        'tunggu_maks_detik' => (int) env('PEKS3_TUNGGU_MAKS_DETIK', 600),    // terapkan paling lambat setelah ini
        'maks_paket' => 50,
        'maks_baris_referensi' => 5000,
        // Arah balik Dashboard -> PEKS3 (docs/integrasi-peks3.md §9): isian menu Pengisian dikirim ke penerima di
        // aplikasi PEKS3 (kit TerimaDariDashboard). Antrean selalu dicatat; pengiriman hanya bila aktif dan url terisi.
        'balik' => [
            'aktif' => (bool) env('PEKS3_BALIK_AKTIF', false),
            'url' => env('PEKS3_BALIK_URL'),                     // mis. https://sirenda-psn.id/api/dashboard/v1
            'client_id' => env('PEKS3_BALIK_CLIENT_ID', 'dashboard-psn'),
            'maks_operasi' => 50,                                // per permintaan
            'maks_percobaan' => 10,                              // gangguan jaringan/5xx; lewat ini -> GAGAL
            'timeout_detik' => 20,
        ],
        // Rekonsiliasi ditolak bila akan menghapus lebih dari proporsi ini (indikasi daftar ID terpotong).
        'maks_hapus_rekonsiliasi' => 0.2,

        // Tabel per PSN -> kolom kunci PSN. Paket mengganti SELURUH baris tabel ini milik PSN tersebut.
        'tabel_psn' => [
            'psn' => 'id', 'psn_log' => 'id',
            'lokasi_psn' => 'psn_id', 'unit_pengampu' => 'psn_id', 'psn_penanggung_jawab' => 'psn_id', 'psn_pendanaan' => 'psn_id',
            'psn_sdgs' => 'psn_id', 'psn_item' => 'psn_id', 'target_psn' => 'psn_id', 'dukungan_psn' => 'psn_id',
            'psn_fasilitas' => 'psn_id', 'psn_kebutuhan' => 'psn_id', 'psn_dokumentasi' => 'psn_id', 'psn_stakeholder' => 'psn_id',
            'psn_indikator' => 'psn_id', 'psn_penerima' => 'psn_id', 'psn_trisula' => 'psn_id', 'psn_trisula_triwulan' => 'psn_id',
            'psn_kegiatan' => 'psn_id', 'psn_kegiatan_detil' => 'psn_id', 'psn_kegiatan_cp' => 'psn_id', 'psn_kegiatan_detil_cp' => 'psn_id',
            'psn_risiko' => 'psn_id', 'psn_pj_perlakuan' => 'psn_id', 'psn_regulasi' => 'psn_id', 'monev_header' => 'psn_id',
            'psn_risiko_log' => 'psn_id', 'psn_regulasi_log' => 'psn_id', 'psn_kegiatan_log' => 'psn_id', 'psn_indikator_log' => 'psn_id',
            'psn_penerima_log' => 'psn_id', 'psn_trisula_log' => 'psn_id', 'psn_item_log' => 'psn_id', 'psn_kebutuhan_log' => 'psn_id',
            'psn_stakeholder_log' => 'psn_id', 'psn_dokumentasi_log' => 'psn_id', 'psn_fasilitas_log' => 'psn_id', 'psn_sdgs_log' => 'psn_id',
            'psn_pj_perlakuan_log' => 'psn_id',
        ],
        // Anak monev_header (kunci monev_id), ikut diganti bersama paket PSN.
        'tabel_monev' => ['monev_detil', 'monev_kelembagaan', 'monev_capaian', 'monev_anggaran', 'monev_risiko', 'monev_regulasi', 'monev_dokumentasi', 'monev_evaluasi'],
        // Tabel referensi/global: upsert per kunci (tanpa hapus).
        'tabel_referensi' => ['master' => ['tipe_tabel', 'kode_tabel'], 'users' => ['username'], 'psn_2027' => ['id'], 'peta' => ['code', 'hc-key']],
        // Kolom baru di PEKS3 ditambahkan otomatis ke tabel cermin (bukan ke tabel dashboard; itu lewat migrasi).
        'tambah_kolom_otomatis' => (bool) env('PEKS3_TAMBAH_KOLOM_OTOMATIS', true),
        // Kolom yang tidak boleh dikirim/disimpan (kredensial aplikasi lama).
        'kolom_dibuang' => ['users' => ['password', 'token', 'remember_token']],
    ],

    // Evaluasi keberlanjutan status PSN (kertas kerja "Input Form Pengendalian PSN 2026 v4"). docs/evaluasi-status-psn.md
    'evaluasi_status' => [
        'tahun_rkp' => (int) env('EVALUASI_TAHUN_RKP', 2027),
        'hari_grafik' => 14,

        // Status akhir = Indikasi Status bila sudah diisi; bila belum, Tindak Lanjut; bila belum, Proses Pengecekan.
        'status' => [
            'BELUM_DITERIMA' => 'Form belum diterima',
            'PROSES_PENGECEKAN' => 'Proses Pengecekan',
            'BUTUH_DATA' => 'Butuh Data Tambahan',
            'VERIFIKASI_PJ' => 'Perlu Verifikasi ke PJ',
            'SIAP_DIANALISIS' => 'Siap Dianalisis',
            'DIPERTAHANKAN' => 'Dipertahankan',
            'DIKELUARKAN' => 'Dikeluarkan',
        ],
        'hasil_pengecekan' => [
            'LENGKAP_BENAR' => 'Lengkap dan Benar Semua',
            'LENGKAP_ADA_SALAH' => 'Lengkap, Data Masih Ada yang Salah',
            'BELUM_LENGKAP' => 'Data Belum Lengkap',
            'PROSES' => 'Proses Pengecekan',
        ],
        // Hasil Pengecekan -> Tindak Lanjut (bawaan otomatis; dapat diubah pemeriksa).
        'tindak_lanjut_otomatis' => ['LENGKAP_BENAR' => 'SIAP_DIANALISIS', 'LENGKAP_ADA_SALAH' => 'VERIFIKASI_PJ', 'BELUM_LENGKAP' => 'BUTUH_DATA', 'PROSES' => null],
        'tindak_lanjut' => ['SIAP_DIANALISIS' => 'Siap Dianalisis', 'VERIFIKASI_PJ' => 'Perlu Verifikasi ke PJ', 'BUTUH_DATA' => 'Butuh Data Tambahan'],
        'indikasi' => ['DIPERTAHANKAN' => 'Dipertahankan', 'DIKELUARKAN' => 'Dikeluarkan'],

        'jenis_psn' => ['FISIK' => 'Fisik', 'NON_FISIK' => 'Non-Fisik'],
        // Seluruh daftar pilihan di bawah mengikuti sheet "Daftar Pilihan" kertas kerja (urutan dan teks sama persis).
        'sumber_pendanaan' => ['APBN' => 'APBN', 'APBD' => 'APBD', 'BUMN' => 'BUMN', 'BADAN_USAHA' => 'Badan Usaha-Swasta',
            'DANANTARA' => 'Danantara', 'LAINNYA' => 'Lainnya', 'CAMPURAN' => 'Campuran'],
        // ref_sumber_dana.kode profil -> pilihan A8; lebih dari satu kategori = Campuran.
        'peta_sumber_dana' => ['A' => 'APBN', 'B' => 'APBD', 'C' => 'BUMN', 'D' => 'BADAN_USAHA', 'E' => 'LAINNYA', 'F' => 'DANANTARA', 'G' => 'DANANTARA'],
        'ya_tidak' => ['1' => 'Ya', '0' => 'Tidak'],
        'tahun_min' => 2000,
        'tahun_maks' => 2100,
        'tahapan' => ['PENYIAPAN' => 'Penyiapan', 'TRANSAKSI' => 'Transaksi', 'KONSTRUKSI' => 'Konstruksi', 'BEROPERASI_SEBAGIAN' => 'Beroperasi sebagian', 'KUMULATIF_SELESAI' => 'Kumulatif selesai'],
        'd1' => ['MASIH' => 'Masih membutuhkan status PSN', 'TIDAK' => 'Tidak lagi membutuhkan status PSN'],
        'd1_alasan' => [
            'SELESAI' => 'Proyek/program telah selesai atau mencapai sasaran',
            'BATAL' => 'Proyek/program tidak dilanjutkan/dibatalkan',
            'TANPA_FASILITAS' => 'Dapat dilanjutkan tanpa fasilitas PSN (termasuk program reguler/prioritas K/L)',
            'LAINNYA' => 'Lainnya',
        ],
        // D2: fasilitas kemudahan PP 42/2021.
        // Master FAST SIRENDA (fasilitas yang pernah diterima) -> kode D2, sebagai rujukan pada formulir.
        'peta_fasilitas' => ['A' => 'PERIZINAN', 'B' => 'PEMBIAYAAN', 'C' => 'PBJ', 'D' => 'TATA_RUANG', 'E' => 'PENYIAPAN', 'F' => 'DAMPAK_SOSIAL',
            'G' => 'RENCANA_INDUK', 'H' => 'LMAN', 'I' => 'HUKUM'],
        'd2_fasilitas' => [
            'PERIZINAN' => 'Perizinan usaha', 'PEMBIAYAAN' => 'Pembiayaan proyek', 'PBJ' => 'Percepatan pengadaan barang/jasa',
            'TATA_RUANG' => 'Rencana tata ruang dan ruang laut', 'PENYIAPAN' => 'Penyiapan proyek', 'DAMPAK_SOSIAL' => 'Penanganan dampak sosial',
            'RENCANA_INDUK' => 'Perencanaan dalam rencana induk sektor', 'HUKUM' => 'Penyelesaian masalah hukum', 'LMAN' => 'Pendanaan pengadaan lahan melalui LMAN',
        ],

        // Kertas kerja (sheet "Format Ringkas"): komponen B2 per jenis PSN. [label, satuan tetap|null, sumber profil]
        'capaian' => [
            'PROGRES_FISIK' => ['Progres fisik', '%', 'progres'],
            'OUTPUT_UTAMA' => ['Output utama', null, null],
            'PEMBIAYAAN' => ['Pembiayaan (penyerapan)', 'Rp miliar', 'pembiayaan'],
            'PERIZINAN' => ['Perizinan', 'izin', null],
            'PENGADAAN_LAHAN' => ['Pengadaan lahan', null, null],
            'REGULASI' => ['Regulasi dan petunjuk teknis', 'dokumen', 'regulasi'],
            'SARANA' => ['Sarana / sistem pendukung', null, null],
        ],
        'capaian_jenis' => [
            'FISIK' => ['PROGRES_FISIK', 'OUTPUT_UTAMA', 'PEMBIAYAAN', 'PERIZINAN', 'PENGADAAN_LAHAN'],
            'NON_FISIK' => ['OUTPUT_UTAMA', 'PEMBIAYAAN', 'REGULASI', 'SARANA'],
        ],
        'milestone' => [
            'FISIK' => [
                'FS' => 'Studi kelayakan (Pra-FS / FS; OBC untuk KPBU)', 'KKPR' => 'Kesesuaian kegiatan pemanfaatan ruang (KKPR)',
                'LINGKUNGAN' => 'Persetujuan lingkungan (AMDAL / UKL-UPL)', 'PENLOK' => 'Penetapan lokasi pengadaan tanah (Penlok)',
                'DED' => 'Desain teknis (Basic Design / DED)', 'PENDANAAN' => 'Kepastian skema dan sumber pendanaan (FBC / penjaminan KPBU)',
                'PENGADAAN' => 'Pengadaan badan usaha / kontraktor', 'KONTRAK' => 'Penandatanganan kontrak / PPJT / financial close (FID)',
                'GROUNDBREAKING' => 'Dimulainya konstruksi (groundbreaking)', 'LAIN' => 'Milestone lain sesuai sektor',
            ],
            'NON_FISIK' => [
                'KAJIAN' => 'Kajian / desain program (naskah kebijakan, peta jalan)', 'REGULASI_DASAR' => 'Penetapan regulasi dasar (Perpres / PP / Permen)',
                'JUKNIS' => 'Petunjuk teknis / NSPK pelaksanaan', 'KELEMBAGAAN' => 'Penetapan kelembagaan dan pelaksana (K/L, BUMN, satgas, mitra)',
                'SASARAN' => 'Penetapan sasaran dan basis data penerima (mis. DTSEN)', 'PENDANAAN_NF' => 'Kepastian skema dan sumber pendanaan (alokasi anggaran / DIPA)',
                'PBJ_MITRA' => 'Pengadaan barang/jasa / perjanjian kerja sama mitra', 'SISTEM' => 'Sistem informasi, monitoring, dan pelaporan',
                'PILOT' => 'Uji coba / pilot', 'PELUNCURAN' => 'Peluncuran / pelaksanaan penuh program', 'LAIN_NF' => 'Milestone lain sesuai program',
            ],
        ],
        'status_milestone' => ['SELESAI' => 'Selesai', 'PROSES' => 'Proses', 'BELUM' => 'Belum', 'NA' => 'N/A'],
        'tipologi_isu' => [
            '1' => 'Pengadaan Tanah dan Legalitas Lahan', '2' => 'Perizinan dan Regulasi', '3' => 'Tata Ruang, Kawasan Hutan, dan Lingkungan',
            '4' => 'Pendanaan, Pembiayaan, dan Investasi', '5' => 'Teknis, Konstruksi, dan Pelaksanaan', '6' => 'Pengadaan Barang/Jasa dan Kontrak',
            '7' => 'Kelembagaan, Koordinasi, dan Kerja Sama', '8' => 'Sosial dan Kemasyarakatan', '9' => 'Infrastruktur Pendukung, Utilitas, dan Konektivitas',
            '10' => 'Operasional dan Optimalisasi Pemanfaatan', '11' => 'Lainnya',
        ],
        'maks_isu' => 5,
        'maks_lampiran' => 8,
        'lampiran_jenis' => ['DOKUMEN' => 'Dokumen', 'FOTO' => 'Foto', 'VIDEO' => 'Video', 'LAINNYA' => 'Lainnya'],
        'lampiran_bentuk' => ['TAUTAN' => 'Tautan', 'FILE' => 'File'],

        // Rekomendasi sistem (alat bantu analis; keputusan tetap pada Indikasi Status yang diisi analis).
        'rekomendasi' => [
            'DIPERTAHANKAN' => 'Indikasi dipertahankan',
            'PERLU_PENDALAMAN' => 'Perlu pendalaman',
            'DIKELUARKAN' => 'Indikasi dikeluarkan',
            'BELUM_CUKUP_DATA' => 'Data belum cukup',
        ],
        'ambang' => [
            'deviasi_fisik_poin' => 10,        // realisasi tertinggal >= 10 poin dari rencana s.d. cut-off
            'serapan_min_persen' => 50,        // realisasi anggaran < 50% pagu s.d. cut-off
            'mundur_tahun' => 2,               // proyeksi selesai (D3) mundur >= 2 tahun dari target (A7)
            'penyiapan_maks_tahun' => 3,       // masih Penyiapan/Transaksi >= 3 tahun sejak ditetapkan (A6)
        ],
    ],
    // Gap Analisis & Capaian Trisula (menu Evaluasi; docs/gap-analisis.md). Angka RO & anggaran dari snapshot cut-off,
    // Trisula dari trisula_target TAHUNAN. Rasio = realisasi ÷ target × 100 (tidak dibatasi 100%).
    'gap_analisis' => [
        // Kategori gap per rasio (RO, anggaran, Trisula). Urutan dicek dari atas; rasio null → GAP_TANPA.
        'kategori' => [
            'GAP_LAMPAU' => 'Melampaui target',   // rasio > lampau_min: perlu klarifikasi target/satuan
            'GAP_TERCAPAI' => 'Tercapai',         // tercapai_min <= rasio <= lampau_min
            'GAP_RINGAN' => 'Gap ringan',         // ringan_min <= rasio < tercapai_min
            'GAP_BESAR' => 'Gap besar',           // rasio < ringan_min
            'GAP_TANPA' => 'Tanpa data',
        ],
        'ambang' => ['tercapai_min' => 100, 'ringan_min' => 80, 'lampau_min' => 150],
        // Isian analis per PSN per cut-off (label formulir).
        'isian' => [
            'analisis_ro' => 'Analisis gap Rincian Output (RO)',
            'analisis_anggaran' => 'Analisis gap anggaran',
            'analisis_trisula' => 'Analisis capaian Trisula',
            'penyebab' => 'Faktor penyebab gap',
            'rekomendasi' => 'Rekomendasi / tindak lanjut',
        ],
        'teks_maks' => 5000,
        'per_halaman' => 20,                 // baris per halaman tiap tabel (Tabel A & Tabel B dipaginasi terpisah)
        // Kolom Trisula. Indikator dipetakan otomatis menurut kategori (ref_kode KTAC: A Kemiskinan, B Pertumbuhan Ekonomi,
        // C SDM) dan kata kunci pada teks indikator/kontribusi/satuan; pemetaan dapat dikoreksi per indikator di halaman PSN.
        'trisula_kolom' => [
            'CAPEX_APBN' => 'CAPEX APBN',
            'CAPEX_NON_APBN' => 'CAPEX Non-APBN',
            'OPEX_APBN' => 'OPEX APBN',
            'OPEX_NON_APBN' => 'OPEX Non-APBN',
            'KEMISKINAN_DOMESTIK' => 'Kemiskinan Domestik',
            'KEMISKINAN_ASING' => 'Kemiskinan Asing',
            'SDM' => 'SDM',
        ],
        'trisula_pola' => [
            'capex' => '/capex|capital\s*exp|belanja\s*modal|investasi|nilai\s*proyek|konstruksi/i',
            'opex' => '/opex|operational\s*exp|belanja\s*operasi|operasional|pemeliharaan|biaya\s*operasi/i',
            'non_apbn' => '/non[\s\-]*apbn|swasta|bumn|bumd|kpbu|badan\s*usaha|investor|pihak\s*ketiga|pinjaman|hibah\s*luar/i',
            'asing' => '/asing|wna|luar\s*negeri|internasional|tka\b/i',
        ],
        // Kategori Pertumbuhan Ekonomi tanpa kata kunci CAPEX/OPEX dimasukkan ke kolom ini (null = tidak dihitung).
        'trisula_bawaan_ekonomi' => 'CAPEX',
    ],
    // Ringkasan Pimpinan (Dashboard > tab pertama; notulensi serah terima butir 15; docs/ringkasan-pimpinan.md).
    // Disusun dari Laporan Presiden, Peringatan Dini, dan Critical Path (tanpa hitung ulang). Ubah bagian ini untuk
    // menyesuaikan tampilan dengan masukan pimpinan (urutan kartu, panel yang tampil, jumlah baris), lalu config:clear.
    // Pemutakhiran RKP (tindak lanjut rapat serah terima 18 Des 2026 butir 2d): penampung daftar PSN tanpa unggah/input ulang.
    // Kandidat otomatis = PSN aktif (carry over) + usulan berekomendasi FINAL "DIREKOMENDASIKAN" pada tahun RKP;
    // PMO (perencanaan.kelola) mengoreksi centang lalu menetapkan FINAL. Daftar FINAL tampil di perjalanan RKP (Ikhtisar).
    'pemutakhiran_rkp' => [
        'tahun' => (int) env('PEMUTAKHIRAN_RKP_TAHUN', 2027),
        'judul' => 'Pemutakhiran RKP :tahun',
        // Sumber PSN carry over (config sumber_psn: RKP/PERMENKO); null = semua PSN aktif.
        'sumber_carry_over' => null,
        // Saran otomatis "tidak dimasukkan" (PMO tetap dapat mencentang).
        'kecualikan_selesai' => true,          // status PSN = matriks.kode_status_selesai (Kumulatif selesai)
        'kecualikan_indikasi_dikeluarkan' => true, // indikasi Dikeluarkan di menu Evaluasi Status PSN
        'label_sumber' => ['CARRY_OVER' => 'Carry over', 'USULAN_BARU' => 'Usulan baru'],
        'label_status' => ['DRAFT' => 'Draf (dapat dikoreksi)', 'FINAL' => 'Final'],
    ],

    'ringkasan_pimpinan' => [
        // Kartu angka utama berurutan (maks. 8 agar muat satu baris). Pilihan: PSN, INVESTASI, FISIK, ANGGARAN, KRITIS,
        // EWS, CP, KEPUTUSAN, RESMI.
        'kartu' => ['PSN', 'INVESTASI', 'FISIK', 'ANGGARAN', 'KRITIS', 'EWS', 'CP', 'KEPUTUSAN'],
        // Panel yang tampil (false = disembunyikan; ruangnya diambil panel di sebelahnya).
        'panel' => ['PIM_PESAN' => true, 'PIM_KEPUTUSAN' => true, 'PIM_PERHATIAN' => true, 'PIM_KLASTER' => true, 'PIM_RESMI' => true],
        'pesan_maks' => 7,          // kalimat pesan kunci
        'keputusan_top_n' => 8,     // isu yang membutuhkan keputusan pimpinan (aturan pilih: laporan_presiden)
        'perhatian_top_n' => 10,    // PSN Merah/Oranye dan PSN dengan critical path terlambat
        'peresmian_top_n' => 8,
    ],

    // Critical path pelaksanaan (Dashboard > tab Critical Path; notulensi serah terima butir 8; docs/critical-path-dashboard.md).
    // Butir critical path = kegiatan.is_critical_path (KP/RO "kunci" SIRENDA dan turunan psn_kegiatan_cp). Status per cut-off
    // disimpan di snapshot_critical_path: dari jadwal bulanan bila ada, selain itu dari status progres snapshot_kegiatan.
    'critical_path' => [
        'status' => [
            'CP_TERLAMBAT' => 'Terlambat', 'CP_BERISIKO' => 'Berisiko', 'CP_SESUAI' => 'Sesuai jadwal',
            'CP_SELESAI' => 'Selesai', 'CP_BELUM' => 'Belum mulai', 'CP_TANPA' => 'Tanpa data',
        ],
        // Jadwal bulanan: deviasi = bulan terealisasi - bulan terjadwal s.d. cut-off.
        'terlambat_bulan' => 2,          // deviasi <= -n bulan, atau bulan akhir lewat dan belum seluruhnya terealisasi => Terlambat
        'berisiko_bulan' => 1,           // deviasi <= -n bulan => Berisiko
        'daftar_top_n' => 15,            // butir pada panel "Critical Path Perlu Penanganan"
        'psn_top_n' => 10,               // PSN pada panel "PSN dengan Critical Path Bermasalah"
        'klaster_top_n' => 8,
        'isu_top_n' => 12,
    ],
    // Jalur Kritis Tahap Perencanaan (menu Perencanaan, tab "Jalur Kritis"; docs/jalur-kritis-perencanaan.md).
    // Notulensi serah terima butir 10: jalur kritis ditarik sejak perencanaan (titik kesiapan pra-konstruksi /
    // pra-peluncuran per usulan); pengendalian merincinya pada RO critical path. Katalog titik = evaluasi_status.milestone
    // sehingga isian terbawa ke B3 Form Evaluasi Status PSN saat usulan ditetapkan menjadi PSN.
    'jalur_kritis_perencanaan' => [
        // KU3: konstruksi / pelaksanaan dimulai paling lambat tahun ini.
        'batas_mulai_tahun' => 2029,
        // Titik penanda mulai konstruksi / pelaksanaan penuh per jenis.
        'kode_mulai' => ['FISIK' => 'GROUNDBREAKING', 'NON_FISIK' => 'PELUNCURAN'],
        'mendekati_hari' => 30,              // target <= n hari lagi dan belum selesai => "Mendekati tenggat"
        'maks_tonggak' => 30,
        'teks_maks' => 1000,
        // Status per titik (dihitung dari isian status + tanggal; tidak disimpan).
        'status_tonggak' => [
            'JKP_SELESAI' => 'Selesai', 'JKP_TERLAMBAT' => 'Terlambat', 'JKP_MENDEKATI' => 'Mendekati tenggat',
            'JKP_SESUAI' => 'Sesuai jadwal', 'JKP_TANPA' => 'Belum dijadwalkan', 'JKP_NA' => 'Tidak berlaku',
        ],
        // Status jalur kritis per usulan (urutan pengecekan dari atas).
        'status_usulan' => [
            'JKP_KOSONG' => 'Belum disusun',          // belum ada titik
            'JKP_SIAP' => 'Siap dimulai',             // seluruh titik kritis Selesai/N/A
            'JKP_TERLAMBAT' => 'Ada titik terlambat', // >= 1 titik kritis lewat target dan belum selesai
            'JKP_BERISIKO' => 'Berisiko KU3',         // target mulai kosong / setelah batas_mulai_tahun / prakiraan melewati batas
            'JKP_SESUAI' => 'Sesuai jadwal',
        ],
        // Templat bawaan: titik kritis dan pendahulu (urutan logis perizinan & penyiapan proyek).
        // Fisik: FS -> KKPR -> AMDAL -> Penlok; FS -> DED & pendanaan -> pengadaan -> kontrak/FC -> groundbreaking.
        'templat' => [
            'FISIK' => [
                'FS' => ['kritis' => true, 'sebelumnya' => []],
                'KKPR' => ['kritis' => true, 'sebelumnya' => ['FS']],
                'LINGKUNGAN' => ['kritis' => true, 'sebelumnya' => ['KKPR']],
                'PENLOK' => ['kritis' => true, 'sebelumnya' => ['LINGKUNGAN']],
                'DED' => ['kritis' => false, 'sebelumnya' => ['FS']],
                'PENDANAAN' => ['kritis' => true, 'sebelumnya' => ['FS']],
                'PENGADAAN' => ['kritis' => true, 'sebelumnya' => ['DED', 'PENDANAAN']],
                'KONTRAK' => ['kritis' => true, 'sebelumnya' => ['PENGADAAN']],
                'GROUNDBREAKING' => ['kritis' => true, 'sebelumnya' => ['PENLOK', 'KONTRAK']],
            ],
            'NON_FISIK' => [
                'KAJIAN' => ['kritis' => true, 'sebelumnya' => []],
                'REGULASI_DASAR' => ['kritis' => true, 'sebelumnya' => ['KAJIAN']],
                'JUKNIS' => ['kritis' => false, 'sebelumnya' => ['REGULASI_DASAR']],
                'KELEMBAGAAN' => ['kritis' => true, 'sebelumnya' => ['REGULASI_DASAR']],
                'SASARAN' => ['kritis' => true, 'sebelumnya' => ['KAJIAN']],
                'PENDANAAN_NF' => ['kritis' => true, 'sebelumnya' => ['KAJIAN']],
                'PBJ_MITRA' => ['kritis' => false, 'sebelumnya' => ['KELEMBAGAAN', 'PENDANAAN_NF']],
                'SISTEM' => ['kritis' => false, 'sebelumnya' => ['JUKNIS']],
                'PILOT' => ['kritis' => false, 'sebelumnya' => ['SASARAN', 'SISTEM', 'PBJ_MITRA']],
                'PELUNCURAN' => ['kritis' => true, 'sebelumnya' => ['KELEMBAGAAN', 'SASARAN', 'PENDANAAN_NF', 'PILOT']],
            ],
        ],
        // Dokumen bukti yang lazim per titik (petunjuk isian).
        'bukti' => [
            'FS' => 'Dokumen Pra-FS/FS (OBC untuk KPBU)', 'KKPR' => 'Persetujuan/konfirmasi KKPR (OSS) atau rekomendasi tata ruang',
            'LINGKUNGAN' => 'SK Kelayakan Lingkungan (AMDAL) / PKPLH (UKL-UPL); PPKH bila kawasan hutan', 'PENLOK' => 'SK Penetapan Lokasi Gubernur; dokumen perencanaan pengadaan tanah/LARAP',
            'DED' => 'Basic design / DED', 'PENDANAAN' => 'Alokasi RKP/DIPA, persetujuan PJPK/penjaminan, Blue/Green Book, atau RKAP BUMN',
            'PENGADAAN' => 'Penetapan pemenang badan usaha/kontraktor', 'KONTRAK' => 'Kontrak/PPJT/perjanjian KPBU; financial close',
            'GROUNDBREAKING' => 'Berita acara mulai kerja / SPMK',
            'KAJIAN' => 'Naskah kebijakan / desain program / peta jalan', 'REGULASI_DASAR' => 'Perpres/PP/Permen dasar pelaksanaan',
            'JUKNIS' => 'Petunjuk teknis / NSPK', 'KELEMBAGAAN' => 'SK pembentukan pelaksana/satgas, penugasan BUMN, PKS mitra',
            'SASARAN' => 'Penetapan sasaran & basis data penerima (mis. DTSEN)', 'PENDANAAN_NF' => 'Alokasi anggaran / DIPA',
            'PBJ_MITRA' => 'Kontrak pengadaan / perjanjian kerja sama', 'SISTEM' => 'Sistem informasi & pelaporan siap dipakai',
            'PILOT' => 'Laporan uji coba', 'PELUNCURAN' => 'Peluncuran / mulai pelaksanaan penuh',
        ],
    ],
];
