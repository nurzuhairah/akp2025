<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_category'])) {
        $name = $_POST['name'];
        $description = $_POST['description'];
        $image = $_POST['photo'] ?? ''; // rename variable if you like, it's fine to keep 'photo' too

        $query = "INSERT INTO categories (name, description, image) VALUES (:name, :description, :image)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':image', $image); // <-- bind :image, not :photo
        $stmt->execute();

        header('Location: admin.php');
        exit;
    }


    if (isset($_POST['update_about'])) {
        $content = $_POST['about_content'];

        // Check if about content exists
        $check_query = "SELECT COUNT(*) FROM about_content WHERE id = 1";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute();
        $exists = $check_stmt->fetchColumn();

        if ($exists) {
            $query = "UPDATE about_content SET content = :content WHERE id = 1";
        } else {
            $query = "INSERT INTO about_content (id, content) VALUES (1, :content)";
        }

        $stmt = $db->prepare($query);
        $stmt->bindParam(':content', $content);
        $stmt->execute();

        header('Location: admin.php');
        exit;
    }

    if (isset($_POST['update_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if ($new_password === $confirm_password) {
            // Verify current password
            $verify_query = "SELECT * FROM admin_credentials WHERE username = :username AND password = :password";
            $verify_stmt = $db->prepare($verify_query);
            $verify_stmt->bindParam(':username', $_SESSION['admin_username']);
            $verify_stmt->bindParam(':password', $current_password);
            $verify_stmt->execute();

            if ($verify_stmt->rowCount() == 1) {
                // Update password
                $update_query = "UPDATE admin_credentials SET password = :password WHERE username = :username";
                $update_stmt = $db->prepare($update_query);
                $update_stmt->bindParam(':password', $new_password);
                $update_stmt->bindParam(':username', $_SESSION['admin_username']);
                $update_stmt->execute();

                $password_success = "Password updated successfully!";
            } else {
                $password_error = "Current password is incorrect!";
            }
        } else {
            $password_error = "New passwords do not match!";
        }
    }
}

// Fetch vote statistics
$stats_query = "
    SELECT c.name as category_name, s.name as singer_name, s.votes 
    FROM singers s 
    JOIN categories c ON s.category_id = c.id 
    ORDER BY c.name, s.votes DESC
";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute();
$statistics = $stats_stmt->fetchAll(PDO::FETCH_ASSOC);

// Group by category
$category_stats = [];
foreach ($statistics as $stat) {
    $category_name = $stat['category_name'];
    if (!isset($category_stats[$category_name])) {
        $category_stats[$category_name] = [];
    }
    $category_stats[$category_name][] = $stat;
}

// Get categories
$categories_query = "SELECT * FROM categories ORDER BY id";
$categories_stmt = $db->prepare($categories_query);
$categories_stmt->execute();
$categories = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);

// Get about content
$about_query = "SELECT * FROM about_content WHERE id = 1";
$about_stmt = $db->prepare($about_query);
$about_stmt->execute();
$about_content = $about_stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

</head>

