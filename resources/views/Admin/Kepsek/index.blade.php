<x-app-layout>
    <div class="max-w-5xl mx-auto space-y-6">

        <!-- Hero Banner Header -->
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-biru-tua via-biru to-biru-tua text-white p-6 sm:p-8 shadow-xl border-b-4 border-emas">
            <!-- Subtle Watermark Logo -->
            <div class="absolute -right-8 -bottom-10 w-64 h-64 opacity-10 pointer-events-none">
                <img src="{{ asset('images/logo.png') }}" alt="Watermark Logo" class="w-full h-full object-contain">
            </div>

            <!-- Background Decorative Orbs & Grid -->
            <div class="absolute -right-20 -top-20 w-80 h-80 rounded-full bg-white/10 blur-3xl pointer-events-none"></div>
            <div class="absolute right-1/3 -bottom-20 w-60 h-60 rounded-full bg-emas/20 blur-2xl pointer-events-none"></div>

            <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-5">
                <div class="space-y-2">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/20 text-emas-terang text-xs font-semibold tracking-wide">
                        <img src="{{ asset('images/logo.png') }}" alt="Logo" class="w-3.5 h-3.5 object-contain">
                        <span>SMK ISLAM AL AMANAH SALEM - BREBES</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white leading-tight">
                        Manajemen & Reset Password Kepala Sekolah
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-200 max-w-2xl">
                        Atur kredensial akun, perbarui nama pimpinan, dan lakukan reset kata sandi akses login Kepala Sekolah.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center gap-1.5 px-4 py-2 rounded-2xl bg-white/10 border border-white/20 text-emas-terang text-xs font-bold tracking-wide">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        Hak Akses Administrator
                    </span>
                </div>
            </div>
        </div>

        <!-- Session Status Alert -->
        @if (session('status'))
            <div class="flex items-center gap-3 p-4 rounded-2xl bg-biru-muda border border-biru/20 text-biru-tua text-sm shadow-xs">
                <div class="w-8 h-8 rounded-xl bg-biru text-emas-terang flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div class="flex-1 font-medium">
                    {{ session('status') }}
                </div>
            </div>
        @endif

        @forelse ($kepsekList as $kepsek)
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start" x-data="{ showNewPw: false, showConfirmPw: false }">

                <!-- Profil Card (5 Cols) -->
                <div class="lg:col-span-5 bg-white rounded-3xl border border-garis p-6 shadow-xs space-y-6">
                    <div class="flex items-start gap-4">
                        <div class="w-16 h-16 rounded-2xl bg-emas text-biru-tua font-black text-2xl flex items-center justify-center shrink-0 shadow-md border border-emas/40">
                            {{ strtoupper(substr($kepsek->nama, 0, 1)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emas-muda text-teks border border-emas/30 text-[11px] font-bold tracking-wide mb-1">
                                Kepala Sekolah
                            </span>
                            <h2 class="text-lg font-bold text-biru-tua leading-snug">
                                {{ $kepsek->nama }}
                            </h2>
                            <p class="text-xs text-redup font-mono mt-0.5">
                                {{ '@' . $kepsek->username }}
                            </p>
                        </div>
                    </div>

                    <div class="p-4 rounded-2xl bg-krem border border-garis space-y-2 text-xs">
                        <div class="flex justify-between items-center text-redup">
                            <span>Status Akun:</span>
                            <span class="font-bold text-hijau bg-hijau-muda border border-hijau/20 px-2 py-0.5 rounded-md">Aktif</span>
                        </div>
                        <div class="flex justify-between items-center text-redup">
                            <span>Username Login:</span>
                            <span class="font-mono font-semibold text-teks">{{ $kepsek->username }}</span>
                        </div>
                        <div class="flex justify-between items-center text-redup">
                            <span>Email:</span>
                            <span class="font-mono text-teks">{{ $kepsek->email ?? '-' }}</span>
                        </div>
                        <div class="flex justify-between items-center text-redup">
                            <span>No. WhatsApp Kepsek:</span>
                            <span class="font-mono font-bold text-biru">{{ $pengaturan->no_wa_kepsek ?? 'Belum Diatur' }}</span>
                        </div>
                    </div>

                    <!-- Form Update Profil Nama & Username -->
                    <div class="pt-2 border-t border-garis">
                        <h3 class="text-xs font-bold text-biru-tua uppercase tracking-wider mb-3">
                            Perbarui Data Profil Pimpinan
                        </h3>
                        <form method="POST" action="{{ route('admin.kepsek.profile', $kepsek) }}" class="space-y-4">
                            @csrf
                            @method('PUT')

                            <div class="space-y-1">
                                <label class="block text-xs font-semibold text-teks">Nama Lengkap & Gelar</label>
                                <input type="text" name="nama" value="{{ old('nama', $kepsek->nama) }}" required
                                    class="w-full px-3.5 py-2 rounded-xl border border-garis text-sm focus:border-biru focus:ring-2 focus:ring-biru/20 outline-none bg-white text-teks">
                                @error('nama')
                                    <p class="text-merah text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-1">
                                <label class="block text-xs font-semibold text-teks">Username Login</label>
                                <input type="text" name="username" value="{{ old('username', $kepsek->username) }}" required
                                    class="w-full px-3.5 py-2 rounded-xl border border-garis text-sm font-mono focus:border-biru focus:ring-2 focus:ring-biru/20 outline-none bg-white text-teks">
                                @error('username')
                                    <p class="text-merah text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-1">
                                <div class="flex items-center justify-between">
                                    <label class="block text-xs font-semibold text-teks">Nomor WhatsApp Kepala Sekolah</label>
                                    <span class="text-[10px] text-redup">Untuk link persetujuan izin</span>
                                </div>
                                <input type="text" name="no_wa_kepsek" value="{{ old('no_wa_kepsek', $pengaturan->no_wa_kepsek) }}"
                                    placeholder="Contoh: 08123456789 atau 628123456789"
                                    class="w-full px-3.5 py-2 rounded-xl border border-garis text-sm font-mono focus:border-biru focus:ring-2 focus:ring-biru/20 outline-none bg-white text-teks">
                                <p class="text-[11px] text-redup">Nomor tujuan chat WhatsApp saat guru & staf mengajukan izin.</p>
                                @error('no_wa_kepsek')
                                    <p class="text-merah text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex justify-end pt-1">
                                <button type="submit"
                                    class="px-4 py-2 bg-biru-muda hover:bg-biru/10 text-biru-tua text-xs font-semibold rounded-xl border border-biru/20 transition-colors">
                                    Simpan Perubahan Profil
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Reset Password Card (7 Cols) -->
                <div class="lg:col-span-7 bg-white rounded-3xl border border-garis p-6 sm:p-7 shadow-xs space-y-6">
                    <div class="flex items-center gap-3 pb-4 border-b border-garis">
                        <div class="w-10 h-10 rounded-xl bg-biru-tua text-emas-terang flex items-center justify-center border border-emas/30 shadow-xs">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        </div>
                        <div>
                            <h3 class="font-bold text-biru-tua text-base leading-tight">
                                Formulir Reset Password Kepala Sekolah
                            </h3>
                            <p class="text-xs text-redup mt-0.5">
                                Masukkan kata sandi baru untuk akun login <strong class="text-teks">{{ $kepsek->nama }}</strong>.
                            </p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.kepsek.password', $kepsek) }}" class="space-y-5">
                        @csrf
                        @method('PUT')

                        <!-- Password Baru -->
                        <div class="space-y-1.5">
                            <label for="password" class="block text-xs font-bold text-teks uppercase tracking-wider">
                                Kata Sandi Baru <span class="text-merah">*</span>
                            </label>
                            <div class="relative">
                                <input :type="showNewPw ? 'text' : 'password'"
                                       id="password"
                                       name="password"
                                       required
                                       placeholder="Minimal 6 karakter"
                                       class="w-full pl-4 pr-11 py-2.5 rounded-xl border border-garis text-sm focus:border-biru focus:ring-2 focus:ring-biru/20 outline-none transition-all font-mono bg-white text-teks placeholder-redup/70">
                                <button type="button"
                                        @click="showNewPw = !showNewPw"
                                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-redup hover:text-teks cursor-pointer"
                                        aria-label="Tampilkan atau sembunyikan kata sandi">
                                    <svg x-show="!showNewPw" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <svg x-show="showNewPw" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                </button>
                            </div>
                            @error('password')
                                <p class="text-merah text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Konfirmasi Password Baru -->
                        <div class="space-y-1.5">
                            <label for="password_confirmation" class="block text-xs font-bold text-teks uppercase tracking-wider">
                                Konfirmasi Kata Sandi Baru <span class="text-merah">*</span>
                            </label>
                            <div class="relative">
                                <input :type="showConfirmPw ? 'text' : 'password'"
                                       id="password_confirmation"
                                       name="password_confirmation"
                                       required
                                       placeholder="Ulangi kata sandi baru"
                                       class="w-full pl-4 pr-11 py-2.5 rounded-xl border border-garis text-sm focus:border-biru focus:ring-2 focus:ring-biru/20 outline-none transition-all font-mono bg-white text-teks placeholder-redup/70">
                                <button type="button"
                                        @click="showConfirmPw = !showConfirmPw"
                                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-redup hover:text-teks cursor-pointer"
                                        aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi">
                                    <svg x-show="!showConfirmPw" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <svg x-show="showConfirmPw" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                                </button>
                            </div>
                        </div>

                        <div class="p-4 rounded-2xl bg-emas-muda border border-emas/30 text-xs text-teks flex items-start gap-3">
                            <svg class="w-4 h-4 text-emas-tua shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <div class="leading-relaxed">
                                <strong class="text-biru-tua font-bold">Petunjuk Keamanan:</strong>
                                Setelah password berhasil direset, silakan sampaikan kata sandi baru ini secara langsung atau melalui saluran komunikasi resmi kepada Kepala Sekolah. Kepala Sekolah juga dapat memperbarui passwordnya secara mandiri pada menu Profil.
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-3 border-t border-garis">
                            <button type="submit"
                                class="inline-flex items-center gap-2 px-6 py-2.5 bg-biru text-emas-terang font-semibold text-xs rounded-xl hover:bg-biru-tua border border-emas/40 shadow-xs transition-all uppercase tracking-wider">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                                </svg>
                                <span>Reset Password Kepala Sekolah</span>
                            </button>
                        </div>
                    </form>
                </div>

            </div>
        @empty
            <div class="bg-white rounded-3xl border border-garis p-12 text-center max-w-md mx-auto space-y-3">
                <div class="w-16 h-16 rounded-2xl bg-emas-muda text-emas-tua flex items-center justify-center mx-auto border border-emas/30">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </div>
                <h3 class="font-bold text-teks text-base">Belum Ada Akun Kepala Sekolah</h3>
                <p class="text-xs text-redup">
                    Akun pengguna dengan peran Kepala Sekolah belum terdaftar di database sistem.
                </p>
            </div>
        @endforelse

    </div>
</x-app-layout>
