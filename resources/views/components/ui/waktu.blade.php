{{--
    Waktu realtime (masukan 7 Des 2026 no. 12): tanggal-jam WIB + keterangan relatif yang diperbarui otomatis
    di browser ("baru saja", "5 menit lalu", "2 jam lalu", "kemarin").
    Pemakaian: <x-ui.waktu :at="$model->created_at" />   ·   tanpa tanggal: <x-ui.waktu :at="$x" :absolut="false" />
--}}
@props(['at' => null, 'absolut' => true])
@php($ts = $at ? \Carbon\CarbonImmutable::parse($at) : null)
@if ($ts)
    <time datetime="{{ $ts->toIso8601String() }}" title="{{ \App\Shared\Support\TanggalWib::singkat($ts) }}"
        x-data="fiteWaktu('{{ $ts->toIso8601String() }}')" {{ $attributes->class('whitespace-nowrap') }}>
        @if ($absolut)<span>{{ \App\Shared\Support\TanggalWib::singkat($ts) }}</span>@endif
        <span x-text="relatif" @class(['block text-[11px] text-fite-text-secondary' => $absolut])>{{ $ts->locale('id')->diffForHumans() }}</span>
    </time>
@else
    <span {{ $attributes }}>—</span>
@endif
