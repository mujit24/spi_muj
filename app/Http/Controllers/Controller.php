<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Ambil filter dari query string dengan nilai bawaan.
     * Isian kosong (mis. "Semua pemeriksaan" → pemeriksaan=) diubah Laravel menjadi null;
     * nilai null/kosong selalu dikembalikan ke bawaannya agar tidak ikut menyaring.
     *
     *   $f = $this->filter($request, ['unit' => 'all', 'q' => '']);
     */
    protected function filter(Request $request, array $bawaan): array
    {
        $f = [];
        foreach ($bawaan as $k => $default) {
            $v = $request->query($k);
            $f[$k] = is_string($v) && trim($v) !== '' ? trim($v) : $default;
        }

        return $f;
    }
}
