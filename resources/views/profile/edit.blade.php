<x-layouts.app title="Profil Saya">
    <h1 class="mb-6 text-2xl font-bold text-slate-800">Profil Saya</h1>
    <div class="max-w-2xl space-y-5">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="mb-3 text-lg font-bold">Informasi Akun</h2>
            <p class="font-semibold">{{ $user->nama }}</p>
            <p class="mt-1 text-sm text-slate-600">{{ $user->email }}</p>
            <p class="mt-1 text-sm capitalize text-slate-500">{{ $user->role }}</p>
        </section>
        <form method="POST" action="{{ route('profile.password') }}" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            @method('PUT')
            <h2 class="mb-2 text-lg font-bold">Ganti Password</h2>
            <p class="mb-5 text-sm text-slate-500">Gunakan password baru dengan minimal 8 karakter.</p>
            <div class="mb-4">
                <label for="current_password" class="mb-1 block text-sm font-semibold">Password Lama</label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password" required class="input input-bordered w-full">
                @error('current_password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="mb-4">
                <label for="password" class="mb-1 block text-sm font-semibold">Password Baru</label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="255" required class="input input-bordered w-full">
                @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="mb-5">
                <label for="password_confirmation" class="mb-1 block text-sm font-semibold">Konfirmasi Password Baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="input input-bordered w-full">
                @error('password_confirmation') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <button class="btn border-0 bg-indigo-700 text-white hover:bg-indigo-800" type="submit">Simpan Password</button>
        </form>
    </div>
</x-layouts.app>
