{{-- Pendaftaran mandiri (form /daftar) yang menunggu verifikasi SPI. Data: $menunggu --}}
@if ($menunggu->isNotEmpty())
    <x-card padding="md" class="mb-space-md border-2 border-primary-container">
        <div class="flex items-center gap-2 mb-3">
            <x-icon name="how_to_reg" class="text-[22px]" />
            <h3 class="text-title-md font-bold">Menunggu verifikasi SPI ({{ $menunggu->count() }})</h3>
        </div>
        <div class="space-y-3">
            @foreach ($menunggu as $u)
                <div class="rounded-2xl bg-surface-container-low p-3 grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_380px] gap-3 items-start">
                    <div class="text-body-sm">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-title-sm">{{ $u->name }}</span>
                            <span class="px-2 py-0.5 rounded-full text-label-sm font-bold {{ $u->peran_unit === 'ADMIN' ? 'bg-inverse-surface text-inverse-on-surface' : 'bg-primary-container text-on-primary-fixed' }}">{{ $u->peran_unit === 'ADMIN' ? 'Admin' : 'User' }}</span>
                        </div>
                        <div class="text-on-surface-variant mt-1">{{ $u->unit?->name }}{{ $u->bagian && $u->bagian !== $u->unit?->name ? ' · '.$u->bagian : '' }}</div>
                        <div class="text-label-sm text-on-surface-variant mt-1">NIK <span class="font-mono">{{ $u->nik }}</span> · {{ $u->email }} · daftar {{ \App\Services\Spi\Fmt::tgl($u->created_at) }} {{ $u->created_at->format('H:i') }}</div>
                    </div>
                    <form action="{{ route('pengguna.verifikasi', $u) }}" method="POST" class="flex flex-wrap items-start gap-2">
                        @csrf
                        <input name="catatan" class="fld !py-1.5 !text-[13px] flex-1 min-w-[160px]" placeholder="Alasan bila ditolak" maxlength="500" aria-label="Alasan penolakan">
                        <x-button type="submit" name="aksi" value="tolak" variant="danger" size="sm" icon="block">Tolak</x-button>
                        <x-button type="submit" name="aksi" value="setujui" variant="success" size="sm" icon="check">Setujui</x-button>
                    </form>
                </div>
            @endforeach
        </div>
    </x-card>
@endif
