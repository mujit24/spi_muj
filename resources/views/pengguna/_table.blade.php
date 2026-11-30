{{-- Daftar akun --}}
<x-card padding="md">
    <x-datatable :headers="['Nama', 'Username', 'Peran', 'Unit', ['label' => 'Aksi', 'class' => 'text-right']]" :empty="$list->isEmpty()">
        @foreach ($list as $u)
            <tr class="hover:bg-surface-container-low/60">
                <td class="py-3 px-4"><span class="text-body-sm font-semibold block">{{ $u->name }}</span><span class="text-label-sm text-on-surface-variant">{{ $u->email }}</span></td>
                <td class="py-3 px-4 text-body-sm font-mono">{{ $u->username }}</td>
                <td class="py-3 px-4"><span class="px-2.5 py-1 rounded-full text-label-sm font-bold {{ ['SPI' => 'bg-inverse-surface text-inverse-on-surface', 'PIMPINAN' => 'bg-primary-container text-on-primary-fixed', 'AUDITEE' => 'bg-surface-container-high'][$u->role] ?? '' }}">{{ config('spi.role.'.$u->role) }}</span></td>
                <td class="py-3 px-4 text-body-sm">{{ $u->unit?->name ?? '–' }}</td>
                <td class="py-3 px-4 text-right whitespace-nowrap">
                    <a href="{{ route('pengguna.edit', $u) }}" class="p-1.5 rounded-full hover:bg-surface-container inline-flex" data-tip="Ubah / reset password"><x-icon name="edit" class="text-[18px]" /></a>
                    @unless ($u->is(auth()->user()))
                        <form action="{{ route('pengguna.destroy', $u) }}" method="POST" class="inline" data-confirm="Hapus akun {{ $u->username }}?">
                            @csrf @method('DELETE')
                            <button class="p-1.5 rounded-full hover:bg-error-container text-error inline-flex" data-tip="Hapus"><x-icon name="delete" class="text-[18px]" /></button>
                        </form>
                    @endunless
                </td>
            </tr>
        @endforeach
    </x-datatable>
</x-card>
