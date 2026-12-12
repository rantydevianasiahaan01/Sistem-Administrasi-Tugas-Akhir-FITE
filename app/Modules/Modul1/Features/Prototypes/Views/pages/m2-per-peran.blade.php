{{-- Memilih tampilan prototipe sesuai peran (Figma punya layar berbeda per peran untuk URL yang sama). --}}
@php($peran = \App\Shared\Navigation\CurrentRole::for(auth()->user()))
@include('modul1-prototypes::pages.'.($peta[$peran] ?? $peta['*'] ?? reset($peta)))
