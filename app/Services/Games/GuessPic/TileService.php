<?php

declare(strict_types=1);

namespace App\Services\Games\GuessPic;

use RuntimeException;

/**
 * Memotong gambar jadi kotak (tile) di SERVER, supaya browser hanya menerima kotak yang sudah terbuka.
 * Gambar sumber diubah ke 640x400 (rasio 8:5) lalu dipotong jadi grid 8x5 (80x80 px per kotak).
 *
 *  - style 'pixel'  : pakai nearest-neighbor, piksel tetap tajam (cocok untuk pixel art).
 *  - style 'smooth' : pakai interpolasi halus (cocok untuk ilustrasi/foto).
 *
 * Butuh ekstensi PHP GD (sudah aktif di Laragon secara bawaan).
 */
final class TileService
{
    public const WIDTH = 640;

    public const HEIGHT = 400;

    /** @return string byte PNG satu kotak */
    public static function tilePng(string $path, int $index, string $style = 'smooth'): string
    {
        $cols = GuessPicEngine::COLS;
        $rows = GuessPicEngine::ROWS;
        if ($index < 0 || $index >= $cols * $rows) {
            throw new RuntimeException('Indeks kotak tidak valid.');
        }
        $raw = @file_get_contents($path);
        if ($raw === false) {
            throw new RuntimeException('Gambar tidak ditemukan.');
        }
        $src = @imagecreatefromstring($raw);
        if ($src === false) {
            throw new RuntimeException('Format gambar tidak didukung.');
        }

        // "cover": potong tengah gambar ke rasio 8:5 tanpa mengubah proporsi
        $sw = imagesx($src);
        $sh = imagesy($src);
        $targetRatio = self::WIDTH / self::HEIGHT;
        if ($sw / $sh > $targetRatio) {
            $cw = (int) round($sh * $targetRatio);
            $ch = $sh;
        } else {
            $cw = $sw;
            $ch = (int) round($sw / $targetRatio);
        }
        $cx = intdiv($sw - $cw, 2);
        $cy = intdiv($sh - $ch, 2);

        $tw = intdiv(self::WIDTH, $cols);
        $th = intdiv(self::HEIGHT, $rows);
        $col = $index % $cols;
        $row = intdiv($index, $cols);

        // salin hanya bagian sumber yang menjadi kotak ini (hemat memori & tajam)
        $srcX = $cx + (int) floor($col * $cw / $cols);
        $srcY = $cy + (int) floor($row * $ch / $rows);
        $srcW = (int) ceil($cw / $cols);
        $srcH = (int) ceil($ch / $rows);

        if ($style === 'pixel') {
            $part = imagecreatetruecolor($srcW, $srcH);
            imagealphablending($part, false);
            imagesavealpha($part, true);
            imagecopy($part, $src, 0, 0, $srcX, $srcY, $srcW, $srcH);
            $tile = imagescale($part, $tw, $th, IMG_NEAREST_NEIGHBOUR);
            if ($tile === false) {
                throw new RuntimeException('Gagal mengubah ukuran gambar.');
            }
        } else {
            $tile = imagecreatetruecolor($tw, $th);
            imagealphablending($tile, false);
            imagecopyresampled($tile, $src, 0, 0, $srcX, $srcY, $tw, $th, $srcW, $srcH);
        }
        imagesavealpha($tile, true);

        ob_start();
        imagepng($tile);

        return (string) ob_get_clean();
    }
}
