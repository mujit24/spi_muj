<footer class="px-space-lg py-space-md border-t border-surface-container-high">
    <div class="flex flex-wrap items-center justify-between gap-2 text-body-sm text-on-surface-variant">
        <p>© {{ now()->year }} Satuan Pengawas Internal · {{ \App\Models\Spi\Setting::asConfig()['perusahaan'] }}</p>
        <p>Portal SPI · PKAT {{ config('spi.tahun') }}</p>
    </div>
</footer>
