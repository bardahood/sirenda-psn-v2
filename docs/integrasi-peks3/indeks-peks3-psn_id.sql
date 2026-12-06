-- Indeks psn_id / monev_id untuk mempercepat php artisan dashboard:kirim di SIRENDA PEKS3 (sirendapsn_bappenas).
-- Aman: hanya MENAMBAH indeks bila kolom ada dan belum berindeks; tidak mengubah/menghapus data. Boleh dijalankan ulang.
-- Jalankan di phpMyAdmin: pilih sirendapsn_bappenas > tab SQL / Import > Go.

SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'lokasi_psn' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'lokasi_psn' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `lokasi_psn` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'unit_pengampu' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'unit_pengampu' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `unit_pengampu` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_penanggung_jawab' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_penanggung_jawab' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_penanggung_jawab` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_pendanaan' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_pendanaan' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_pendanaan` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_sdgs' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_sdgs' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_sdgs` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_item' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_item' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_item` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'target_psn' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'target_psn' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `target_psn` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'dukungan_psn' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'dukungan_psn' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `dukungan_psn` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_fasilitas' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_fasilitas' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_fasilitas` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_kebutuhan' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_kebutuhan' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_kebutuhan` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_dokumentasi' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_dokumentasi' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_dokumentasi` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_stakeholder' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_stakeholder' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_stakeholder` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_indikator' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_indikator' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_indikator` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_penerima' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_penerima' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_penerima` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_trisula' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_trisula' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_trisula` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_trisula_triwulan' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_trisula_triwulan' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_trisula_triwulan` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_kegiatan' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_kegiatan' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_kegiatan` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_kegiatan_detil' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_kegiatan_detil' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_kegiatan_detil` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_kegiatan_cp' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_kegiatan_cp' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_kegiatan_cp` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_kegiatan_detil_cp' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_kegiatan_detil_cp' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_kegiatan_detil_cp` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_risiko' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_risiko' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_risiko` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_pj_perlakuan' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_pj_perlakuan' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_pj_perlakuan` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_regulasi' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_regulasi' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_regulasi` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'monev_header' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'monev_header' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `monev_header` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_risiko_log' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_risiko_log' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_risiko_log` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_regulasi_log' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_regulasi_log' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_regulasi_log` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_kegiatan_log' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_kegiatan_log' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_kegiatan_log` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_indikator_log' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_indikator_log' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_indikator_log` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_penerima_log' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_penerima_log' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_penerima_log` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_trisula_log' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_trisula_log' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_trisula_log` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_item_log' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_item_log' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_item_log` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_kebutuhan_log' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_kebutuhan_log' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_kebutuhan_log` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_stakeholder_log' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_stakeholder_log' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_stakeholder_log` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_dokumentasi_log' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_dokumentasi_log' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_dokumentasi_log` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_fasilitas_log' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_fasilitas_log' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_fasilitas_log` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_sdgs_log' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_sdgs_log' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_sdgs_log` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'psn_pj_perlakuan_log' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'psn_pj_perlakuan_log' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `psn_pj_perlakuan_log` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'monev_header' AND column_name = 'psn_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'monev_header' AND column_name = 'psn_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `monev_header` ADD INDEX idx_dashboard_psn_id (`psn_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'monev_detil' AND column_name = 'monev_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'monev_detil' AND column_name = 'monev_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `monev_detil` ADD INDEX idx_dashboard_monev_id (`monev_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'monev_kelembagaan' AND column_name = 'monev_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'monev_kelembagaan' AND column_name = 'monev_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `monev_kelembagaan` ADD INDEX idx_dashboard_monev_id (`monev_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'monev_capaian' AND column_name = 'monev_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'monev_capaian' AND column_name = 'monev_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `monev_capaian` ADD INDEX idx_dashboard_monev_id (`monev_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'monev_anggaran' AND column_name = 'monev_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'monev_anggaran' AND column_name = 'monev_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `monev_anggaran` ADD INDEX idx_dashboard_monev_id (`monev_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'monev_risiko' AND column_name = 'monev_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'monev_risiko' AND column_name = 'monev_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `monev_risiko` ADD INDEX idx_dashboard_monev_id (`monev_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'monev_regulasi' AND column_name = 'monev_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'monev_regulasi' AND column_name = 'monev_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `monev_regulasi` ADD INDEX idx_dashboard_monev_id (`monev_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'monev_dokumentasi' AND column_name = 'monev_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'monev_dokumentasi' AND column_name = 'monev_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `monev_dokumentasi` ADD INDEX idx_dashboard_monev_id (`monev_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
SET @s := IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'monev_evaluasi' AND column_name = 'monev_id') = 1
  AND (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'monev_evaluasi' AND column_name = 'monev_id' AND seq_in_index = 1) = 0,
  'ALTER TABLE `monev_evaluasi` ADD INDEX idx_dashboard_monev_id (`monev_id`)', 'DO 0');
PREPARE q FROM @s; EXECUTE q; DEALLOCATE PREPARE q;
