<x-guest-layout>
    <div class="text-center mb-10">
        <h2 class="text-3xl font-bold text-gray-900">Selamat Datang Kembali</h2>
        <p class="text-sm text-gray-500 mt-2">Silakan login untuk mengakses akun Anda.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    @if (session('success'))
        <div class="mb-4 rounded-md bg-green-50 border border-green-200 p-4 text-sm text-green-700 font-medium">
            {{ session('success') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-6">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
            <div class="mt-1 relative rounded-md shadow-sm">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="far fa-envelope text-gray-400"></i>
                </div>
                <input id="email" class="block w-full pl-10 rounded-md border-gray-300 focus:border-blue-500 focus:ring-blue-500 sm:text-sm py-3" 
                       type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="nama@email.com" />
            </div>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
            <div class="mt-1 relative rounded-md shadow-sm">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fas fa-lock text-gray-400"></i>
                </div>
                <input id="password" class="block w-full pl-10 rounded-md border-gray-300 focus:border-blue-500 focus:ring-blue-500 sm:text-sm py-3" 
                       type="password" name="password" required autocomplete="current-password" placeholder="••••••••" />
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Ingat Saya') }}</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-sm font-medium text-blue-600 hover:text-blue-500" href="{{ route('password.request') }}">
                    {{ __('Lupa password?') }}
                </a>
            @endif
        </div>

        <div>
            <button type="submit" class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md shadow-sm text-sm font-bold text-white bg-blue-700 hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition transform hover:-translate-y-0.5">
                {{ __('Masuk ke Dashboard') }}
            </button>
        </div>
        
        <div class="relative mt-6">
            <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-gray-200"></div>
            </div>
            <div class="relative flex justify-center text-sm">
                <span class="px-2 bg-white text-gray-500">Atau</span>
            </div>
        </div>

        <div class="mt-6 rounded-xl border border-blue-100 bg-blue-50/60 p-4">
            <div class="flex items-center justify-between mb-2.5">
                <p class="text-xs font-bold uppercase tracking-wider text-blue-800 flex items-center gap-1.5">
                    <i class="fas fa-key"></i> Demo Accounts (1-Click Fill)
                </p>
                <span class="text-[11px] text-blue-600 font-mono">pw: password</span>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" onclick="fillDemo('admin@gudang.com', 'password')"
                        class="flex items-center justify-between px-3 py-2 rounded-lg bg-white border border-blue-200 hover:border-blue-500 hover:bg-blue-50 text-left transition shadow-sm">
                    <div>
                        <span class="block text-xs font-bold text-blue-700">Admin</span>
                        <span class="block text-[10px] text-gray-500 truncate">Full Access</span>
                    </div>
                    <i class="fas fa-user-shield text-blue-500 text-xs"></i>
                </button>
                <button type="button" onclick="fillDemo('manager@gudang.com', 'password')"
                        class="flex items-center justify-between px-3 py-2 rounded-lg bg-white border border-purple-200 hover:border-purple-500 hover:bg-purple-50 text-left transition shadow-sm">
                    <div>
                        <span class="block text-xs font-bold text-purple-700">Manager</span>
                        <span class="block text-[10px] text-gray-500 truncate">Approval & PO</span>
                    </div>
                    <i class="fas fa-user-tie text-purple-500 text-xs"></i>
                </button>
                <button type="button" onclick="fillDemo('staff@gudang.com', 'password')"
                        class="flex items-center justify-between px-3 py-2 rounded-lg bg-white border border-gray-200 hover:border-gray-500 hover:bg-gray-50 text-left transition shadow-sm">
                    <div>
                        <span class="block text-xs font-bold text-gray-700">Staff</span>
                        <span class="block text-[10px] text-gray-500 truncate">Input Transaksi</span>
                    </div>
                    <i class="fas fa-dolly text-gray-500 text-xs"></i>
                </button>
                <button type="button" onclick="fillDemo('supplier@pt.com', 'password')"
                        class="flex items-center justify-between px-3 py-2 rounded-lg bg-white border border-amber-200 hover:border-amber-500 hover:bg-amber-50 text-left transition shadow-sm">
                    <div>
                        <span class="block text-xs font-bold text-amber-700">Supplier</span>
                        <span class="block text-[10px] text-gray-500 truncate">Konfirmasi PO</span>
                    </div>
                    <i class="fas fa-truck-loading text-amber-500 text-xs"></i>
                </button>
            </div>
        </div>

        <div class="text-center mt-5">
            <p class="text-sm text-gray-600">
                Belum punya akun Supplier? 
                <a href="{{ route('register') }}" class="font-bold text-blue-600 hover:text-blue-500">
                    Daftar di sini
                </a>
            </p>
        </div>
    </form>

    <script>
        function fillDemo(email, password) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = password;
            document.getElementById('email').focus();
        }
    </script>
</x-guest-layout>