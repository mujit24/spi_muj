{{-- Daftar akun --}}
<x-card padding="md">
    <x-datatable :headers="['Nama', 'Email (login)', 'Password (hash)', 'Peran', 'Unit', ['label' => 'Aksi', 'class' => 'text-right']]" :empty="$list->isEmpty()">
        @foreach ($list as $u)
            <tr class="hover:bg-surface-container-low/60">
                <td class="py-3 px-4"><span class="text-body-sm font-semibold block">{{ $u->name }}</span>@if ($u->nik)<span class="text-label-sm text-on-surface-variant">NIK {{ $u->nik }}</span>@endif</td>
                <td class="py-3 px-4 text-body-sm">{{ $u->email }}</td>
                <td class="py-3 px-4 max-w-[220px]">
                    <code class="block font-mono text-[11px] leading-tight break-all text-on-surface-variant">{{ $u->password }}</code>
                    @if ($u->wajib_ganti_password)
                        <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-label-sm font-bold bg-primary-fixed/60" data-tip="Masih password standar; wajib diganti saat masuk">Password standar</span>
                    @endif
                </td>
                <td class="py-3 px-4"><span class="px-2.5 py-1 rounded-full text-label-sm font-bold {{ ['SPI' => 'bg-inverse-surface text-inverse-on-surface', 'PIMPINAN' => 'bg-primary-container text-on-primary-fixed', 'AUDITEE' => 'bg-surface-container-high'][$u->role] ?? '' }}">{{ config('spi.role.'.$u->role) }}</span></td>
                <td class="py-3 px-4 text-body-sm">
                    {{ $u->unit?->name ?? '–' }}
                    @if ($u->role === 'AUDITEE')
                        <span class="block text-label-sm text-on-surface-variant">{{ $u->peran_unit === 'ADMIN' ? 'Admin (approval)' : 'User (pengisi)' }}{{ $u->bagian && $u->bagian !== $u->unit?->name ? ' · '.$u->bagian : '' }}</span>
                    @endif
                    @if ($u->status_akun === 'DITOLAK')
                        <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-label-sm font-bold bg-error-container/60 text-error" data-tip="{{ $u->catatan_verifikasi }}">Ditolak</span>
                    @endif
                </td>
                <td class="py-3 px-4 text-right whitespace-nowrap">
                    <a href="{{ route('pengguna.edit', $u) }}" class="p-1.5 rounded-full hover:bg-surface-container inline-flex" data-tip="Ubah / reset ke password standar"><x-icon name="edit" class="text-[18px]" /></a>
                    @unless ($u->is(auth()->user()))
                        <form action="{{ route('pengguna.destroy', $u) }}" method="POST" class="inline" data-confirm="Hapus akun {{ $u->email }}?">
                            @csrf @method('DELETE')
                            <button class="p-1.5 rounded-full hover:bg-error-container text-error inline-flex" data-tip="Hapus"><x-icon name="delete" class="text-[18px]" /></button>
                        </form>
                    @endunless
                </td>
            </tr>
        @endforeach
    </x-datatable>
</x-card>
