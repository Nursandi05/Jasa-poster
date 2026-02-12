<?php
// Check permission
if (!hasRole(['admin', 'manager'])) {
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

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = cleanInput($_POST['title']);
    $description = cleanInput($_POST['description']);
    $category = cleanInput($_POST['category']);
    $delivery_time = !empty($_POST['delivery_time']) ? cleanInput($_POST['delivery_time']) : null;
    $size = cleanInput($_POST['size']);
    $price = !empty($_POST['price']) ? floatval($_POST['price']) : 0;
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    // Validation
    if (empty($title) || empty($category) || empty($size)) {
        $error = 'Semua field yang bertanda * harus diisi!';
    } else {
        // Check if jasa poster with same title already exists for other posters
        $stmt = $pdo->prepare("SELECT id FROM jasa_poster WHERE title = ? AND id != ?");
        $stmt->execute([$title, $posterId]);

        if ($stmt->fetch()) {
            $error = 'Judul jasa poster sudah digunakan!';
        } else {
            // Handle image upload if provided and valid
            $imageFileName = $poster['image']; // Keep existing image if no new one is uploaded

            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK && $_FILES['image']['size'] > 0) {
                // Delete old image if exists
                if (!empty($poster['image'])) {
                    deleteImage($poster['image'], 'jasa_poster');
                }

                // Upload new image
                $imageFileName = uploadImage($_FILES['image'], $posterId, 'jasa_poster');
                if (!$imageFileName) {
                    $error = 'Gagal mengupload gambar! Pastikan file adalah gambar valid (JPG, PNG, GIF) dengan ukuran maksimal 5MB.';
                }
            }

            if (empty($error)) {
                // Update jasa poster in database
                $stmt = $pdo->prepare("
                    UPDATE jasa_poster
                    SET title = ?, description = ?, category = ?, delivery_time = ?, size = ?,
                        price = ?, image = ?, is_active = ?
                        WHERE id = ?
                ");

                if ($stmt->execute([$title, $description, $category, $delivery_time, $size, $price, $imageFileName, $is_active, $posterId])) {
                    logActivity($_SESSION['user_id'], 'update_jasa_poster', "Updated jasa poster: $title");
                    setAlert('success', 'Jasa poster berhasil diperbarui!');
                    redirect('index.php?page=jasa poster');
                } else {
                    $error = 'Gagal memperbarui jasa poster!';
                }
            }
        }
    }
}

// Get all categories and sizes for dropdowns
$categories = $pdo->query("SELECT DISTINCT category FROM jasa_poster WHERE category IS NOT NULL ORDER BY category")->fetchAll();
$sizes = $pdo->query("SELECT DISTINCT size FROM jasa_poster WHERE size IS NOT NULL ORDER BY size")->fetchAll();
?>

<div class="mb-6">
    <div class="flex items-center space-x-4 mb-4">
        <a href="index.php?page=jasa_poster" class="text-gray-600 hover:text-gray-800">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
        </a>
        <div>
            <h1 class="text-3xl font-bold text-gray-800">Edit Jasa Poster</h1>
            <p class="text-gray-500 mt-1">Perbarui informasi jasa pembuatan poster</p>
        </div>
    </div>
</div>

<?php if ($error): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl mb-4">
        <?php echo $error; ?>
    </div>
<?php endif; ?>