<body class="bg-gradient-to-br from-red-50 via-red-100 to-yellow-50 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-4xl font-bold text-red-600">Admin Panel</h1>
            <div class="flex items-center space-x-4">
                <span class="text-red-700">Welcome, <?php echo $_SESSION['admin_username']; ?></span>
                <a href="logout.php"
                    class="bg-red-800 text-white px-4 py-2 rounded-lg hover:bg-red-900 transition-colors">
                    Logout
                </a>
            </div>
        </div>

        <div class="max-w-6xl mx-auto space-y-8">
            <!-- Add Category Section -->
            <div class="bg-red-50 border-2 border-red-300 rounded-lg shadow-lg p-6">
                <h2 class="text-2xl font-semibold mb-4 text-red-700">Add New Category</h2>
                <form method="POST" class="space-y-4" id="add-category-form">
                    <div>
                        <label class="block text-sm font-medium text-red-700">Category Name</label>
                        <input type="text" name="name" required
                            class="mt-1 block w-full rounded-lg border-red-300 shadow-sm focus:border-red-500 focus:ring focus:ring-red-200">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-red-700">Description</label>
                        <textarea name="description" required
                            class="mt-1 block w-full rounded-lg border-red-300 shadow-sm focus:border-red-500 focus:ring focus:ring-red-200"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-red-700 mb-2">Category Photo</label>

                        <!-- Drag & Drop Area -->
                        <div id="category-photo-drop-zone"
                            class="mt-1 border-2 border-dashed border-red-300 rounded-lg p-6 text-center cursor-pointer hover:border-red-400 transition-colors bg-red-50">
                            <div id="category-drop-zone-content">
                                <i data-feather="upload-cloud" class="mx-auto h-12 w-12 text-red-400"></i>
                                <p class="mt-2 text-sm text-red-600">Drag & drop photo here</p>
                                <p class="text-xs text-red-500">or click to browse</p>
                                <p class="text-xs text-gray-500 mt-2">Supports JPG, PNG, GIF (Max: 2MB)</p>
                            </div>
                            <input type="file" id="category-photo-file" accept="image/*" class="hidden" />
                            <img id="category-photo-preview"
                                class="hidden max-h-48 mx-auto mt-4 rounded-lg border border-red-300" />
                        </div>

                        <!-- Hidden input to store base64 image data -->
                        <input type="hidden" name="photo" id="category-photo-data-input" />
                    </div>
                    <button type="submit" name="add_category"
                        class="w-full bg-red-600 text-white py-2 px-4 rounded-lg hover:bg-red-700 transition-colors">
                        Add Category
                    </button>
                </form>
            </div>



            <!-- Change Password Section -->
            <div class="bg-blue-50 border-2 border-blue-300 rounded-lg shadow-lg p-6">
                <h2 class="text-2xl font-semibold mb-4 text-blue-700">Change Password</h2>

                <?php if (isset($password_success)): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                        <?php echo $password_success; ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($password_error)): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                        <?php echo $password_error; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-blue-700">Current Password</label>
                        <input type="password" name="current_password" required
                            class="mt-1 block w-full rounded-lg border-blue-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-blue-700">New Password</label>
                        <input type="password" name="new_password" required
                            class="mt-1 block w-full rounded-lg border-blue-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-blue-700">Confirm New Password</label>
                        <input type="password" name="confirm_password" required
                            class="mt-1 block w-full rounded-lg border-blue-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200">
                    </div>
                    <button type="submit" name="update_password"
                        class="w-full bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700 transition-colors">
                        Change Password
                    </button>
                </form>
            </div>

            <!-- About Content Section -->
            <div class="bg-yellow-50 border-2 border-yellow-300 rounded-lg shadow-lg p-6">
                <h2 class="text-2xl font-semibold mb-4 text-yellow-700">Edit About Page Content</h2>
                <form method="POST">
                    <textarea name="about_content" rows="10"
                        class="w-full rounded-lg border-yellow-300 shadow-sm focus:border-yellow-500 focus:ring focus:ring-yellow-200"><?php echo $about_content['content'] ?? ''; ?></textarea>
                    <button type="submit" name="update_about"
                        class="mt-4 bg-yellow-500 text-white py-2 px-4 rounded-lg hover:bg-yellow-600 transition-colors">
                        Update About Content
                    </button>
                </form>
            </div>

            <!-- Manage Categories Section -->
            <div class="bg-red-50 border-2 border-red-300 rounded-lg shadow-lg p-6">
                <h2 class="text-2xl font-semibold mb-4 text-red-700">Manage Categories
                    (<?php echo count($categories); ?>)</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <?php foreach ($categories as $category): ?>
                        <div class="bg-white border border-red-200 rounded-lg p-4">
                            <h3 class="text-xl font-semibold text-red-700"><?php echo $category['name']; ?></h3>
                            <p class="text-red-600 mb-2"><?php echo $category['description']; ?></p>
                            <div class="flex space-x-2">
                                <a href="manage_category.php?id=<?php echo $category['id']; ?>"
                                    class="flex-1 bg-red-600 text-white py-2 px-4 rounded-lg hover:bg-red-700 transition-colors text-center">
                                    Manage Singers
                                </a>

                                <button
                                    class="flex-1 w-full bg-red-800 text-white py-2 px-4 rounded-lg hover:bg-red-900 transition-colors"
                                    onclick="showDeleteModal(<?php echo $category['id']; ?>)">
                                    Delete Category
                                </button>


                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <!-- Vote Statistics -->
            <div class="bg-green-50 border-2 border-green-300 rounded-lg shadow-lg p-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-2xl font-semibold text-green-700">Vote Statistics</h2>
                    <button id="exportPdf" class="bg-green-700 text-white px-4 py-2 rounded hover:bg-green-800">Export
                        PDF</button>
                </div>

                <div id="chartsContainer" class="space-y-6">
                    <?php foreach ($category_stats as $category_name => $singers):
                        $total_votes = array_sum(array_column($singers, 'votes'));
                        ?>
                        <div class="bg-white border border-green-200 rounded-lg p-4 flex flex-col md:flex-row md:space-x-6">
                            <!-- Chart -->
<div class="bg-white border border-green-200 rounded-lg p-4 flex flex-col md:flex-row md:space-x-6">
    <!-- Chart -->
    <div class="md:w-2/3 h-60">
        <canvas class="chart"
            data-labels="<?php echo htmlspecialchars(json_encode(array_column($singers, 'singer_name')), ENT_QUOTES, 'UTF-8'); ?>"
            data-values="<?php echo htmlspecialchars(json_encode(array_column($singers, 'votes')), ENT_QUOTES, 'UTF-8'); ?>"></canvas>
    </div>

    <!-- Summary -->
    <div class="md:w-1/3 mt-4 md:mt-0">
        <h3 class="text-xl font-semibold text-green-700 mb-2"><?php echo $category_name; ?> Summary</h3>
        <ul class="space-y-2">
            <?php foreach ($singers as $singer):
                $percentage = $total_votes > 0 ? round(($singer['votes'] / $total_votes) * 100, 1) : 0;
            ?>
                <li class="flex justify-between">
                    <span class="text-green-700"><?php echo $singer['singer_name']; ?></span>
                    <span class="font-semibold text-green-900"><?php echo $singer['votes']; ?> (<?php echo $percentage; ?>%)</span>
                </li>
            <?php endforeach; ?>
            <li class="flex justify-between font-bold border-t border-green-200 pt-2">
                <span>Total Votes</span>
                <span><?php echo $total_votes; ?></span>
            </li>
        </ul>
    </div>
