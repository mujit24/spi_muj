<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Satu kesalahan sintaks di public/js/spi/*.js mematikan SEMUA fitur JS (jendela, sidebar, kolom, nomor otomatis).
 * Dicek dengan `node --check` bila Node.js terpasang.
 */
class AsetJavascriptTest extends TestCase
{
    public function test_sintaks_javascript_valid(): void
    {
        $node = trim((string) shell_exec('command -v node 2>/dev/null'));
        if ($node === '') {
            $this->markTestSkipped('Node.js tidak terpasang.');
        }
        foreach (glob(__DIR__.'/../../public/js/spi/*.js') as $f) {
            exec(escapeshellarg($node).' --check '.escapeshellarg($f).' 2>&1', $out, $kode);
            $this->assertSame(0, $kode, basename($f).":\n".implode("\n", $out));
        }
    }
}
