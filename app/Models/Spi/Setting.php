<?php

namespace App\Models\Spi;

use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan kop, penandatangan dan penomoran (key/value).
 * Keys: perusahaan, kota, ttdNama, ttdJabatan, lastST, lastPKA.
 */
class Setting extends Model
{
    protected $table = 'spi_settings';
    protected $primaryKey = 'key';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    public static function asConfig(): array
    {
        // dibaca sekali per request (dipakai sidebar, footer, form, dokumen)
        $attr = request()->attributes;
        if (! $attr->has('spi.settings')) {
            $attr->set('spi.settings', static::baca());
        }

        return $attr->get('spi.settings');
    }

    private static function baca(): array
    {
        $cfg = config('spi.settings_default');
        foreach (static::query()->pluck('value', 'key') as $k => $v) {
            $cfg[$k] = $v;
        }
        $cfg['lastST'] = (int) $cfg['lastST'];
        $cfg['lastPKA'] = (int) $cfg['lastPKA'];

        return $cfg;
    }

    public static function put(string $key, $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => (string) $value]);
        request()->attributes->remove('spi.settings');
    }
}
