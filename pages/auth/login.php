<?php
/**
 * ============================================
 * FILE: Login Page
 * ============================================
 * 
 * Halaman login untuk autentikasi pengguna.
 * Fitur:
 * - Validasi username/email dan password
 * - Proteksi dengan CAPTCHA (pertanyaan matematika)
 * - Session management untuk user yang login
 * - Logging aktivitas login
 * - Redirect ke dashboard jika sudah login
 */

/**
 * PENGECEKAN USER SUDAH LOGIN
 * 
 * Jika user sudah login, langsung redirect ke dashboard
 * Fungsi isLoggedIn() mengecek apakah $_SESSION['user_id'] sudah ada
 */
if (isLoggedIn()) {
    redirect('index.php?page=dashboard');
}

// Variabel untuk menyimpan pesan error
$error = '';

/**
 * ============================================
 * PROSES LOGIN (Ketika form di-submit)
 * ============================================
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Ambil input dari form dan bersihkan dari karakter berbahaya
    $username = cleanInput($_POST['username']);
    $password = cleanInput($_POST['password']);
    $captcha_input = cleanInput($_POST['captcha']);
    
    // Ambil jawaban CAPTCHA yang benar dari session
    $captcha_session = $_SESSION['captcha'] ?? '';
    
    /**
     * VALIDASI CAPTCHA
     * 
     * Membandingkan jawaban yang diinput user dengan jawaban di session
     * Menggunakan strtolower() untuk case-insensitive comparison
     */
    if (strtolower(trim($captcha_input)) !== strtolower(trim($captcha_session))) {
        $error = 'CAPTCHA tidak valid!';
    } elseif (empty($username) || empty($password) || empty($captcha_input)) {
        // Validasi: Semua field harus diisi
        $error = 'Username, password, dan CAPTCHA harus diisi!';
    } else {
        /**
         * QUERY DATABASE UNTUK MENCARI USER
         * 
         * Menggunakan prepared statement untuk mencegah SQL Injection
         * Mencari user berdasarkan username OR email (keduanya bisa digunakan untuk login)
         * Parameter placeholder (?) diisi dengan data dari $_POST
         */
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();

        /**
         * VALIDASI LOGIN
         * 
         * 1. Cek apakah user ada di database
         * 2. Cek apakah password cocok menggunakan password_verify()
         *    (password di database sudah di-hash, tidak bisa langsung dibandingkan)
         */
        if ($user && password_verify($password, $user['password'])) {
            
            /**
             * VALIDASI STATUS AKUN
             * 
             * Cek apakah akun user aktif (is_active = 1)
             * Jika is_active = 0, user tidak bisa login (mungkin sedang di-suspend)
             */
            if ($user['is_active'] == 1) {
                
                /**
                 * ============================================
                 * PROSES SESSION - MENYIMPAN DATA USER
                 * ============================================
                 * 
                 * Session adalah cara PHP menyimpan data pengguna
                 * Data session disimpan di server, bukan di client
                 * Setiap user memiliki session ID unik yang disimpan di cookie browser
                 * 
                 * $_SESSION['user_id']      = ID unik user (PK dari tabel users)
                 * $_SESSION['username']     = Nama username untuk keperluan tampilan
                 * $_SESSION['last_activity'] = Timestamp aktivitas terakhir (untuk session timeout)
                 */
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['last_activity'] = time();

                /**
                 * UPDATE WAKTU LOGIN TERAKHIR
                 * 
                 * Mencatat kapan user terakhir login
                 * Untuk keperluan audit dan monitoring
                 */
                $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $stmt->execute([$user['id']]);

                /**
                 * LOGGING AKTIVITAS
                 * 
                 * Mencatat aktivitas login ke database
                 * Untuk keperluan audit trail dan security
                 */
                logActivity($user['id'], 'login', 'User logged in');

                /**
                 * HAPUS DATA CAPTCHA DARI SESSION
                 * 
                 * CAPTCHA session sudah tidak diperlukan lagi
                 * Dihapus untuk keamanan dan membersihkan memory
                 */
                unset($_SESSION['captcha']);
                
                // Redirect ke dashboard
                redirect('index.php?page=dashboard');
            } else {
                $error = 'Akun Anda tidak aktif!';
            }
        } else {
            // Login gagal - user tidak ada atau password salah
            $error = 'Username atau password salah!';
        }
    }
}