</div>

                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
            <div class="bg-white rounded-lg p-6 w-96">
                <h3 class="text-lg font-semibold mb-4 text-red-700">Confirm Deletion</h3>
                <p class="mb-6 text-red-600">Are you sure you want to delete this category? This will also delete all
                    singers in this category.</p>
                <div class="flex justify-end space-x-4">
                    <button id="cancelDelete" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Cancel</button>
                    <form id="deleteForm" method="POST" action="delete_category.php">
                        <input type="hidden" name="category_id" id="deleteCategoryId">
                        <button type="submit"
                            class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">Delete</button>
                    </form>
                </div>
            </div>
        </div>

        <script>
            feather.replace();

            // Initialize all charts with different colors
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('canvas.chart').forEach(canvas => {
        const labels = JSON.parse(canvas.dataset.labels);
        const values = JSON.parse(canvas.dataset.values);
        const colors = labels.map(() => `hsl(${Math.random() * 360},70%,50%)`);
        new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Votes',
                    data: values,
                    backgroundColor: colors,
                    borderColor: colors,
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } }
                },
                plugins: { legend: { display: false } }
            }
        });
    });
});


            // PDF export
            document.getElementById('exportPdf').addEventListener('click', async () => {
                const { jsPDF } = window.jspdf;
                const doc = new jsPDF('p', 'mm', 'a4');
                let yOffset = 10;

                const chartContainers = document.querySelectorAll('#chartsContainer > div');

                for (let i = 0; i < chartContainers.length; i++) {
                    const container = chartContainers[i];

                    // Convert the whole chart + summary container to canvas
                    const canvas = await html2canvas(container, { scale: 2 });
                    const imgData = canvas.toDataURL('image/png');

                    // Adjust image width and height for PDF
                    const imgProps = doc.getImageProperties(imgData);
                    const pdfWidth = 190; // width in mm
                    const pdfHeight = (imgProps.height * pdfWidth) / imgProps.width;

                    if (yOffset + pdfHeight > 297) { // A4 page height limit
                        doc.addPage();
                        yOffset = 10;
                    }

                    doc.addImage(imgData, 'PNG', 10, yOffset, pdfWidth, pdfHeight);
                    yOffset += pdfHeight + 10;
                }

                doc.save('vote_statistics.pdf');
            });

            // Modal logic
            const deleteModal = document.getElementById('deleteModal');
            const deleteCategoryId = document.getElementById('deleteCategoryId');
            const cancelDelete = document.getElementById('cancelDelete');

            function showDeleteModal(categoryId) {
                deleteCategoryId.value = categoryId;
                deleteModal.classList.remove('hidden');
                deleteModal.classList.add('flex');
            }

            cancelDelete.addEventListener('click', () => {
                deleteModal.classList.add('hidden');
                deleteModal.classList.remove('flex');
            });
            document.addEventListener('DOMContentLoaded', () => {
                const dropZone = document.getElementById("category-photo-drop-zone");
                const fileInput = document.getElementById("category-photo-file");
                const preview = document.getElementById("category-photo-preview");
                const content = document.getElementById("category-drop-zone-content");
                const photoDataInput = document.getElementById("category-photo-data-input");

                if (!dropZone) return;

                // Click to select file
                dropZone.addEventListener("click", () => fileInput.click());

                // Drag & drop events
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
                        handleFile(files[0]);
                    } else {
                        alert("Please drop a valid image file (JPG, PNG, GIF).");
                    }
                });

                // File input change
                fileInput.addEventListener("change", () => {
                    if (fileInput.files.length > 0) {
                        handleFile(fileInput.files[0]);
                    }
                });

                function handleFile(file) {
                    if (!file.type.startsWith("image/")) return alert("Invalid image file.");

                    if (file.size > 2 * 1024 * 1024) return alert("File size must be under 2MB.");

                    const reader = new FileReader();
                    reader.onload = function (e) {
                        preview.src = e.target.result;
                        preview.classList.remove("hidden");
                        content.classList.add("hidden");

                        photoDataInput.value = e.target.result; // base64 string stored for PHP
                    };
                    reader.readAsDataURL(file);
                }

                // Optional: prevent form submission without photo
                document.getElementById("add-category-form").addEventListener("submit", function (e) {
                    if (!photoDataInput.value) {
                        e.preventDefault();
                        alert("Please upload a photo for the category.");
                    }
                });
            });

        </script>
</body>

</html>