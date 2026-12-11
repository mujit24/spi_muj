{{--
    Bantuan & FAQ (BantuanController::index). Variabel: $faq (kelompok sesuai peran, dari config/spi_bantuan.php), $panduan (['spi','auditee'] / ['auditee'])
    Pencarian di sisi browser: menyaring pertanyaan & jawaban.
--}}
@extends('layouts.app')

@section('title', 'Bantuan & FAQ')

@section('content')
    <x-page-header title="Bantuan & FAQ" subtitle="Pertanyaan yang sering diajukan tentang Portal SPI · panduan lengkap tersedia dalam PDF">
        <x-slot:actions>
            @foreach ($panduan as $p)
                <x-button :variant="$loop->first ? 'primary' : 'secondary'" icon="picture_as_pdf" :href="route('bantuan.panduan', $p)">
                    Panduan {{ \App\Http\Controllers\BantuanController::PANDUAN[$p] }} (PDF)
                </x-button>
            @endforeach
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 lg:grid-cols-[240px_1fr] gap-space-md items-start">
        {{-- daftar kelompok --}}
        <nav class="lg:sticky lg:top-24 bg-surface-container-lowest rounded-3xl p-space-sm shadow-sm">
            @foreach ($faq as $i => $k)
                <a href="#faq-{{ $i }}" class="flex items-center gap-2 px-3 py-2 rounded-full text-body-sm hover:bg-surface-container">
                    <x-icon :name="$k['ikon']" class="text-[18px] text-on-surface-variant" /> {{ $k['kelompok'] }}
                </a>
            @endforeach
        </nav>

        <div class="space-y-space-md">
            <label class="flex items-center gap-2 bg-surface-container-lowest rounded-full px-4 py-2.5 shadow-sm">
                <x-icon name="search" class="text-on-surface-variant" />
                <input type="search" data-faq-cari placeholder="Cari pertanyaan, mis. password, approval, status…" class="bg-transparent w-full text-body-md focus:outline-none">
            </label>
            <p data-faq-kosong class="hidden text-body-sm text-on-surface-variant px-2">Tidak ada pertanyaan yang cocok. Coba kata lain atau hubungi SPI.</p>

            @foreach ($faq as $i => $k)
                <section id="faq-{{ $i }}" data-faq-kelompok class="bg-surface-container-lowest rounded-3xl p-space-md shadow-sm scroll-mt-24">
                    <h3 class="flex items-center gap-2 text-title-md mb-2"><x-icon :name="$k['ikon']" class="text-[20px]" /> {{ $k['kelompok'] }}</h3>
                    <div class="divide-y divide-outline-variant/40">
                        @foreach ($k['items'] as [$tanya, $jawab])
                            <details data-faq-item class="group py-1">
                                <summary class="flex items-start justify-between gap-3 cursor-pointer list-none py-2.5 text-body-md font-semibold [&::-webkit-details-marker]:hidden">
                                    <span>{{ $tanya }}</span>
                                    <x-icon name="expand_more" class="text-[20px] text-on-surface-variant shrink-0 transition-transform group-open:rotate-180" />
                                </summary>
                                <div class="pb-3 pr-8 text-body-sm text-on-surface-variant space-y-1.5">
                                    @foreach (explode("\n", $jawab) as $baris)
                                        <p>{{ $baris }}</p>
                                    @endforeach
                                </div>
                            </details>
                        @endforeach
                    </div>
                </section>
            @endforeach

            <div class="rounded-3xl bg-primary-fixed/40 p-space-md flex gap-3 text-body-sm">
                <x-icon name="support_agent" class="text-[22px]" />
                <div>
                    <div class="font-bold">Pertanyaan Anda belum terjawab?</div>
                    <div class="text-on-surface-variant">Unduh panduan PDF di kanan atas untuk langkah lengkap, atau hubungi tim Satuan Pengawas Internal.</div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        const cari = document.querySelector('[data-faq-cari]'), kosong = document.querySelector('[data-faq-kosong]');
        cari.addEventListener('input', () => {
            const q = cari.value.trim().toLowerCase();
            let ada = 0;
            document.querySelectorAll('[data-faq-kelompok]').forEach(sec => {
                let n = 0;
                sec.querySelectorAll('[data-faq-item]').forEach(it => {
                    const cocok = !q || it.textContent.toLowerCase().includes(q);
                    it.classList.toggle('hidden', !cocok);
                    it.open = !!q && cocok;
                    n += cocok;
                });
                sec.classList.toggle('hidden', !n);
                ada += n;
            });
            kosong.classList.toggle('hidden', ada > 0);
        });
    })();
</script>
@endpush