/**
 * ============================================
 * GENERATE CAPTCHA (PERLINDUNGAN BOT)
 * ============================================
 * 
 * CAPTCHA = Completely Automated Public Turing Test to tell Computers and Humans Apart
 * Digunakan untuk mencegah akses otomatis/brute force attack
 * 
 * Sistem: Pertanyaan matematika sederhana yang harus dijawab oleh user
 * - Mudah dijawab oleh manusia
 * - Sulit dijawab oleh bot/otomasi
 */

// Bilangan pertama: 1-50
$num1 = rand(1, 50);

// Bilangan kedua: 1-5
$num2 = rand(1, 5);

// Pilih operasi: 0 untuk penjumlahan, 1 untuk pengurangan
$operation = rand(0, 1);

// Tampilkan simbol operasi (saat ini hanya +, pengurangan masih belum diimplementasi)
$operation_symbol = $operation === 0 ? '+' : '+';

// Hitung jawaban CAPTCHA
// Catatan: Logika pengurangan belum benar, semua kasus menghasilkan penjumlahan
$answer = $operation === 0 ? $num1 + $num2 : $num1 + $num2;

/**
 * SIMPAN JAWABAN CAPTCHA KE SESSION
 * 
 * Jawaban disimpan di $_SESSION agar:
 * 1. Tidak terlihat di HTML (keamanan)
 * 2. Sulit di-reverse engineering
 * 3. Setiap session user memiliki jawaban berbeda
 * 
 * Ketika user submit form, jawaban di-compare dengan nilai session ini
 */
$_SESSION['captcha'] = $answer;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gradient-to-br from-blue-500 to-blue-700 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-2xl shadow-2xl p-8">
            <!-- HEADER LOGO DAN JUDUL -->
            <div class="text-center mb-8">
                <div class="w-16 h-16 bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                </div>
                <h1 class="text-2xl font-bold text-gray-800"><?php echo SITE_NAME; ?></h1>
                <p class="text-gray-500 mt-2">Masuk ke akun Anda</p>
            </div>

            <!-- TAMPILKAN PESAN ERROR JIKA ADA -->
            <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl mb-4">
                <?php echo $error; ?>
            </div>
            <?php endif; ?>

            <!-- TAMPILKAN PESAN JIKA SESSION TIMEOUT -->
            <?php if (isset($_GET['timeout'])): ?>
            <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded-xl mb-4">
                Sesi Anda telah berakhir. Silakan login kembali.
            </div>
            <?php endif; ?>

            <!-- FORM LOGIN -->
            <form method="POST" class="space-y-4">
                <!-- INPUT USERNAME/EMAIL -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Username atau Email</label>
                    <input type="text" name="username" required
                           class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition"
                           placeholder="Masukkan username atau email">
                </div>

                <!-- INPUT PASSWORD -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                    <input type="password" name="password" required
                           class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition"
                           placeholder="Masukkan password">
                </div>

                <!-- INPUT CAPTCHA (PERTANYAAN MATEMATIKA) -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">CAPTCHA</label>
                    <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                        <!-- TAMPILKAN SOAL CAPTCHA -->
                        <div class="flex-1 flex items-center justify-center bg-gray-100 rounded-xl h-12 border border-gray-200 font-bold text-lg text-gray-800 min-h-[48px]">
                            <?php echo "$num1 $operation_symbol $num2 = ?"; ?>
                        </div>
                        <!-- INPUT JAWABAN CAPTCHA -->
                        <input type="text" name="captcha" required
                               class="px-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition flex-1 min-w-[150px]"
                               placeholder="Jawaban">
                    </div>
                    <p class="mt-2 text-xs text-gray-500">Masukkan hasil dari perhitungan di atas</p>
                </div>

                <!-- TOMBOL SUBMIT -->
                <button type="submit"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-6 rounded-xl transition-colors">
                    Masuk
                </button>
            </form>

            <!-- DEMO LOGIN CREDENTIALS -->
            <div class="mt-6 text-center text-sm text-gray-500">
                <p>Demo Login: <strong>admin</strong> / <strong>admin123</strong></p>
            </div>
        </div>
    </div>

    <!-- SCRIPT UNTUK REFRESH CAPTCHA -->
    <script>
        /**
         * FUNGSI REFRESH CAPTCHA
         * 
         * Digunakan jika user ingin mengubah pertanyaan CAPTCHA
         * Dengan merefresh halaman, CAPTCHA baru akan di-generate
         */
        function refreshCaptcha() {
            location.reload();
        }
    </script>
</body>
</html>