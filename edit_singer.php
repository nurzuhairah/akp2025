<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.php');
    exit;
}

$singer_id = $_GET['id'] ?? null;
if (!$singer_id) {
    header('Location: admin.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get singer details
$query = "SELECT * FROM singers WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $singer_id);
$stmt->execute();
$singer = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $photoData = $singer['photo']; // keep old photo by default

    if (!empty($_FILES['photo']['name'])) {
        $fileTmpPath = $_FILES['photo']['tmp_name'];
        $fileType = mime_content_type($fileTmpPath); // get MIME type
        $fileContents = file_get_contents($fileTmpPath);
        $photoData = 'data:' . $fileType . ';base64,' . base64_encode($fileContents);
    }

    $updateQuery = "UPDATE singers SET name = :name, photo = :photo WHERE id = :id";
    $stmt = $db->prepare($updateQuery);
    $stmt->bindParam(':name', $name);
    $stmt->bindParam(':photo', $photoData);
    $stmt->bindParam(':id', $singer_id);
    $stmt->execute();

    header('Location: manage_category.php?id=' . $singer['category_id']);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Singer</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
</head>

<body class="bg-gradient-to-br from-red-50 via-red-100 to-yellow-50 min-h-screen flex items-center justify-center">
    <div class="max-w-md w-full bg-white rounded-lg shadow-lg p-8">
        <h1 class="text-2xl font-bold text-center mb-6 text-red-600">Edit Singer</h1>

        <form method="POST" enctype="multipart/form-data" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Singer Name</label>
                <input type="text" name="name" value="<?php echo $singer['name']; ?>" required
                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring focus:ring-red-200">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Upload Photo</label>
                <input type="file" name="photo" accept="image/*"
                    class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-red-500 focus:ring focus:ring-red-200">
            </div>

            <?php if (!empty($singer['photo'])): ?>
                <div class="mt-2">
                    <img src="<?php echo $singer['photo']; ?>" alt="Current Photo"
                        class="h-32 w-32 object-cover rounded-full mx-auto border">
                </div>
            <?php endif; ?>

            <div class="flex space-x-3">
                <a href="manage_category.php?id=<?php echo $singer['category_id']; ?>"
                    class="flex-1 bg-gray-500 text-white py-2 px-4 rounded-lg hover:bg-gray-600 transition-colors text-center">
                    Cancel
                </a>
                <button type="submit"
                    class="flex-1 bg-red-600 text-white py-2 px-4 rounded-lg hover:bg-red-700 transition-colors">
                    Update Singer
                </button>
            </div>
        </form>
    </div>

    <script>
        feather.replace();
    </script>
</body>

</html>
