<?php
// Check permission
if (!hasRole('admin')) {
    require_once __DIR__ . '/../errors/403.php';
    exit;
}

$posterId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$posterId) {
    redirect('index.php?page=jasa poster');
}

// Get jasa poster data
$stmt = $pdo->prepare("SELECT * FROM jasa_poster WHERE id = ?");
$stmt->execute([$posterId]);
$poster = $stmt->fetch();

if (!$poster) {
    setAlert('error', 'Jasa poster tidak ditemukan!');
    redirect('index.php?page=jasa poster');
}

// Delete jasa poster
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Delete image file if exists
        if (!empty($poster['image'])) {
            deleteImage($poster['image'], 'jasa_poster');
        }

        // Delete the jasa poster from database
        $stmt = $pdo->prepare("DELETE FROM jasa_poster WHERE id = ?");
        if ($stmt->execute([$posterId])) {
            logActivity($_SESSION['user_id'], 'delete_jasa_poster', "Deleted jasa poster: " . $poster['title']);
            setAlert('success', 'Jasa poster berhasil dihapus!');
        } else {
            setAlert('error', 'Gagal menghapus jasa poster!');
        }
    } catch (Exception $e) {
        setAlert('error', 'Gagal menghapus jasa poster: ' . $e->getMessage());
    }

    redirect('index.php?page=jasa poster');
}
?>

<div class="mb-6">
    <div class="flex items-center space-x-4 mb-4">
        <a href="index.php?page=jasa_poster" class="text-gray-600 hover:text-gray-800">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
        </a>
        <div>
            <h1 class="text-3xl font-bold text-gray-800">Hapus Jasa Poster</h1>
            <p class="text-gray-500 mt-1">Konfirmasi penghapusan jasa poster</p>
        </div>
    </div>
</div>

<div class="bg-white rounded-2xl shadow-sm p-6">
    <div class="text-center">
        <svg class="mx-auto h-12 w-12 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
        </svg>
        <h3 class="mt-2 text-lg font-medium text-gray-800">Konfirmasi Penghapusan</h3>
        <p class="mt-1 text-sm text-gray-500">Apakah Anda yakin ingin menghapus jasa poster di bawah ini?</p>

        <div class="mt-6 bg-gray-50 p-4 rounded-xl">
            <?php if (!empty($poster['image'])): ?>
            <div class="flex justify-center">
                <img src="<?php echo getImageUrl($poster['image'], 'jasa_poster'); ?>" alt="<?php echo htmlspecialchars($poster['title']); ?>" class="w-24 h-24 object-cover rounded border">
            </div>
            <?php endif; ?>
            <h4 class="text-center mt-3 font-medium text-gray-800"><?php echo htmlspecialchars($poster['title']); ?></h4>
            <p class="text-center text-sm text-gray-500"><?php echo htmlspecialchars($poster['category']); ?> | <?php echo htmlspecialchars($poster['size']); ?></p>
        </div>

        <form method="POST" class="mt-6 flex justify-center space-x-3">
            <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-medium py-2 px-6 rounded-xl transition-colors">
                Hapus
            </button>
            <a href="index.php?page=jasa_poster" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium py-2 px-6 rounded-xl transition-colors inline-block">
                Batal
            </a>
        </form>
    </div>
</div>