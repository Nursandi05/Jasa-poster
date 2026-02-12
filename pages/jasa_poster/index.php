<?php
// Check permission
if (!hasRole(['admin', 'manager'])) {
    require_once __DIR__ . '/../errors/403.php';
    exit;
}

$action = isset($_GET['action']) ? cleanInput($_GET['action']) : 'list';

switch ($action) {
    case 'create':
        require_once 'create.php';
        break;
    case 'edit':
        require_once 'edit.php';
        break;
    case 'delete':
        require_once 'delete.php';
        break;
    default:
        // List jasa poster
        $search = isset($_GET['search']) ? cleanInput($_GET['search']) : '';
        $categoryFilter = isset($_GET['category']) ? cleanInput($_GET['category']) : '';
        $sizeFilter = isset($_GET['size']) ? cleanInput($_GET['size']) : '';

        // Pagination setup
        $currentPage = isset($_GET['page_num']) ? (int)$_GET['page_num'] : 1;
        $itemsPerPage = 10;
        $offset = ($currentPage - 1) * $itemsPerPage;

        // Count total records with filters
        $countSql = "SELECT COUNT(*) FROM jasa_poster WHERE 1=1";
        if ($search) {
            $countSql .= " AND (title LIKE :search1 OR description LIKE :search2 OR category LIKE :search3 OR size LIKE :search4)";
        }
        if ($categoryFilter) {
            $countSql .= " AND category = :category";
        }
        if ($sizeFilter) {
            $countSql .= " AND size = :size";
        }

        $countStmt = $pdo->prepare($countSql);
        if ($search) {
            $countStmt->bindValue(':search1', "%$search%");
            $countStmt->bindValue(':search2', "%$search%");
            $countStmt->bindValue(':search3', "%$search%");
            $countStmt->bindValue(':search4', "%$search%");
        }
        if ($categoryFilter) {
            $countStmt->bindValue(':category', $categoryFilter);
        }
        if ($sizeFilter) {
            $countStmt->bindValue(':size', $sizeFilter);
        }
        $countStmt->execute();
        $totalRecords = $countStmt->fetchColumn();
        $totalPages = ceil($totalRecords / $itemsPerPage);

        // Main query with pagination
        $sql = "SELECT * FROM jasa_poster WHERE 1=1";

        if ($search) {
            $sql .= " AND (title LIKE :search1 OR description LIKE :search2 OR category LIKE :search3 OR size LIKE :search4)";
        }

        if ($categoryFilter) {
            $sql .= " AND category = :category";
        }

        if ($sizeFilter) {
            $sql .= " AND size = :size";
        }

        $sql .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";

        $stmt = $pdo->prepare($sql);

        if ($search) {
            $stmt->bindValue(':search1', "%$search%");
            $stmt->bindValue(':search2', "%$search%");
            $stmt->bindValue(':search3', "%$search%");
            $stmt->bindValue(':search4', "%$search%");
        }
        if ($categoryFilter) {
            $stmt->bindValue(':category', $categoryFilter);
        }
        if ($sizeFilter) {
            $stmt->bindValue(':size', $sizeFilter);
        }
        $stmt->bindValue(':limit', $itemsPerPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();
        $posters = $stmt->fetchAll();

        // Get distinct categories and sizes for filter
        $categories = $pdo->query("SELECT DISTINCT category FROM jasa_poster WHERE category IS NOT NULL ORDER BY category")->fetchAll();
        $sizes = $pdo->query("SELECT DISTINCT size FROM jasa_poster WHERE size IS NOT NULL ORDER BY size")->fetchAll();
?>

<div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">Jasa Poster Management</h1>
        <p class="text-gray-500 mt-1">Kelola layanan jasa pembuatan poster</p>
    </div>
    <?php if (hasRole(['admin', 'manager'])): ?>
    <a href="index.php?page=jasa_poster&action=create" class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-6 rounded-xl transition-colors inline-flex items-center space-x-2">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        <span>Tambah Jasa Poster</span>
    </a>
    <?php endif; ?>
</div>

<!-- Search & Filter -->
<div class="bg-white rounded-2xl shadow-sm p-4 mb-6">
    <form method="GET" class="flex flex-col md:flex-row gap-3">
        <input type="hidden" name="page" value="jasa_poster">
        <div class="flex-1">
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
                   placeholder="Cari judul, deskripsi, kategori, atau ukuran..."
                   class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
        </div>
        <select name="category" class="px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
            <option value="">Semua Kategori</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?php echo $category['category']; ?>" <?php echo $categoryFilter === $category['category'] ? 'selected' : ''; ?>>
                    <?php echo ucfirst($category['category']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="size" class="px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
            <option value="">Semua Ukuran</option>
            <?php foreach ($sizes as $size): ?>
                <option value="<?php echo $size['size']; ?>" <?php echo $sizeFilter === $size['size'] ? 'selected' : ''; ?>>
                    <?php echo $size['size']; ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-6 py-2 rounded-xl transition-colors">
            Filter
        </button>
        <?php if ($search || $categoryFilter || $sizeFilter): ?>
        <a href="index.php?page=jasa_poster" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium px-6 py-2 rounded-xl transition-colors inline-flex items-center">
            Reset
        </a>
        <?php endif; ?>
    </form>
</div>

<!-- Jasa Poster Card View -->
<div class="grid grid-cols-1 gap-6">
    <?php if (count($posters) > 0): ?>
        <?php foreach ($posters as $poster): ?>
            <div class="bg-white rounded-2xl shadow-sm overflow-hidden border border-gray-100 hover:shadow-md transition-shadow">
                <!-- Poster Image -->
                <div class="relative">
                    <img src="<?php echo getImageUrl($poster['image'], 'jasa_poster'); ?>"
                         class="w-full h-48 object-cover"
                         alt="<?php echo htmlspecialchars($poster['title']); ?>">
                    <div class="absolute top-3 right-3">
                        <?php if ($poster['is_active']): ?>
                            <span class="inline-flex items-center px-3 py-1 text-xs font-medium rounded-full bg-green-500 text-white">
                                <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                                Aktif
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center px-3 py-1 text-xs font-medium rounded-full bg-red-500 text-white">
                                <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                                </svg>
                                Tidak Aktif
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Poster Content -->
                <div class="p-5">
                    <div class="mb-3">
                        <h3 class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($poster['title']); ?></h3>
                        <p class="text-sm text-gray-500 mt-1">
                            <?php echo htmlspecialchars(substr($poster['description'], 0, 100)) . (strlen($poster['description']) > 100 ? '...' : ''); ?>
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-3 mb-4">
                        <div>
                            <p class="text-xs text-gray-500">Kategori</p>
                            <p class="font-medium"><?php echo htmlspecialchars($poster['category']); ?></p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500">Ukuran</p>
                            <p class="font-medium"><?php echo htmlspecialchars($poster['size']); ?></p>
                        </div>
                    </div>

                    <div class="flex justify-between items-center">
                        <span class="text-lg font-bold text-gray-800">Rp <?php echo number_format($poster['price'], 2); ?></span>

                        <div class="flex space-x-2">
                            <a href="index.php?page=jasa_poster&action=edit&id=<?php echo $poster['id']; ?>"
                               class="text-blue-600 hover:text-blue-800 transition-colors" title="Edit">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </a>
                            <a href="index.php?page=jasa_poster&action=delete&id=<?php echo $poster['id']; ?>"
                               class="text-red-600 hover:text-red-800 transition-colors" title="Hapus">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-span-full text-center py-12">
            <svg class="w-12 h-12 mx-auto mb-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-lg font-medium text-gray-500">Tidak ada data jasa poster</p>
        </div>
    <?php endif; ?>
</div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
    <div class="flex justify-center mt-8">
        <nav class="flex items-center space-x-2">
            <?php if ($currentPage > 1): ?>
                <a href="?page=jasa_poster<?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $categoryFilter ? '&category=' . urlencode($categoryFilter) : ''; ?><?php echo $sizeFilter ? '&size=' . urlencode($sizeFilter) : ''; ?>&page_num=<?php echo $currentPage - 1; ?>"
                   class="px-4 py-2 text-sm font-medium text-gray-500 bg-white border border-gray-300 rounded-lg hover:bg-gray-100">
                    <span>Sebelumnya</span>
                </a>
            <?php endif; ?>

            <?php
            // Calculate pagination range to show
            $start = max(1, $currentPage - 2);
            $end = min($totalPages, $currentPage + 2);
            ?>

            <?php if ($start > 1): ?>
                <a href="?page=jasa_poster<?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $categoryFilter ? '&category=' . urlencode($categoryFilter) : ''; ?><?php echo $sizeFilter ? '&size=' . urlencode($sizeFilter) : ''; ?>&page_num=1"
                   class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-100">
                    1
                </a>
                <?php if ($start > 2): ?>
                    <span class="px-4 py-2 text-sm font-medium text-gray-500">...</span>
                <?php endif; ?>
            <?php endif; ?>

            <?php for ($i = $start; $i <= $end; $i++): ?>
                <a href="?page=jasa_poster<?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $categoryFilter ? '&category=' . urlencode($categoryFilter) : ''; ?><?php echo $sizeFilter ? '&size=' . urlencode($sizeFilter) : ''; ?>&page_num=<?php echo $i; ?>"
                   class="px-4 py-2 text-sm font-medium <?php echo $i == $currentPage ? 'bg-blue-600 text-white' : 'text-gray-700 bg-white border border-gray-300 hover:bg-gray-100'; ?> rounded-lg">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>

            <?php if ($end < $totalPages): ?>
                <?php if ($end < $totalPages - 1): ?>
                    <span class="px-4 py-2 text-sm font-medium text-gray-500">...</span>
                <?php endif; ?>
                <a href="?page=jasa_poster<?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $categoryFilter ? '&category=' . urlencode($categoryFilter) : ''; ?><?php echo $sizeFilter ? '&size=' . urlencode($sizeFilter) : ''; ?>&page_num=<?php echo $totalPages; ?>"
                   class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-100">
                    <?php echo $totalPages; ?>
                </a>
            <?php endif; ?>

            <?php if ($currentPage < $totalPages): ?>
                <a href="?page=jasa_poster<?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $categoryFilter ? '&category=' . urlencode($categoryFilter) : ''; ?><?php echo $sizeFilter ? '&size=' . urlencode($sizeFilter) : ''; ?>&page_num=<?php echo $currentPage + 1; ?>"
                   class="px-4 py-2 text-sm font-medium text-gray-500 bg-white border border-gray-300 rounded-lg hover:bg-gray-100">
                    <span>Selanjutnya</span>
                </a>
            <?php endif; ?>
        </nav>
    </div>
<?php endif; ?>

<!-- Records info -->
<?php if ($totalRecords > 0): ?>
    <div class="text-center mt-4 text-gray-500">
        Menampilkan <?php echo $offset + 1; ?>-<?php echo min($offset + $itemsPerPage, $totalRecords); ?> dari <?php echo $totalRecords; ?> data
    </div>
<?php endif; ?>

<?php
        break;
}
?>