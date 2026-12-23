<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Serrata Kost</title>

    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('serrata.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('serrata.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('serrata.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        a[href],
        button:not(:disabled) {
            cursor: pointer;
        }
        button:disabled {
            cursor: not-allowed;
        }
        @keyframes gentle-settle {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        @media (prefers-reduced-motion: no-preference) {
            .login-settle {
                animation: gentle-settle 0.45s cubic-bezier(0.22, 1, 0.36, 1) both;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
        }
    </style>
</head>
<body class="min-h-[100dvh] bg-[#f9f3ec] font-sans text-[#2f231d] antialiased selection:bg-[#f4e6d8] selection:text-[#2f231d]">
    <div class="flex min-h-[100dvh] flex-col items-center justify-center px-4 py-10 sm:px-6 sm:py-12">

        <main class="login-settle w-full max-w-[410px] rounded-[1.75rem] border border-[#eadfd2] bg-[#fffefd] px-6 pb-8 pt-9 text-center shadow-[0_20px_50px_-28px_rgba(120,62,42,0.2)] sm:px-8 sm:pt-10"
              x-data="{ showPassword: false, submitting: false }"
              @pageshow.window="submitting = false">

            <!-- Doorway Arch Crest -->
            <div class="mx-auto mb-5 flex h-[92px] w-[78px] items-center justify-center rounded-b-[14px] rounded-t-full bg-[#f4e6d8] p-3.5">
                <img src="{{ asset('serrata.png') }}"
                     alt="Logo Serrata Kost"
                     width="48"
                     height="48"
                     fetchpriority="high"
                     class="h-full w-full rounded-full object-contain">
            </div>

            <header class="mb-7">
                <h1 class="text-2xl font-bold tracking-[-0.02em] text-[#2f231d]">
                    Serrata Kost
                </h1>
                <p class="mt-2 text-sm leading-relaxed text-[#5e493e]">
                    Masuk untuk mengelola hunian, penghuni, dan pembayaran.
                </p>
            </header>

            @if(session('status'))
            <div role="status" class="mb-5 flex items-start gap-2.5 rounded-[14px] border border-emerald-700/25 bg-emerald-50 px-4 py-3 text-left text-sm font-medium text-emerald-900">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <span>{{ session('status') }}</span>
            </div>
            @endif

            @if(session('success'))
            <div role="status" class="mb-5 flex items-start gap-2.5 rounded-[14px] border border-emerald-700/25 bg-emerald-50 px-4 py-3 text-left text-sm font-medium text-emerald-900">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
            @endif

            @if(session('error'))
            <div role="alert" class="mb-5 flex items-start gap-2.5 rounded-[14px] border border-red-700/25 bg-red-50 px-4 py-3 text-left text-sm font-medium text-red-800">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="space-y-4 text-left" @submit="submitting = true">
                @csrf

                <!-- Email -->
                <div>
                    <label for="email" class="mb-1.5 block text-[13px] font-semibold text-[#46352c]">
                        Email
                    </label>
                    <input id="email"
                           type="email"
                           name="email"
                           value="{{ old('email') }}"
                           required
                           autofocus
                           autocomplete="username"
                           placeholder="email@contoh.com"
                           @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                           class="block min-h-[48px] w-full rounded-[14px] border {{ $errors->has('email') ? 'border-red-700' : 'border-[#8f7a6c]' }} bg-[#fffefd] px-4 py-3 text-sm text-[#2f231d] shadow-none transition-colors placeholder:text-[#7a665a] hover:border-[#5e493e] focus:border-brand-700 focus:outline-none focus:ring-4 focus:ring-brand-700/15">
                    @error('email')
                    <p id="email-error" role="alert" class="mt-2 flex items-start gap-1.5 text-sm font-medium text-red-700">
                        <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                        </svg>
                        <span>{{ $message }}</span>
                    </p>
                    @enderror
                </div>

                <!-- Password -->
                <div>
                    <label for="password" class="mb-1.5 block text-[13px] font-semibold text-[#46352c]">
                        Kata sandi
                    </label>
                    <div class="relative">
                        <input id="password"
                               :type="showPassword ? 'text' : 'password'"
                               type="password"
                               name="password"
                               required
                               autocomplete="current-password"
                               placeholder="Masukkan kata sandi"
                               @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                               class="block min-h-[48px] w-full rounded-[14px] border {{ $errors->has('password') ? 'border-red-700' : 'border-[#8f7a6c]' }} bg-[#fffefd] py-3 pl-4 pr-14 text-sm text-[#2f231d] shadow-none transition-colors placeholder:text-[#7a665a] hover:border-[#5e493e] focus:border-brand-700 focus:outline-none focus:ring-4 focus:ring-brand-700/15">
                        <button type="button"
                                @click="showPassword = !showPassword"
                                :aria-pressed="showPassword.toString()"
                                :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                aria-label="Tampilkan kata sandi"
                                class="absolute inset-y-0 right-0 flex min-h-[44px] min-w-[48px] items-center justify-center rounded-r-[14px] text-[#5e493e] transition-colors hover:bg-[#f4e6d8] hover:text-[#2f231d] focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-700">
                            <svg x-show="!showPassword" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12 18 18.75 12 18.75 2.25 12 2.25 12z" />
                                <circle cx="12" cy="12" r="2.75" />
                            </svg>
                            <svg x-cloak x-show="showPassword" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.58 10.58A2.75 2.75 0 0014.42 14.42M9.88 5.09A9.77 9.77 0 0112 4.88c6 0 9.75 7.12 9.75 7.12a17.64 17.64 0 01-3.16 4.19M6.23 6.23A17.77 17.77 0 002.25 12s3.75 6.75 9.75 6.75a9.7 9.7 0 004.1-.9" />
                            </svg>
                        </button>
                    </div>
                    @error('password')
                    <p id="password-error" role="alert" class="mt-2 flex items-start gap-1.5 text-sm font-medium text-red-700">
                        <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                        </svg>
                        <span>{{ $message }}</span>
                    </p>
                    @enderror
                </div>

                <div class="pt-2">
                    <button type="submit"
                            :disabled="submitting"
                            class="flex min-h-[48px] w-full items-center justify-center gap-2 rounded-[14px] bg-brand-700 px-5 py-3 text-sm font-semibold text-white transition-all duration-150 hover:bg-brand-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-800 active:scale-[0.985] disabled:opacity-75">
                        <svg x-cloak x-show="submitting" class="h-4 w-4 animate-spin motion-reduce:animate-none" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-30" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                            <path class="opacity-95" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                        </svg>
                        <span x-text="submitting ? 'Memproses...' : 'Masuk'">Masuk</span>
                    </button>
                </div>
            </form>

            <footer class="mt-6 text-xs text-[#5e493e]">
                <span>Sleman, Yogyakarta</span>
                <span aria-hidden="true">&middot;</span>
                <a href="{{ url('/') }}"
                   class="inline-flex min-h-[44px] items-center rounded-lg px-1 font-semibold text-brand-700 underline-offset-4 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                    Lihat Landing Page
                </a>
            </footer>
        </main>

        <p class="mt-5 text-center text-xs text-[#5e493e]">
            &copy; {{ date('Y') }} Serrata Kost
        </p>
    </div>
</body>
</html>
