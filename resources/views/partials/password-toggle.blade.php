{{-- Tombol ikon mata untuk menampilkan/menyembunyikan kata sandi. Pakai: @include('partials.password-toggle', ['target' => 'password']) di dalam wadah .relative, input diberi kelas pr-12. --}}
<button type="button" data-toggle-pass="{{ $target }}" aria-pressed="false" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi"
        class="absolute inset-y-0 right-0 flex min-w-[44px] items-center justify-center px-3 text-ink-3 hover:text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-school">
    {{-- mata terbuka: kata sandi sedang tersembunyi --}}
    <svg data-eye="show" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
    {{-- mata dicoret: kata sandi sedang terlihat --}}
    <svg data-eye="hide" class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 19c-6.5 0-10-7-10-7a18.5 18.5 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><path d="M1 1l22 22"/></svg>
</button>
