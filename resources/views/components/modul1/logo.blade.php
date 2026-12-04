{{-- Logo resmi Institut Teknologi Del (public/images/logo-del.png / logo-del.svg). --}}
@if (file_exists(public_path('images/logo-del.png')))
    <img src="{{ asset('images/logo-del.png') }}" alt="Logo Institut Teknologi Del" {{ $attributes->class('shrink-0 rounded-sm bg-white p-0.5 object-contain') }} />
@elseif (file_exists(public_path('images/logo-del.svg')))
    <img src="{{ asset('images/logo-del.svg') }}" alt="Logo Institut Teknologi Del" {{ $attributes->class('shrink-0 rounded-sm bg-white p-0.5 object-contain') }} />
@else
    <span {{ $attributes->class('flex shrink-0 items-center justify-center rounded-sm bg-white text-xs font-bold text-fite-primary') }}>del</span>
@endif
