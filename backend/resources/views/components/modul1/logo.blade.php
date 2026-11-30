{{-- Logo resmi Institut Teknologi Del (public/images/logo-del.svg). --}}
@if (file_exists(public_path('images/logo-del.svg')))
    <img src="{{ asset('images/logo-del.svg') }}" alt="Logo Institut Teknologi Del" {{ $attributes->class('shrink-0') }} />
@else
    {{-- Cadangan sementara bila file logo belum diunduh --}}
    <span {{ $attributes->class('flex shrink-0 items-center justify-center rounded bg-white text-xs font-bold text-fite-primary') }}>del</span>
@endif
