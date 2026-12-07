{{-- 403: halaman di luar hak akses peran. Arahkan ke menu yang boleh dibuka, bukan pesan bawaan Laravel. --}}
@extends('layouts.tamu', ['judul' => 'Akses Ditolak'])

@section('isi')
    <h1 class="judul-panel">Akses ditolak</h1>
    @php($u = auth()->user())
    <p class="mt-2 text-isi text-slate-600">
        @if ($exception?->getMessage() && $exception->getMessage() !== 'This action is unauthorized.')
            {{ $exception->getMessage() }}
        @else
            Peran Anda belum memiliki hak akses ke halaman ini.
        @endif
    </p>
    @if ($u)
        <p class="mt-2 text-isi text-slate-600">Peran: <b>{{ $u->getRoleNames()->implode(', ') ?: 'belum ada' }}</b>. Hak akses diatur Super Admin di Pengaturan &gt; Peran &amp; Hak Akses.</p>
        <a href="{{ \App\Support\MenuAplikasi::halamanAwal($u) }}" class="tombol-primer mt-4 w-full justify-center">Ke halaman awal saya</a>
        <form method="POST" action="{{ route('logout') }}" class="mt-3 text-center">@csrf
            <button class="text-isi text-slate-500 hover:underline">Keluar</button>
        </form>
    @else
        <a href="{{ route('login') }}" class="tombol-primer mt-4 w-full justify-center">Masuk</a>
    @endif
@endsection
