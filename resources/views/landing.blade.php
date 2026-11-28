<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIDORA — Sistem Informasi Dokumen Resmi</title>
    <meta name="description" content="SIDORA adalah platform digital pengelolaan surat dinas instansi pemerintah yang aman, cepat, dan terintegrasi.">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap');
        * { font-family: 'Inter', sans-serif; }

        /* ===== Animated gradient background ===== */
        .hero-bg {
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 30%, #1e3a8a 65%, #1d4ed8 100%);
            position: relative;
            overflow: hidden;
        }

        /* Orbs / Blobs */
        .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.18;
            animation: drift 12s ease-in-out infinite alternate;
        }
        .orb-1 { width: 600px; height: 600px; background: #818cf8; top: -200px; right: -150px; animation-delay: 0s; }
        .orb-2 { width: 500px; height: 500px; background: #38bdf8; bottom: -180px; left: -120px; animation-delay: 3s; }
        .orb-3 { width: 350px; height: 350px; background: #34d399; top: 40%; left: 35%; animation-delay: 6s; }

        @keyframes drift {
            from { transform: translate(0, 0) scale(1); }
            to   { transform: translate(30px, -30px) scale(1.08); }
        }

        /* Grid pattern overlay */
        .grid-pattern {
            background-image: linear-gradient(rgba(255,255,255,.025) 1px, transparent 1px),
                              linear-gradient(90deg, rgba(255,255,255,.025) 1px, transparent 1px);
            background-size: 60px 60px;
        }

        /* Glass card */
        .glass {
            background: rgba(255, 255, 255, 0.07);
            border: 1px solid rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }
        .glass-white {
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(16px);
        }

        /* Feature card hover */
        .feature-card {
            transition: transform .3s ease, box-shadow .3s ease, border-color .3s ease;
        }
        .feature-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 20px 40px rgba(0,0,0,.18);
            border-color: rgba(99, 102, 241, 0.4);
        }

        /* Stat counter glow */
        .stat-num { text-shadow: 0 0 24px rgba(129, 140, 248, 0.5); }

        /* Badge pill */
        .badge {
            background: rgba(99, 102, 241, 0.2);
            border: 1px solid rgba(99, 102, 241, 0.4);
        }

        /* Smooth scroll */
        html { scroll-behavior: smooth; }

        /* CTA button */
        .btn-cta {
            background: linear-gradient(135deg, #6366f1, #4f46e5);
            transition: all .3s ease;
            box-shadow: 0 4px 20px rgba(99, 102, 241, 0.4);
        }
        .btn-cta:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 28px rgba(99, 102, 241, 0.55);
        }

        /* Navbar */
        .navbar {
            transition: background .4s ease, box-shadow .4s ease;
        }
        .navbar.scrolled {
            background: rgba(15, 23, 42, 0.92) !important;
            box-shadow: 0 2px 20px rgba(0,0,0,.3);
            backdrop-filter: blur(16px);
        }

        /* Timeline dot */
        .step-dot {
            background: linear-gradient(135deg, #6366f1, #818cf8);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.2);
        }

        /* Underline animation for nav links */
        .nav-link::after {
            content: '';
            display: block;
            height: 2px;
            width: 0;
            background: #818cf8;
            transition: width .3s ease;
            margin-top: 2px;
        }
        .nav-link:hover::after { width: 100%; }

        /* Role cards */
        .role-card {
            transition: all .3s ease;
        }
        .role-card:hover {
            transform: translateY(-4px) scale(1.02);
        }

        /* Animated entrance */
        .fade-up {
            opacity: 0;
            transform: translateY(32px);
            transition: opacity .6s ease, transform .6s ease;
        }
        .fade-up.visible {
            opacity: 1;
            transform: translateY(0);
        }

        @media (max-width: 640px) {
            .orb { display: none; }
        }
    </style>
</head>
<body class="bg-slate-950 text-white">

<!-- ===== NAVBAR ===== -->
<nav id="navbar" class="navbar fixed top-0 left-0 right-0 z-50 px-6 py-4">
    <div class="max-w-7xl mx-auto flex items-center justify-between">
        <!-- Logo -->
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 to-blue-600 flex items-center justify-center shadow-lg">
                <i class="fas fa-file-contract text-white text-sm"></i>
            </div>
            <div>
                <span class="font-bold text-lg tracking-tight text-white">SIDORA</span>
                <span class="hidden sm:block text-xs text-slate-400 -mt-1">Sistem Dokumen Resmi</span>
            </div>
        </div>

        <!-- Nav Links -->
        <div class="hidden md:flex items-center gap-8 text-sm font-medium text-slate-300">
            <a href="#fitur" class="nav-link hover:text-white transition-colors">Fitur</a>
            <a href="#cara-kerja" class="nav-link hover:text-white transition-colors">Cara Kerja</a>
            <a href="#peran" class="nav-link hover:text-white transition-colors">Peran</a>
            <a href="#statistik" class="nav-link hover:text-white transition-colors">Statistik</a>
        </div>

        <!-- CTA -->
        <a href="{{ route('login') }}" class="btn-cta text-sm font-semibold px-5 py-2.5 rounded-xl text-white flex items-center gap-2">
            <i class="fas fa-sign-in-alt text-xs"></i>
            Masuk ke Sistem
        </a>
    </div>
</nav>


<!-- ===== HERO SECTION ===== -->
<section class="hero-bg grid-pattern min-h-screen flex items-center pt-20 pb-16">
    <!-- Background orbs -->
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>

    <div class="max-w-7xl mx-auto px-6 relative z-10">
        <div class="grid lg:grid-cols-2 gap-16 items-center">
            <!-- Left: Text -->
            <div>
                <div class="badge inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-semibold text-indigo-300 mb-6">
                    <span class="w-2 h-2 bg-indigo-400 rounded-full animate-pulse"></span>
                    Platform Surat Dinas Digital
                </div>

                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-black leading-tight mb-6">
                    Kelola <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-400 to-sky-400">Surat Dinas</span><br>
                    Lebih Cepat & Aman
                </h1>

                <p class="text-slate-300 text-lg leading-relaxed mb-10 max-w-lg">
                    SIDORA menghadirkan solusi manajemen dokumen resmi instansi yang terintegrasi — dari pembuatan, penandatanganan, disposisi, hingga pengarsipan digital dalam satu platform.
                </p>

                <div class="flex flex-col sm:flex-row gap-4">
                    <a href="{{ route('login') }}" class="btn-cta text-center font-bold py-4 px-8 rounded-2xl text-white text-sm flex items-center justify-center gap-2">
                        <i class="fas fa-rocket"></i>
                        Mulai Sekarang
                    </a>
                    <a href="#fitur" class="glass text-center font-semibold py-4 px-8 rounded-2xl text-slate-200 text-sm hover:bg-white/10 transition-all flex items-center justify-center gap-2">
                        <i class="fas fa-play-circle"></i>
                        Lihat Fitur
                    </a>
                </div>

                <!-- Trust badges -->
                <div class="flex items-center gap-6 mt-10">
                    <div class="flex items-center gap-2 text-slate-400 text-xs">
                        <i class="fas fa-shield-alt text-green-400"></i>
                        <span>Terenkripsi & Aman</span>
                    </div>
                    <div class="flex items-center gap-2 text-slate-400 text-xs">
                        <i class="fas fa-lock text-indigo-400"></i>
                        <span>CSRF Protected</span>
                    </div>
                    <div class="flex items-center gap-2 text-slate-400 text-xs">
                        <i class="fas fa-cloud text-sky-400"></i>
                        <span>Cloud Ready</span>
                    </div>
                </div>
            </div>

            <!-- Right: Dashboard preview mockup -->
            <div class="relative hidden lg:block">
                <!-- Main card -->
                <div class="glass rounded-3xl p-6 shadow-2xl">
                    <!-- Topbar mockup -->
                    <div class="flex items-center justify-between mb-5">
                        <div>
                            <div class="text-xs text-slate-400">Dashboard Admin</div>
                            <div class="font-bold text-sm">Selamat datang, Admin 👋</div>
                        </div>
                        <div class="flex gap-1.5">
                            <div class="w-3 h-3 rounded-full bg-red-400"></div>
                            <div class="w-3 h-3 rounded-full bg-yellow-400"></div>
                            <div class="w-3 h-3 rounded-full bg-green-400"></div>
                        </div>
                    </div>

                    <!-- Stat row -->
                    <div class="grid grid-cols-3 gap-3 mb-5">
                        <div class="bg-indigo-500/20 rounded-2xl p-3 text-center">
                            <div class="text-2xl font-black text-indigo-300">24</div>
                            <div class="text-xs text-slate-400 mt-1">Surat Masuk</div>
                        </div>
                        <div class="bg-sky-500/20 rounded-2xl p-3 text-center">
                            <div class="text-2xl font-black text-sky-300">18</div>
                            <div class="text-xs text-slate-400 mt-1">Surat Keluar</div>
                        </div>
                        <div class="bg-emerald-500/20 rounded-2xl p-3 text-center">
                            <div class="text-2xl font-black text-emerald-300">6</div>
                            <div class="text-xs text-slate-400 mt-1">Pending</div>
                        </div>
                    </div>

                    <!-- Recent items -->
                    <div class="space-y-2.5">
                        <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-3">Surat Terbaru</div>
                        @foreach([
                            ['icon' => 'fas fa-envelope-open-text', 'color' => 'text-indigo-400 bg-indigo-500/15', 'title' => 'Undangan Rapat Koordinasi', 'status' => 'Disetujui', 'sbg' => 'bg-green-500/20 text-green-400'],
                            ['icon' => 'fas fa-file-alt', 'color' => 'text-sky-400 bg-sky-500/15', 'title' => 'Laporan Bulanan November', 'status' => 'Proses', 'sbg' => 'bg-yellow-500/20 text-yellow-400'],
                            ['icon' => 'fas fa-paper-plane', 'color' => 'text-violet-400 bg-violet-500/15', 'title' => 'Surat Tugas Dinas Luar', 'status' => 'Disetujui', 'sbg' => 'bg-green-500/20 text-green-400'],
                        ] as $item)
                        <div class="flex items-center gap-3 p-2.5 rounded-xl bg-white/5 hover:bg-white/10 transition-colors">
                            <div class="w-8 h-8 rounded-lg {{ $item['color'] }} flex items-center justify-center flex-shrink-0">
                                <i class="{{ $item['icon'] }} text-xs"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-medium truncate">{{ $item['title'] }}</div>
                            </div>
                            <span class="text-xs px-2 py-0.5 rounded-full {{ $item['sbg'] }} font-medium flex-shrink-0">{{ $item['status'] }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>

                <!-- Floating notification card -->
                <div class="glass-white absolute -bottom-6 -left-10 rounded-2xl p-4 shadow-xl w-56 text-slate-800">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-green-400 to-emerald-500 flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-check text-white text-sm"></i>
                        </div>
                        <div>
                            <div class="font-bold text-xs">Surat Disetujui!</div>
                            <div class="text-xs text-slate-500">Pimpinan baru saja menandatangani</div>
                        </div>
                    </div>
                </div>

                <!-- Floating user card -->
                <div class="glass absolute -top-5 -right-6 rounded-2xl p-3 shadow-xl flex items-center gap-2 text-sm">
                    <div class="w-8 h-8 rounded-full bg-gradient-to-br from-pink-500 to-rose-500 flex items-center justify-center font-bold text-xs">A</div>
                    <div>
                        <div class="font-semibold text-xs">3 Pengguna</div>
                        <div class="text-slate-400 text-xs">Online sekarang</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Wave bottom -->
    <div class="absolute bottom-0 left-0 right-0">
        <svg viewBox="0 0 1440 80" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none" class="w-full h-16">
            <path d="M0,40 C360,80 1080,0 1440,40 L1440,80 L0,80 Z" fill="#0f172a"/>
        </svg>
    </div>
</section>


<!-- ===== STATS SECTION ===== -->
<section id="statistik" class="bg-slate-950 py-20">
    <div class="max-w-7xl mx-auto px-6">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-8 text-center fade-up">
            @foreach([
                ['num' => '3', 'label' => 'Role Pengguna', 'icon' => 'fas fa-users', 'color' => 'text-indigo-400'],
                ['num' => '100%', 'label' => 'Berbasis Web', 'icon' => 'fas fa-globe', 'color' => 'text-sky-400'],
                ['num' => 'PDF', 'label' => 'Format Dokumen', 'icon' => 'fas fa-file-pdf', 'color' => 'text-rose-400'],
                ['num' => '24/7', 'label' => 'Akses Kapan Saja', 'icon' => 'fas fa-clock', 'color' => 'text-emerald-400'],
            ] as $stat)
            <div class="glass rounded-2xl p-6">
                <i class="{{ $stat['icon'] }} {{ $stat['color'] }} text-3xl mb-3"></i>
                <div class="stat-num text-4xl font-black text-white mb-1">{{ $stat['num'] }}</div>
                <div class="text-slate-400 text-sm">{{ $stat['label'] }}</div>
            </div>
            @endforeach
        </div>
    </div>
</section>


<!-- ===== FEATURES SECTION ===== -->
<section id="fitur" class="bg-slate-900 py-24">
    <div class="max-w-7xl mx-auto px-6">
        <!-- Section header -->
        <div class="text-center mb-16 fade-up">
            <div class="badge inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-semibold text-indigo-300 mb-4">
                <i class="fas fa-star text-indigo-400"></i>
                Fitur Unggulan
            </div>
            <h2 class="text-4xl font-black mb-4">Semua yang Anda <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-400 to-sky-400">Butuhkan</span></h2>
            <p class="text-slate-400 text-lg max-w-2xl mx-auto">Dari pembuatan hingga pengarsipan, SIDORA menyederhanakan setiap langkah pengelolaan dokumen resmi instansi Anda.</p>
        </div>

        <!-- Features grid -->
        <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach([
                ['icon' => 'fas fa-pen-to-square', 'color' => 'from-indigo-500 to-violet-600', 'bg' => 'bg-indigo-500/10', 'title' => 'Pembuatan Surat Digital', 'desc' => 'Buat surat keluar langsung di platform dengan editor teks lengkap — heading, table, penomoran otomatis.'],
                ['icon' => 'fas fa-file-import', 'color' => 'from-sky-500 to-cyan-600', 'bg' => 'bg-sky-500/10', 'title' => 'Upload PDF Surat Masuk', 'desc' => 'Upload PDF surat masuk dari instansi lain. Validasi MIME nyata memastikan hanya file PDF asli yang diterima.'],
                ['icon' => 'fas fa-signature', 'color' => 'from-violet-500 to-purple-600', 'bg' => 'bg-violet-500/10', 'title' => 'Penandatanganan Multi-Level', 'desc' => 'Dukung banyak penandatangan dengan urutan hierarki jabatan yang fleksibel sesuai struktur organisasi.'],
                ['icon' => 'fas fa-share-nodes', 'color' => 'from-emerald-500 to-teal-600', 'bg' => 'bg-emerald-500/10', 'title' => 'Sistem Disposisi', 'desc' => 'Pimpinan dapat mendisposisikan surat ke pegawai tertentu dengan catatan tindak lanjut yang jelas.'],
                ['icon' => 'fas fa-print', 'color' => 'from-orange-500 to-amber-600', 'bg' => 'bg-orange-500/10', 'title' => 'Cetak Kop Surat Otomatis', 'desc' => 'Ekspor surat ke PDF dengan kop instansi (logo, nama, alamat) secara otomatis dan siap cetak.'],
                ['icon' => 'fas fa-shield-halved', 'color' => 'from-rose-500 to-red-600', 'bg' => 'bg-rose-500/10', 'title' => 'Keamanan Berlapis', 'desc' => 'CSRF protection, rate limiting, enkripsi sesi, validasi upload nyata, dan security headers pada setiap respons.'],
            ] as $f)
            <div class="feature-card glass rounded-2xl p-6 fade-up">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br {{ $f['color'] }} flex items-center justify-center mb-5 shadow-lg">
                    <i class="{{ $f['icon'] }} text-white text-lg"></i>
                </div>
                <h3 class="font-bold text-lg mb-2 text-white">{{ $f['title'] }}</h3>
                <p class="text-slate-400 text-sm leading-relaxed">{{ $f['desc'] }}</p>
            </div>
            @endforeach
        </div>
    </div>
</section>


<!-- ===== HOW IT WORKS ===== -->
<section id="cara-kerja" class="bg-slate-950 py-24">
    <div class="max-w-7xl mx-auto px-6">
        <div class="text-center mb-16 fade-up">
            <div class="badge inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-semibold text-sky-300 mb-4">
                <i class="fas fa-route text-sky-400"></i>
                Alur Kerja
            </div>
            <h2 class="text-4xl font-black mb-4">Cara Kerja <span class="text-transparent bg-clip-text bg-gradient-to-r from-sky-400 to-cyan-400">SIDORA</span></h2>
            <p class="text-slate-400 text-lg">Proses sederhana dari pembuatan hingga pengarsipan surat dinas</p>
        </div>

        <div class="relative">
            <!-- Connecting line -->
            <div class="hidden md:block absolute top-10 left-1/2 -translate-x-1/2 w-3/4 h-0.5 bg-gradient-to-r from-transparent via-indigo-500/40 to-transparent"></div>

            <div class="grid md:grid-cols-4 gap-8">
                @foreach([
                    ['num' => '01', 'icon' => 'fas fa-user-check', 'title' => 'Login & Verifikasi', 'desc' => 'Masuk dengan akun terautentikasi. Sistem memverifikasi role (admin, pegawai, pimpinan).'],
                    ['num' => '02', 'icon' => 'fas fa-keyboard', 'title' => 'Buat atau Upload', 'desc' => 'Pegawai membuat surat baru atau mengupload PDF surat masuk dari instansi lain.'],
                    ['num' => '03', 'icon' => 'fas fa-tasks', 'title' => 'Review & Disposisi', 'desc' => 'Pimpinan mereview, menyetujui, dan mendisposisikan surat ke pegawai terkait.'],
                    ['num' => '04', 'icon' => 'fas fa-archive', 'title' => 'Arsip Digital', 'desc' => 'Surat yang disetujui tersimpan aman dan bisa dicetak atau diunduh kapan saja.'],
                ] as $step)
                <div class="text-center fade-up">
                    <div class="relative inline-block">
                        <div class="step-dot w-20 h-20 rounded-2xl mx-auto flex items-center justify-center mb-4 shadow-lg">
                            <i class="{{ $step['icon'] }} text-white text-2xl"></i>
                        </div>
                        <div class="absolute -top-2 -right-2 w-6 h-6 bg-slate-900 border border-indigo-500/40 rounded-full text-xs text-indigo-400 font-black flex items-center justify-center">
                            {{ $step['num'] }}
                        </div>
                    </div>
                    <h3 class="font-bold text-base mb-2">{{ $step['title'] }}</h3>
                    <p class="text-slate-400 text-sm leading-relaxed">{{ $step['desc'] }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</section>


<!-- ===== ROLE SECTION ===== -->
<section id="peran" class="bg-slate-900 py-24">
    <div class="max-w-7xl mx-auto px-6">
        <div class="text-center mb-16 fade-up">
            <div class="badge inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-semibold text-emerald-300 mb-4">
                <i class="fas fa-users-gear text-emerald-400"></i>
                Manajemen Peran
            </div>
            <h2 class="text-4xl font-black mb-4">Tiga <span class="text-transparent bg-clip-text bg-gradient-to-r from-emerald-400 to-teal-400">Peran</span> Utama</h2>
            <p class="text-slate-400 text-lg">Setiap pengguna memiliki akses dan hak yang sesuai dengan jabatannya</p>
        </div>

        <div class="grid md:grid-cols-3 gap-8">
            <!-- Admin -->
            <div class="role-card glass rounded-3xl p-8 text-center fade-up border border-indigo-500/20">
                <div class="w-20 h-20 mx-auto rounded-3xl bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center mb-6 shadow-xl shadow-indigo-500/20">
                    <i class="fas fa-crown text-white text-3xl"></i>
                </div>
                <div class="badge inline-block px-3 py-1 rounded-full text-xs font-bold text-indigo-300 mb-3">ADMINISTRATOR</div>
                <h3 class="text-xl font-black mb-4">Admin</h3>
                <ul class="space-y-2.5 text-sm text-slate-300 text-left">
                    @foreach(['Kelola semua pengguna (tambah, edit, hapus)', 'Kelola seluruh surat masuk & keluar', 'Atur nomor surat otomatis', 'Akses dashboard statistik lengkap', 'Kelola data instansi & kop surat'] as $item)
                    <li class="flex items-start gap-2">
                        <i class="fas fa-check-circle text-indigo-400 mt-0.5 flex-shrink-0"></i>
                        <span>{{ $item }}</span>
                    </li>
                    @endforeach
                </ul>
            </div>

            <!-- Pegawai -->
            <div class="role-card glass rounded-3xl p-8 text-center fade-up border border-sky-500/20" style="transition-delay:.1s">
                <div class="w-20 h-20 mx-auto rounded-3xl bg-gradient-to-br from-sky-500 to-cyan-600 flex items-center justify-center mb-6 shadow-xl shadow-sky-500/20">
                    <i class="fas fa-user-tie text-white text-3xl"></i>
                </div>
                <div class="badge inline-block px-3 py-1 rounded-full text-xs font-bold text-sky-300 mb-3" style="background:rgba(14,165,233,.2);border-color:rgba(14,165,233,.4)">PEGAWAI</div>
                <h3 class="text-xl font-black mb-4">Pegawai</h3>
                <ul class="space-y-2.5 text-sm text-slate-300 text-left">
                    @foreach(['Buat surat keluar dengan editor teks', 'Upload PDF surat masuk eksternal', 'Pantau status surat yang dibuat', 'Terima dan tindaklanjuti disposisi', 'Unduh & cetak surat yang disetujui'] as $item)
                    <li class="flex items-start gap-2">
                        <i class="fas fa-check-circle text-sky-400 mt-0.5 flex-shrink-0"></i>
                        <span>{{ $item }}</span>
                    </li>
                    @endforeach
                </ul>
            </div>

            <!-- Pimpinan -->
            <div class="role-card glass rounded-3xl p-8 text-center fade-up border border-emerald-500/20" style="transition-delay:.2s">
                <div class="w-20 h-20 mx-auto rounded-3xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center mb-6 shadow-xl shadow-emerald-500/20">
                    <i class="fas fa-star text-white text-3xl"></i>
                </div>
                <div class="badge inline-block px-3 py-1 rounded-full text-xs font-bold text-emerald-300 mb-3" style="background:rgba(16,185,129,.2);border-color:rgba(16,185,129,.4)">PIMPINAN</div>
                <h3 class="text-xl font-black mb-4">Pimpinan</h3>
                <ul class="space-y-2.5 text-sm text-slate-300 text-left">
                    @foreach(['Review & setujui / tolak surat', 'Tandatangani surat secara digital', 'Disposisikan surat ke pegawai', 'Upload surat balasan PDF', 'Monitor semua surat instansi'] as $item)
                    <li class="flex items-start gap-2">
                        <i class="fas fa-check-circle text-emerald-400 mt-0.5 flex-shrink-0"></i>
                        <span>{{ $item }}</span>
                    </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</section>


<!-- ===== CTA SECTION ===== -->
<section class="hero-bg grid-pattern py-24 relative overflow-hidden">
    <div class="orb orb-1" style="opacity:.12"></div>
    <div class="orb orb-2" style="opacity:.12"></div>
    <div class="max-w-4xl mx-auto px-6 text-center relative z-10 fade-up">
        <div class="glass rounded-3xl p-12 md:p-16">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center mb-6 shadow-xl">
                <i class="fas fa-file-contract text-white text-2xl"></i>
            </div>
            <h2 class="text-4xl md:text-5xl font-black mb-4">Siap Menggunakan<br>
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-400 to-sky-400">SIDORA</span>?
            </h2>
            <p class="text-slate-300 text-lg mb-10 max-w-xl mx-auto">Masuk ke sistem dan kelola semua surat dinas instansi Anda secara digital, aman, dan efisien.</p>
            <a href="{{ route('login') }}" class="btn-cta inline-flex items-center gap-3 font-bold py-4 px-10 rounded-2xl text-white text-base">
                <i class="fas fa-sign-in-alt"></i>
                Masuk ke SIDORA
                <i class="fas fa-arrow-right text-sm"></i>
            </a>
        </div>
    </div>
</section>


<!-- ===== FOOTER ===== -->
<footer class="bg-slate-950 border-t border-white/5 py-10">
    <div class="max-w-7xl mx-auto px-6">
        <div class="flex flex-col md:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-blue-600 flex items-center justify-center">
                    <i class="fas fa-file-contract text-white text-xs"></i>
                </div>
                <span class="font-bold text-sm text-white">SIDORA</span>
                <span class="text-slate-500 text-xs">— Sistem Informasi Dokumen Resmi</span>
            </div>
            <div class="text-slate-500 text-sm">
                © {{ date('Y') }} SIDORA. Dikembangkan untuk instansi pemerintah.
            </div>
            <div class="flex items-center gap-4 text-xs text-slate-500">
                <span class="flex items-center gap-1.5">
                    <i class="fas fa-shield-alt text-green-400"></i>
                    Secured
                </span>
                <span class="flex items-center gap-1.5">
                    <i class="fas fa-lock text-indigo-400"></i>
                    Encrypted
                </span>
            </div>
        </div>
    </div>
</footer>


<script>
    // Navbar scroll effect
    const navbar = document.getElementById('navbar');
    window.addEventListener('scroll', () => {
        navbar.classList.toggle('scrolled', window.scrollY > 50);
    });

    // Intersection Observer for fade-up animations
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12 });

    document.querySelectorAll('.fade-up').forEach(el => observer.observe(el));
</script>
</body>
</html>
