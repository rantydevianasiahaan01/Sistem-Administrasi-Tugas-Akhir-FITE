{{-- Form ganti kata sandi bersama (Profil Saya dan halaman wajib ganti). Error di bag "password". --}}
@php($bag = $errors->getBag('password'))
<form
    method="POST" action="{{ route('m1.profile.password.update') }}" class="mt-5 grid max-w-[636px] gap-4"
    x-data="{ baru: '', ulang: '' }"
>
    @csrf
    @method('PUT')

    @foreach ([
        'current_password' => ['Kata sandi lama', 'current-password', null],
        'password' => ['Kata sandi baru', 'new-password', 'baru'],
        'password_confirmation' => ['Ulangi kata sandi baru', 'new-password', 'ulang'],
    ] as $name => [$label, $auto, $model])
        <div x-data="{ lihat: false }">
            <label for="{{ $name }}" class="text-[13px] font-medium text-fite-text">{{ $label }} <span class="text-fite-danger" aria-hidden="true">*</span></label>
            <div class="relative mt-2">
                <input
                    id="{{ $name }}" name="{{ $name }}" :type="lihat ? 'text' : 'password'" type="password"
                    autocomplete="{{ $auto }}" required
                    @if ($model) x-model="{{ $model }}" @endif
                    @if ($bag->has($name)) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
                    @class([
                        'h-10 w-full rounded-lg border bg-white px-3 pe-11 text-sm text-fite-text placeholder:text-fite-placeholder focus:outline-none focus:ring-2 focus:ring-fite-primary/20',
                        'border-fite-danger' => $bag->has($name),
                        'border-fite-input focus:border-fite-primary' => ! $bag->has($name),
                    ])
                />
                <button type="button" x-on:click="lihat = !lihat" class="absolute inset-y-0 end-0 flex w-11 items-center justify-center text-fite-text-secondary" :aria-label="lihat ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
                    <flux:icon.eye x-show="!lihat" variant="outline" class="size-5" />
                    <flux:icon.eye-slash x-show="lihat" x-cloak variant="outline" class="size-5" />
                </button>
            </div>
            @if ($bag->has($name))
                <p id="{{ $name }}-error" class="mt-1 text-xs text-fite-danger">{{ $bag->first($name) }}</p>
            @endif
        </div>
    @endforeach

    {{-- Syarat kata sandi (dicek langsung saat mengetik; server tetap memvalidasi) --}}
    <ul class="space-y-1.5 text-sm" aria-label="Syarat kata sandi">
        @foreach ([
            ['baru.length >= 8', 'Minimal 8 karakter'],
            ['/[A-Za-z]/.test(baru) && /[0-9]/.test(baru)', 'Ada huruf dan angka'],
            ["baru !== '' && baru === ulang", 'Kedua isian sama'],
        ] as [$cek, $teks])
            <li class="flex items-center gap-2" :class="({{ $cek }}) ? 'text-fite-success' : 'text-fite-text-secondary'">
                <flux:icon.check-circle x-show="{{ $cek }}" variant="solid" class="size-4" />
                <span x-show="!({{ $cek }})" class="size-4 rounded-full border border-fite-border"></span>
                {{ $teks }}
            </li>
        @endforeach
        <li class="flex items-center gap-2 text-fite-text-secondary">
            <span class="size-4 rounded-full border border-fite-border"></span> Berbeda dari kata sandi saat ini (dicek saat disimpan)
        </li>
    </ul>

    <div>
        <x-ui.button type="submit" :class="$fullWidth ?? false ? 'w-full' : ''">{{ $submitLabel }}</x-ui.button>
    </div>
</form>