<div class="bg-white rounded-2xl shadow-sm p-6">
    <form method="POST" enctype="multipart/form-data" class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Judul *</label>
                <input type="text" name="title" required 
                       value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : htmlspecialchars($poster['title']); ?>"
                       class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Kategori *</label>
                <select name="category" required
                        class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
                    <option value="">Pilih Kategori</option>
                    <?php foreach ($categories as $category_item): ?>
                        <option value="<?php echo $category_item['category']; ?>" 
                                <?php echo (isset($_POST['category']) ? $_POST['category'] : $poster['category']) === $category_item['category'] ? 'selected' : ''; ?>>
                            <?php echo ucfirst($category_item['category']); ?>
                        </option>
                    <?php endforeach; ?>
                    <!-- Default options if no records exist yet -->
                    <option value="Event" <?php echo (isset($_POST['category']) ? $_POST['category'] : $poster['category']) === 'Event' ? 'selected' : ''; ?>>Event</option>
                    <option value="Promosi" <?php echo (isset($_POST['category']) ? $_POST['category'] : $poster['category']) === 'Promosi' ? 'selected' : ''; ?>>Promosi</option>
                    <option value="Pendidikan" <?php echo (isset($_POST['category']) ? $_POST['category'] : $poster['category']) === 'Pendidikan' ? 'selected' : ''; ?>>Pendidikan</option>
                    <option value="Bisnis" <?php echo (isset($_POST['category']) ? $_POST['category'] : $poster['category']) === 'Bisnis' ? 'selected' : ''; ?>>Bisnis</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Ukuran *</label>
                <select name="size" required
                        class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
                    <option value="">Pilih Ukuran</option>
                    <?php foreach ($sizes as $size_item): ?>
                        <option value="<?php echo $size_item['size']; ?>" 
                                <?php echo (isset($_POST['size']) ? $_POST['size'] : $poster['size']) === $size_item['size'] ? 'selected' : ''; ?>>
                            <?php echo $size_item['size']; ?>
                        </option>
                    <?php endforeach; ?>
                    <!-- Default options if no records exist yet -->
                    <option value="A4" <?php echo (isset($_POST['size']) ? $_POST['size'] : $poster['size']) === 'A4' ? 'selected' : ''; ?>>A4</option>
                    <option value="A3" <?php echo (isset($_POST['size']) ? $_POST['size'] : $poster['size']) === 'A3' ? 'selected' : ''; ?>>A3</option>
                    <option value="A2" <?php echo (isset($_POST['size']) ? $_POST['size'] : $poster['size']) === 'A2' ? 'selected' : ''; ?>>A2</option>
                    <option value="A1" <?php echo (isset($_POST['size']) ? $_POST['size'] : $poster['size']) === 'A1' ? 'selected' : ''; ?>>A1</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Harga</label>
                <input type="number" name="price" step="0.01" min="0" 
                       value="<?php echo isset($_POST['price']) ? htmlspecialchars($_POST['price']) : htmlspecialchars($poster['price']); ?>"
                       class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Waktu Pengerjaan (hari)</label>
                <input type="number" name="delivery_time" min="1" 
                       value="<?php echo isset($_POST['delivery_time']) ? htmlspecialchars($_POST['delivery_time']) : htmlspecialchars($poster['delivery_time']); ?>"
                       class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                <div class="flex items-center space-x-3 mt-3">
                    <input type="checkbox" name="is_active" id="is_active" value="1" 
                           <?php echo (isset($_POST['is_active']) ? $_POST['is_active'] : $poster['is_active']) ? 'checked' : ''; ?>
                           class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                    <label for="is_active" class="text-sm text-gray-700">Jasa Aktif</label>
                </div>
            </div>
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Deskripsi</label>
            <textarea name="description" rows="4"
                      class="w-full px-4 py-2 border border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : htmlspecialchars($poster['description']); ?></textarea>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Contoh Desain</label>
            <?php if (!empty($poster['image'])): ?>
            <div class="mb-4">
                <p class="text-sm text-gray-600 mb-2">Gambar saat ini:</p>
                <img src="<?php echo getImageUrl($poster['image'], 'jasa_poster'); ?>" alt="<?php echo htmlspecialchars($poster['title']); ?>" class="w-32 h-32 object-cover rounded border">
            </div>
            <?php endif; ?>
            <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-xl">
                <div class="space-y-1 text-center">
                    <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48" aria-hidden="true">
                        <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <div class="flex text-sm text-gray-600">
                        <label for="image" class="relative cursor-pointer bg-white rounded-md font-medium text-blue-600 hover:text-blue-500 focus-within:outline-none focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-blue-500">
                            <span>Unggah file</span>
                            <input id="image" name="image" type="file" accept="image/*" class="sr-only">
                        </label>
                        <p class="pl-1">atau seret dan lepas</p>
                    </div>
                    <p class="text-xs text-gray-600">PNG, JPG, GIF maksimal 5MB</p>
                    <?php if (!empty($poster['image'])): ?>
                    <p class="text-xs text-gray-600">Kosongkan jika tidak ingin mengganti gambar</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="flex space-x-3 pt-4 border-t">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-6 rounded-xl transition-colors">
                Update Jasa Poster
            </button>
            <a href="index.php?page=jasa_poster" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium py-2 px-6 rounded-xl transition-colors inline-block">
                Batal
            </a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('image');
    const uploadArea = fileInput.closest('.mt-1');
    
    // Handle file selection
    fileInput.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            const file = this.files[0];
            const fileType = file.type.split('/')[0]; // Get file type (image, video, etc.)
            
            // Check if it's an image
            if (fileType === 'image') {
                // Change border color to indicate file is selected
                uploadArea.classList.remove('border-gray-300');
                uploadArea.classList.add('border-green-500', 'bg-green-50');
                
                // Update text to show filename
                const textElements = uploadArea.querySelectorAll('.text-sm');
                if (textElements.length > 1) {
                    textElements[1].innerHTML = `<span class="text-green-600 font-medium">File dipilih: ${file.name}</span>`;
                } else {
                    // If no existing text element, create one
                    const filenameDiv = document.createElement('div');
                    filenameDiv.className = 'text-sm text-green-600 font-medium mt-2';
                    filenameDiv.textContent = `File dipilih: ${file.name}`;
                    uploadArea.appendChild(filenameDiv);
                }
                
                // Add preview of the image if possible
                const reader = new FileReader();
                reader.onload = function(e) {
                    // Remove any previous preview
                    const existingPreview = uploadArea.querySelector('.image-preview');
                    if (existingPreview) {
                        existingPreview.remove();
                    }
                    
                    // Create preview container
                    const previewContainer = document.createElement('div');
                    previewContainer.className = 'image-preview mt-3';
                    previewContainer.style.maxWidth = '200px';
                    previewContainer.style.maxHeight = '200px';
                    
                    const previewImg = document.createElement('img');
                    previewImg.src = e.target.result;
                    previewImg.alt = 'Preview Gambar';
                    previewImg.className = 'w-full h-auto rounded border';
                    previewImg.style.maxWidth = '100%';
                    previewImg.style.maxHeight = '200px';
                    previewImg.style.objectFit = 'contain';
                    
                    previewContainer.appendChild(previewImg);
                    uploadArea.appendChild(previewContainer);
                }
                reader.readAsDataURL(file);
            } else {
                // Reset to original state if not an image
                resetUploadArea();
                alert('Silakan pilih file gambar (JPG, PNG, GIF).');
            }
        } else {
            // Reset if no file is selected (user canceled)
            resetUploadArea();
        }
    });
    
    // Function to reset upload area to original state
    function resetUploadArea() {
        uploadArea.classList.remove('border-green-500', 'bg-green-50');
        uploadArea.classList.add('border-gray-300');
        
        // Remove preview if exists
        const existingPreview = uploadArea.querySelector('.image-preview');
        if (existingPreview) {
            existingPreview.remove();
        }
        
        // Remove filename text and add back original text
        const textElements = uploadArea.querySelectorAll('.text-sm');
        if (textElements.length > 1) {
            textElements[1].innerHTML = '<span>Unggah file</span>';
        }
    }
    
    // Handle drag and drop functionality
    uploadArea.addEventListener('dragover', function(e) {
        e.preventDefault();
        this.classList.add('border-blue-500', 'bg-blue-50');
    });
    
    uploadArea.addEventListener('dragleave', function() {
        this.classList.remove('border-blue-500', 'bg-blue-50');
        
        // Return to green if file already selected
        if (fileInput.files.length > 0) {
            this.classList.add('border-green-500', 'bg-green-50');
        } else {
            this.classList.add('border-gray-300');
        }
    });
    
    uploadArea.addEventListener('drop', function(e) {
        e.preventDefault();
        this.classList.remove('border-blue-500', 'bg-blue-50');
        
        if (e.dataTransfer.files.length) {
            fileInput.files = e.dataTransfer.files;
            
            // Trigger change event to handle the file
            const event = new Event('change', { bubbles: true });
            fileInput.dispatchEvent(event);
        }
    });
});
</script>
</div>