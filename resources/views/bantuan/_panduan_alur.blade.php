{{-- Diagram alur tindak lanjut (PDF panduan). Variabel: $alur [[judul, uraian], …] --}}
<table class="alur">
    <tr>
        @foreach ($alur as $i => [$j, $u])
            @if ($i)<td class="p">&#9654;</td>@endif
            <td class="k"><b>{{ $i + 1 }}. {{ $j }}</b>{{ $u }}</td>
        @endforeach
    </tr>
</table>
