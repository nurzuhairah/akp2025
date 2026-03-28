<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.php');
    exit;
}

$category_id = $_GET['id'] ?? null;
if (!$category_id) {
    header('Location: admin.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get category details
$category_query = "SELECT * FROM categories WHERE id = :id";
$category_stmt = $db->prepare($category_query);
$category_stmt->bindParam(':id', $category_id);
$category_stmt->execute();
$category = $category_stmt->fetch(PDO::FETCH_ASSOC);

// Get singers in this category
$singers_query = "SELECT * FROM singers WHERE category_id = :category_id ORDER BY votes DESC";
$singers_stmt = $db->prepare($singers_query);
$singers_stmt->bindParam(':category_id', $category_id);
$singers_stmt->execute();
$singers = $singers_stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form submissions
// In the PHP section where we handle form submissions, update the add_singer section:
if (isset($_POST['add_singer'])) {
    $name = $_POST['name'];
    $photo = $_POST['photo']; // This now contains base64 data

    $query = "INSERT INTO singers (category_id, name, photo) VALUES (:category_id, :name, :photo)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':category_id', $category_id);
    $stmt->bindParam(':name', $name);
    $stmt->bindParam(':photo', $photo);
    $stmt->execute();

    header('Location: manage_category.php?id=' . $category_id);
    exit;
}

if (isset($_POST['update_category'])) {
    $name = $_POST['category_name'];
    $description = $_POST['category_description'];
    $image = $_POST['category_photo'] ?? '';

    $query = "UPDATE categories SET name = :name, description = :description, image = :image WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':name', $name);
    $stmt->bindParam(':description', $description);
    $stmt->bindParam(':image', $image);
    $stmt->bindParam(':id', $category_id);
    $stmt->execute();

    header('Location: manage_category.php?id=' . $category_id);
    exit;
}


?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Category</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
</head>

<body class="bg-gradient-to-br from-red-50 via-red-100 to-yellow-50 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-4xl font-bold text-red-600">Manage Category: <?php echo $category['name']; ?></h1>
            <a href="admin.php" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700 transition-colors">
                Back to Admin
            </a>
        </div>

        <div class="max-w-6xl mx-auto space-y-8">
            <!-- Edit Category Section -->
            <div class="bg-red-50 border-2 border-red-300 rounded-lg shadow-lg p-6">
                <h2 class="text-2xl font-semibold mb-4 text-red-700">Edit Category</h2>
                <form method="POST" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-red-700">Category Name</label>
                        <input type="text" name="category_name" value="<?php echo $category['name']; ?>" required
                            class="mt-1 block w-full rounded-lg border-red-300 shadow-sm focus:border-red-500 focus:ring focus:ring-red-200">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-red-700">Description</label>
                        <textarea name="category_description" required
                            class="mt-1 block w-full rounded-lg border-red-300 shadow-sm focus:border-red-500 focus:ring focus:ring-red-200"><?php echo $category['description']; ?></textarea>
                    </div>
                    <div>
    <label class="block text-sm font-medium text-red-700 mb-2">Category Photo</label>

    <!-- Drag & Drop Area -->
    <div id="category-photo-drop-zone"
        class="mt-1 border-2 border-dashed border-red-300 rounded-lg p-6 text-center cursor-pointer hover:border-red-400 transition-colors bg-red-50">
        <div id="category-drop-zone-content">
            <?php if(!empty($category['image'])): ?>
                <img src="<?php echo $category['image']; ?>" id="category-photo-preview" class="mx-auto max-h-48 rounded-lg border border-red-300" />
            <?php else: ?>
                <i data-feather="upload-cloud" class="mx-auto h-12 w-12 text-red-400"></i>
                <p class="mt-2 text-sm text-red-600">Drag & drop photo here</p>
                <p class="text-xs text-red-500">or click to browse</p>
                <p class="text-xs text-gray-500 mt-2">Supports JPG, PNG, GIF (Max: 2MB)</p>
            <?php endif; ?>
        </div>
        <input type="file" id="category-photo-file" accept="image/*" class="hidden" />
    </div>

    <!-- Hidden input to store base64 image data -->
    <input type="hidden" name="category_photo" id="category-photo-data-input" value="<?php echo $category['image']; ?>" />
</div>

                    <button type="submit" name="update_category"
                        class="w-full bg-red-600 text-white py-2 px-4 rounded-lg hover:bg-red-700 transition-colors">
                        Update Category
                    </button>
                </form>
            </div>

            <!-- Add Singer Section -->
            <div class="bg-red-50 border-2 border-red-300 rounded-lg shadow-lg p-6">
                <h2 class="text-2xl font-semibold mb-4 text-red-700">Add New Singer</h2>
                <form method="POST" class="space-y-4" id="add-singer-form">
                    <div>
                        <label class="block text-sm font-medium text-red-700">Singer Name</label>
                        <input type="text" name="name" required
                            class="mt-1 block w-full rounded-lg border-red-300 shadow-sm focus:border-red-500 focus:ring focus:ring-red-200"
                            placeholder="Enter singer name">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-red-700 mb-2">Singer Photo</label>

                        <!-- Drag & Drop Area -->
                        <div id="photo-drop-zone"
                            class="mt-1 border-2 border-dashed border-red-300 rounded-lg p-6 text-center cursor-pointer hover:border-red-400 transition-colors bg-red-50">
                            <div id="drop-zone-content">
                                <i data-feather="upload-cloud" class="mx-auto h-12 w-12 text-red-400"></i>
                                <p class="mt-2 text-sm text-red-600">Drag & drop photo here</p>
                                <p class="text-xs text-red-500">or click to browse</p>
                                <p class="text-xs text-gray-500 mt-2">Supports JPG, PNG, GIF (Max: 2MB)</p>
                            </div>
                            <input type="file" id="singer-photo-file" accept="image/*" class="hidden" />
                            <img id="photo-preview"
                                class="hidden max-h-48 mx-auto mt-4 rounded-lg border border-red-300" />
                        </div>

                        <!-- Hidden input to store base64 image data -->
                        <input type="hidden" name="photo" id="photo-data-input" />
                    </div>

                    <button type="submit" name="add_singer"
                        class="w-full bg-red-600 text-white py-2 px-4 rounded-lg hover:bg-red-700 transition-colors">
                        Add Singer
                    </button>
                </form>
            </div>

            <!-- Manage Singers Section -->
            <div class="bg-red-50 border-2 border-red-300 rounded-lg shadow-lg p-6">
                <h2 class="text-2xl font-semibold mb-4 text-red-700">Manage Singers (<?php echo count($singers); ?>)
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach ($singers as $singer): ?>
                        <div class="bg-white border border-red-200 rounded-lg p-4">
                            <div class="w-full aspect-square mb-2">
                                <img src="<?php echo $singer['photo']; ?>" alt="<?php echo $singer['name']; ?>"
                                    class="w-full h-full object-cover rounded-lg">
                            </div>
                            <h3 class="text-lg font-semibold text-red-700"><?php echo $singer['name']; ?></h3>
                            <p class="text-red-600 mb-2">Votes: <?php echo $singer['votes']; ?></p>
                            <div class="flex space-x-2">
                                <a href="edit_singer.php?id=<?php echo $singer['id']; ?>"
                                    class="flex-1 flex items-center justify-center bg-red-600 text-white py-2 rounded text-sm hover:bg-red-700">
                                    Edit
                                </a>

                                <button type="button"
                                    class="flex-1 w-full bg-red-800 text-white py-2 px-4 rounded-lg hover:bg-red-900 transition-colors delete-singer-btn"
                                    data-singer-id="<?php echo $singer['id']; ?>">
                                    Delete
                                </button>
                            </div>

                        </div>
                    <?php endforeach; ?>
                </div>
            </div>


        </div>
    </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteSingerModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-80 max-w-full text-center">
            <h3 class="text-lg font-semibold mb-4 text-red-700">Confirm Deletion</h3>
            <p class="mb-6 text-red-600">Are you sure you want to delete this singer?</p>
            <div class="flex justify-between gap-4">
                <button id="cancelDeleteSinger" class="flex-1 py-2 px-4 bg-gray-300 rounded hover:bg-gray-400">
                    Cancel
                </button>
                <form id="deleteSingerForm" method="POST" action="delete_singer.php" class="flex-1">
                    <input type="hidden" name="singer_id" id="deleteSingerId">
                    <button type="submit" class="w-full py-2 px-4 bg-red-800 text-white rounded hover:bg-red-900">
                        Delete
                    </button>
                </form>
            </div>
        </div>
    </div>


    <script>
        feather.replace();
        document.addEventListener('DOMContentLoaded', () => {
            const deleteBtns = document.querySelectorAll('.delete-singer-btn');
            const modal = document.getElementById('deleteSingerModal');
            const cancelBtn = document.getElementById('cancelDeleteSinger');
            const singerIdInput = document.getElementById('deleteSingerId');

            // Open modal and set singer ID
            deleteBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    const singerId = btn.getAttribute('data-singer-id');
                    singerIdInput.value = singerId;
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                });
            });

            // Close modal
            cancelBtn.addEventListener('click', () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            });

            // Optional: close modal by clicking outside
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }
            });
        });
        // Drag & Drop for Category Image
