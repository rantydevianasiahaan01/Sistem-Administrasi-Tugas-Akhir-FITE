{{-- Logo resmi Institut Teknologi Del. Tampil paling tinggi 80 px (h-20), jadi dipakai versi WebP 168×176 px
     (public/images/logo-del.webp, ±10 KB) yang cukup tajam untuk layar 2x; berkas asli 512 px (logo-del.png, ±36 KB)
     menjadi cadangan untuk peramban tanpa WebP. Atur tingginya saja (mis. class="h-11"); lebar mengikuti rasio. --}}
<picture class="contents">
    <source srcset="{{ asset('images/logo-del.webp') }}" type="image/webp" />
    <img src="{{ asset('images/logo-del.png') }}" alt="Logo Institut Teknologi Del" width="168" height="176"
         decoding="async" {{ $attributes->class('w-auto shrink-0 object-contain') }} />
</picture>
