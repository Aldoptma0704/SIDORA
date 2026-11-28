<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — SIDORA | Dinas Provinsi Lampung</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        * { font-family: 'Inter', sans-serif; box-sizing: border-box; }

        :root {
            --merah:   #9B1C1C; /* merah Lampung */
            --merah-t: #7F1D1D;
            --emas:    #B7881C; /* emas/siger */
            --emas-t:  #92650A;
            --krem:    #FEF9EF;
        }

        /* ===== BACKGROUND KIRI ===== */
        .panel-kiri {
            background: linear-gradient(160deg, #7F1D1D 0%, #9B1C1C 45%, #B91C1C 100%);
            position: relative;
            overflow: hidden;
        }

        /* Motif batik geometris Lampung — tapis-inspired */
        .panel-kiri::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image:
                repeating-linear-gradient(45deg,  rgba(183,136,28,.08) 0px, rgba(183,136,28,.08) 1px, transparent 1px, transparent 20px),
                repeating-linear-gradient(-45deg, rgba(183,136,28,.08) 0px, rgba(183,136,28,.08) 1px, transparent 1px, transparent 20px);
            background-size: 28px 28px;
        }

        /* Lingkaran dekoratif */
        .deco-circle {
            position: absolute;
            border-radius: 50%;
            border: 1px solid rgba(183,136,28,.18);
        }
        .dc-1 { width: 320px; height: 320px; bottom: -100px; right: -100px; }
        .dc-2 { width: 200px; height: 200px; top: -60px;    left:  -60px; }
        .dc-3 { width: 130px; height: 130px; top: 38%;       left:  -40px; border-color: rgba(255,255,255,.08); }

        /* Garis emas horizontal pembatas */
        .emas-line {
            height: 3px;
            background: linear-gradient(90deg, transparent, #B7881C, transparent);
        }

        /* ===== PANEL KANAN ===== */
        .panel-kanan {
            background: #FAFAFA;
        }

        /* Input styles */
        .field-wrap { position: relative; }
        .field-wrap .fi {
            position: absolute; left: 14px; top: 50%;
            transform: translateY(-50%); color: #9ca3af;
            pointer-events: none; font-size: .85rem;
            transition: color .2s;
        }
        .field-input {
            width: 100%;
            padding: .75rem 2.75rem .75rem 2.75rem;
            border: 1.5px solid #E5E7EB;
            border-radius: .75rem;
            font-size: .875rem;
            color: #1f2937;
            background: #fff;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
        }
        .field-input:focus {
            border-color: var(--merah);
            box-shadow: 0 0 0 3px rgba(155,28,28,.1);
        }
        .field-input:focus + .fi, .field-input:focus ~ .fi { color: var(--merah); }
        .field-input.err { border-color: #ef4444; }

        /* Toggle password */
        .toggle-eye {
            position: absolute; right: 13px; top: 50%;
            transform: translateY(-50%); color: #9ca3af;
            cursor: pointer; padding: 4px; transition: color .2s;
            background: none; border: none; outline: none;
        }
        .toggle-eye:hover { color: var(--merah); }

        /* Login button */
        .btn-masuk {
            background: linear-gradient(135deg, var(--merah) 0%, var(--merah-t) 100%);
            color: #fff; border: none; cursor: pointer;
            transition: all .25s ease;
            box-shadow: 0 4px 14px rgba(155,28,28,.3);
        }
        .btn-masuk:hover:not(:disabled) {
            background: linear-gradient(135deg, #B91C1C 0%, var(--merah) 100%);
            box-shadow: 0 6px 20px rgba(155,28,28,.4);
            transform: translateY(-1px);
        }
        .btn-masuk:active:not(:disabled) { transform: translateY(0); }
        .btn-masuk:disabled { opacity: .65; cursor: not-allowed; }

        /* Spinner */
        @keyframes spin { to { transform: rotate(360deg); } }
        .spinner-ring {
            width: 18px; height: 18px;
            border: 2px solid rgba(255,255,255,.3);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin .75s linear infinite;
        }

        /* Alert */
        .alert {
            border-radius: .75rem;
            font-size: .82rem;
            padding: .65rem 1rem;
            display: flex; align-items: flex-start; gap: .5rem;
        }
        .alert-err  { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; border-left: 3px solid #ef4444; }
        .alert-ok   { background: #f0fdf4; border: 1px solid #bbf7d0; color: #15803d; border-left: 3px solid #22c55e; }

        /* Info chip (badge peran) */
        .role-chip {
            display: inline-flex; align-items: center; gap: .4rem;
            padding: .3rem .75rem; border-radius: 999px;
            font-size: .72rem; font-weight: 600;
            background: rgba(183,136,28,.12);
            border: 1px solid rgba(183,136,28,.3);
            color: var(--emas);
        }

        /* Stat item di panel kiri */
        .stat-item {
            border-left: 2px solid rgba(183,136,28,.4);
            padding-left: .75rem;
        }

        /* Responsive */
        @media (max-width: 1023px) {
            .panel-kiri { display: none !important; }
        }
    </style>
</head>
<body class="min-h-screen bg-gray-100 flex items-center justify-center p-4">

<div class="w-full max-w-5xl rounded-2xl overflow-hidden shadow-2xl flex" style="min-height:580px">

    {{-- ═══════════════════════════════════════════
         PANEL KIRI — Identitas Dinas Lampung
    ════════════════════════════════════════════ --}}
    <div class="panel-kiri w-5/12 flex-shrink-0 flex flex-col justify-between p-10 relative hidden lg:flex">
        <div class="deco-circle dc-1"></div>
        <div class="deco-circle dc-2"></div>
        <div class="deco-circle dc-3"></div>

        {{-- Logo & Nama Dinas --}}
        <div class="relative z-10">
            {{-- Emblem / placeholder logo --}}
            <div class="w-20 h-20 rounded-2xl bg-white/10 border border-white/20 flex items-center justify-center mb-6 shadow-lg">
                {{-- Ganti src dengan logo instansi yang sebenarnya --}}
                <i class="fas fa-landmark text-yellow-300 text-4xl"></i>
            </div>

            <div class="emas-line w-16 mb-5 rounded-full"></div>

            <h1 class="text-white font-black text-2xl leading-snug mb-1">SIDORA</h1>
            <p class="text-red-200 text-sm font-medium mb-1">Sistem Informasi Dokumen Resmi</p>
            <p class="text-red-200/70 text-xs">Pemerintah Provinsi Lampung</p>

            <div class="emas-line w-24 mt-5 mb-8 rounded-full"></div>

            {{-- Deskripsi singkat --}}
            <p class="text-red-100/80 text-sm leading-relaxed max-w-xs">
                Platform pengelolaan surat dinas digital — pembuatan, penandatanganan, disposisi, hingga pengarsipan dalam satu sistem terintegrasi.
            </p>
        </div>

        {{-- Info bawah --}}
        <div class="relative z-10 space-y-5">
            {{-- Statistik ringkas --}}
            <div class="grid grid-cols-3 gap-3">
                @foreach([
                    ['val' => '3',    'lab' => 'Peran Akses'],
                    ['val' => 'PDF',  'lab' => 'Format Dokumen'],
                    ['val' => '24/7', 'lab' => 'Akses Sistem'],
                ] as $s)
                <div class="stat-item">
                    <div class="text-yellow-300 font-black text-lg leading-none">{{ $s['val'] }}</div>
                    <div class="text-red-200/60 text-xs mt-0.5">{{ $s['lab'] }}</div>
                </div>
                @endforeach
            </div>

            {{-- Role chips --}}
            <div class="flex flex-wrap gap-2">
                @foreach([
                    ['icon' => 'fas fa-crown',    'label' => 'Admin'],
                    ['icon' => 'fas fa-user-tie', 'label' => 'Pegawai'],
                    ['icon' => 'fas fa-star',     'label' => 'Pimpinan'],
                ] as $r)
                <span class="role-chip">
                    <i class="{{ $r['icon'] }} text-yellow-400 text-xs"></i>
                    {{ $r['label'] }}
                </span>
                @endforeach
            </div>

            <p class="text-red-200/40 text-xs pt-2 border-t border-white/10">
                © {{ date('Y') }} Pemerintah Provinsi Lampung
            </p>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════
         PANEL KANAN — Form Login
    ════════════════════════════════════════════ --}}
    <div class="panel-kanan flex-1 flex flex-col justify-center px-10 py-12">

        {{-- Header mobile (muncul di layar kecil saja) --}}
        <div class="flex items-center gap-3 mb-8 lg:hidden justify-center">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center shadow" style="background:var(--merah)">
                <i class="fas fa-landmark text-yellow-300"></i>
            </div>
            <div>
                <div class="font-black text-gray-800 text-lg">SIDORA</div>
                <div class="text-xs text-gray-500">Pemerintah Provinsi Lampung</div>
            </div>
        </div>

        {{-- Judul form --}}
        <div class="mb-7">
            <h2 class="text-2xl font-black text-gray-800">Masuk ke Sistem</h2>
            <p class="text-gray-500 text-sm mt-1">Masukkan kredensial akun yang telah diberikan oleh administrator</p>
            <div class="mt-3 h-0.5 w-10 rounded-full" style="background:var(--merah)"></div>
        </div>

        {{-- Flash messages --}}
        @if (session('success'))
        <div class="alert alert-ok mb-5">
            <i class="fas fa-check-circle mt-0.5 flex-shrink-0"></i>
            <span>{{ session('success') }}</span>
        </div>
        @endif

        @if ($errors->any())
        <div class="alert alert-err mb-5">
            <i class="fas fa-exclamation-circle mt-0.5 flex-shrink-0"></i>
            <span>{{ $errors->first() }}</span>
        </div>
        @endif

        {{-- Form --}}
        <form id="fLogin" method="POST" action="{{ route('login.process') }}" novalidate>
            @csrf

            {{-- Email --}}
            <div class="mb-4">
                <label for="email" class="block text-xs font-semibold text-gray-600 uppercase tracking-wide mb-1.5">
                    Alamat Email
                </label>
                <div class="field-wrap">
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autocomplete="email"
                        placeholder="email@lampungprov.go.id"
                        class="field-input {{ $errors->has('email') ? 'err' : '' }}"
                    >
                    <i class="fas fa-envelope fi"></i>
                </div>
            </div>

            {{-- Password --}}
            <div class="mb-5">
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="block text-xs font-semibold text-gray-600 uppercase tracking-wide">
                        Kata Sandi
                    </label>
                    <a href="{{ route('reset.password.form') }}"
                       class="text-xs font-medium hover:underline"
                       style="color:var(--merah)">
                        Lupa kata sandi?
                    </a>
                </div>
                <div class="field-wrap">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••"
                        class="field-input {{ $errors->has('password') ? 'err' : '' }}"
                    >
                    <i class="fas fa-lock fi"></i>
                    <button type="button" class="toggle-eye" id="togglePw" aria-label="Tampilkan/sembunyikan kata sandi">
                        <i class="fas fa-eye text-sm" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            {{-- Tombol Masuk --}}
            <button type="submit" id="btnMasuk"
                class="btn-masuk w-full py-3.5 rounded-xl font-bold text-sm flex items-center justify-center gap-2">
                <span id="btnLabel">
                    <i class="fas fa-sign-in-alt mr-1"></i>
                    Masuk ke Sistem
                </span>
                <span id="btnSpinner" class="spinner-ring hidden"></span>
            </button>
        </form>

        {{-- Divider --}}
        <div class="relative flex items-center my-7">
            <div class="flex-1 border-t border-gray-200"></div>
            <span class="mx-3 text-xs text-gray-400 font-medium">Informasi Akses</span>
            <div class="flex-1 border-t border-gray-200"></div>
        </div>

        {{-- Info box --}}
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800 space-y-1.5">
            <div class="flex items-center gap-2 font-semibold mb-2 text-amber-900">
                <i class="fas fa-circle-info"></i>
                Panduan Masuk
            </div>
            <div class="flex items-start gap-2">
                <i class="fas fa-dot-circle text-amber-500 mt-0.5 flex-shrink-0 text-xs"></i>
                <span>Akun hanya diberikan oleh <strong>Administrator</strong> sistem.</span>
            </div>
            <div class="flex items-start gap-2">
                <i class="fas fa-dot-circle text-amber-500 mt-0.5 flex-shrink-0 text-xs"></i>
                <span>Jika lupa kata sandi, gunakan tautan <strong>Lupa kata sandi</strong> di atas.</span>
            </div>
            <div class="flex items-start gap-2">
                <i class="fas fa-dot-circle text-amber-500 mt-0.5 flex-shrink-0 text-xs"></i>
                <span>Kesulitan akses? Hubungi admin IT dinas Anda.</span>
            </div>
        </div>

        {{-- Footer --}}
        <p class="text-center text-xs text-gray-400 mt-8">
            © {{ date('Y') }} SIDORA — Sistem Informasi Dokumen Resmi
            <br class="sm:hidden">
            <span class="hidden sm:inline"> · </span>
            Pemerintah Provinsi Lampung
        </p>
    </div>

</div>{{-- end card --}}

<script>
    // Toggle show/hide password
    document.getElementById('togglePw').addEventListener('click', function () {
        const pwd  = document.getElementById('password');
        const icon = document.getElementById('eyeIcon');
        const show = pwd.type === 'password';
        pwd.type   = show ? 'text' : 'password';
        icon.classList.toggle('fa-eye',      !show);
        icon.classList.toggle('fa-eye-slash', show);
    });

    // Loading state saat submit
    document.getElementById('fLogin').addEventListener('submit', function () {
        const btn     = document.getElementById('btnMasuk');
        const label   = document.getElementById('btnLabel');
        const spinner = document.getElementById('btnSpinner');
        btn.disabled  = true;
        label.classList.add('hidden');
        spinner.classList.remove('hidden');
        // Fallback jika redirect gagal
        setTimeout(() => {
            btn.disabled = false;
            label.classList.remove('hidden');
            spinner.classList.add('hidden');
        }, 12000);
    });

    // Auto-focus field email jika kosong
    window.addEventListener('load', () => {
        const e = document.getElementById('email');
        if (!e.value) e.focus();
    });
</script>
</body>
</html>