const catDropZone = document.getElementById("category-photo-drop-zone");
const catFileInput = document.getElementById("category-photo-file");
const catPreview = document.getElementById("category-photo-preview");
const catContent = document.getElementById("category-drop-zone-content");
const catPhotoInput = document.getElementById("category-photo-data-input");

if (catDropZone) {
    catDropZone.addEventListener("click", () => catFileInput.click());

    catDropZone.addEventListener("dragover", e => {
        e.preventDefault();
        catDropZone.classList.add("border-red-500", "bg-red-100");
        catDropZone.classList.remove("border-red-300");
    });

    catDropZone.addEventListener("dragleave", () => {
        catDropZone.classList.remove("border-red-500", "bg-red-100");
        catDropZone.classList.add("border-red-300");
    });

    catDropZone.addEventListener("drop", e => {
        e.preventDefault();
        catDropZone.classList.remove("border-red-500", "bg-red-100");
        catDropZone.classList.add("border-red-300");

        if (e.dataTransfer.files.length && e.dataTransfer.files[0].type.startsWith("image/")) {
            handleCategoryFile(e.dataTransfer.files[0]);
        } else {
            alert("Please drop a valid image file.");
        }
    });

    catFileInput.addEventListener("change", () => {
        if (catFileInput.files.length) handleCategoryFile(catFileInput.files[0]);
    });

    function handleCategoryFile(file) {
        if (file.size > 2*1024*1024) return alert("File size must be under 2MB.");

        const reader = new FileReader();
        reader.onload = e => {
            if (catPreview) {
                catPreview.src = e.target.result;
                catPreview.classList.remove("hidden");
            } else {
                const img = document.createElement("img");
                img.id = "category-photo-preview";
                img.src = e.target.result;
                img.className = "mx-auto max-h-48 rounded-lg border border-red-300";
                catDropZone.appendChild(img);
            }
            if (catContent) catContent.style.display = "none";
            catPhotoInput.value = e.target.result;
        };
        reader.readAsDataURL(file);
    }
}

        // Drag & Drop functionality for adding singers
        const dropZone = document.getElementById("photo-drop-zone");
        const fileInput = document.getElementById("singer-photo-file");
        const preview = document.getElementById("photo-preview");
        const content = document.getElementById("drop-zone-content");
        const photoDataInput = document.getElementById("photo-data-input");

        if (dropZone) {
            // Click to select file
            dropZone.addEventListener("click", () => fileInput.click());

            // Drag and drop handlers
            dropZone.addEventListener("dragover", (e) => {
                e.preventDefault();
                dropZone.classList.add("border-red-500", "bg-red-100");
                dropZone.classList.remove("border-red-300");
            });

            dropZone.addEventListener("dragleave", () => {
                dropZone.classList.remove("border-red-500", "bg-red-100");
                dropZone.classList.add("border-red-300");
            });

            dropZone.addEventListener("drop", (e) => {
                e.preventDefault();
                dropZone.classList.remove("border-red-500", "bg-red-100");
                dropZone.classList.add("border-red-300");

                const files = e.dataTransfer.files;
                if (files.length > 0 && files[0].type.startsWith("image/")) {
                    handleFileSelect(files[0]);
                } else {
                    alert("Please drop a valid image file.");
                }
            });

            // File input change handler
            fileInput.addEventListener("change", () => {
                if (fileInput.files.length > 0) {
                    handleFileSelect(fileInput.files[0]);
                }
            });

            function handleFileSelect(file) {
                if (file && file.type.startsWith("image/")) {
                    // Check file size (max 2MB)
                    if (file.size > 2 * 1024 * 1024) {
                        alert("File size must be less than 2MB.");
                        return;
                    }

                    const reader = new FileReader();
                    reader.onload = function (e) {
                        // Show preview
                        preview.src = e.target.result;
                        preview.classList.remove("hidden");
                        content.classList.add("hidden");

                        // Store base64 data in hidden input
                        photoDataInput.value = e.target.result;
                    };
                    reader.readAsDataURL(file);
                } else {
                    alert("Please select a valid image file.");
                }
            }

            // Form validation for adding singer
            document.getElementById("add-singer-form").addEventListener("submit", function (e) {
                const name = document.querySelector('input[name="name"]').value.trim();
                const photo = photoDataInput.value;

                if (!name) {
                    e.preventDefault();
                    alert("Please enter a singer name.");
                    return;
                }

                if (!photo) {
                    e.preventDefault();
                    alert("Please upload a photo for the singer.");
                    return;
                }
            });
        }
    </script>
</body>

</html>