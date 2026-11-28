<?php

namespace App\Support\Info;

/**
 * Video sematan dari tautan yang ditempel pengguna. Hanya penyedia di daftar putih; alamat iframe dibangun ulang
 * oleh aplikasi dari ID yang diekstrak (bukan HTML/iframe dari pengguna), sehingga aman dari sisipan skrip.
 * Host iframe harus tercantum di config psn_dashboard.info.frame_src (dipakai CSP frame-src).
 */
final class Sematan
{
    public const PENYEDIA = ['YOUTUBE' => 'YouTube', 'VIMEO' => 'Vimeo', 'INSTAGRAM' => 'Instagram', 'TIKTOK' => 'TikTok', 'FACEBOOK' => 'Facebook', 'GDRIVE' => 'Google Drive'];

    /** Rasio tampilan: video lanskap 16:9, konten vertikal (Reels/TikTok/Instagram) 9:16. */
    public const VERTIKAL = ['INSTAGRAM', 'TIKTOK'];

    /** @return array{penyedia:string, src:string, gambar:?string}|null */
    public static function dari(?string $url): ?array
    {
        $url = trim((string) $url);
        $p = parse_url($url);
        if (! $url || ! isset($p['scheme'], $p['host']) || ! in_array(strtolower($p['scheme']), ['http', 'https'], true)) {
            return null;
        }
        $host = preg_replace('/^(www\.|m\.|mobile\.)/', '', strtolower($p['host']));
        $path = $p['path'] ?? '';
        parse_str($p['query'] ?? '', $q);

        // YouTube: watch?v=, youtu.be/, shorts/, embed/, live/
        if (in_array($host, ['youtube.com', 'youtu.be', 'youtube-nocookie.com', 'music.youtube.com'], true)) {
            $id = $host === 'youtu.be' ? ltrim($path, '/') : ($q['v'] ?? (preg_match('~^/(?:shorts|embed|live|v)/([^/?#]+)~', $path, $m) ? $m[1] : null));
            if ($id && preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) {
                $mulai = isset($q['t']) && preg_match('/^(\d+)s?$/', (string) $q['t'], $t) ? '?start='.$t[1] : '';

                return ['penyedia' => 'YOUTUBE', 'src' => "https://www.youtube-nocookie.com/embed/{$id}{$mulai}", 'gambar' => "https://i.ytimg.com/vi/{$id}/hqdefault.jpg"];
            }
        }
        if ($host === 'vimeo.com' && preg_match('~^/(?:video/)?(\d{5,12})~', $path, $m)) {
            return ['penyedia' => 'VIMEO', 'src' => "https://player.vimeo.com/video/{$m[1]}", 'gambar' => null];
        }
        if ($host === 'player.vimeo.com' && preg_match('~^/video/(\d{5,12})~', $path, $m)) {
            return ['penyedia' => 'VIMEO', 'src' => "https://player.vimeo.com/video/{$m[1]}", 'gambar' => null];
        }
        if ($host === 'instagram.com' && preg_match('~^/(p|reel|reels|tv)/([A-Za-z0-9_-]{5,40})~', $path, $m)) {
            $jenis = $m[1] === 'reels' ? 'reel' : $m[1];

            return ['penyedia' => 'INSTAGRAM', 'src' => "https://www.instagram.com/{$jenis}/{$m[2]}/embed", 'gambar' => null];
        }
        if ($host === 'tiktok.com' && preg_match('~/video/(\d{8,25})~', $path, $m)) {
            return ['penyedia' => 'TIKTOK', 'src' => "https://www.tiktok.com/embed/v2/{$m[1]}", 'gambar' => null];
        }
        if (in_array($host, ['facebook.com', 'fb.watch'], true) && ($host === 'fb.watch' || preg_match('~/(videos|watch|reel|share/v|share/r)~', $path))) {
            $asli = 'https://'.($host === 'fb.watch' ? 'fb.watch' : 'www.facebook.com').$path.(isset($q['v']) ? '?v='.rawurlencode((string) $q['v']) : '');

            return ['penyedia' => 'FACEBOOK', 'src' => 'https://www.facebook.com/plugins/video.php?show_text=false&href='.rawurlencode($asli), 'gambar' => null];
        }
        if ($host === 'drive.google.com' && preg_match('~/file/d/([A-Za-z0-9_-]{10,})~', $path, $m)) {
            return ['penyedia' => 'GDRIVE', 'src' => "https://drive.google.com/file/d/{$m[1]}/preview", 'gambar' => null];
        }

        return null;
    }
}
