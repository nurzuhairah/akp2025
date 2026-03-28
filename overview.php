<?php
session_start();
require_once 'db.php';

// Initialize DB connection
$database = new Database();
$db = $database->getConnection();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Overview</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body, html { height: 100%; margin: 0; padding: 0; }
        custom-navbar { 
            position: fixed; 
            top: 0; 
            left: 0; 
            width: 100%; 
            z-index: 20; 
        }
        #app {
    position: relative;
    z-index: 10;
    padding-top: 6rem;      /* space for navbar */
    padding-bottom: 8rem;   /* space for footer */
    min-height: 100vh;
}

    </style>
</head>
<body class="bg-yellow-50 ">
    <!-- Navbar -->
    <custom-navbar></custom-navbar>
<div id="app" class="relative pt-24 pb-32 min-h-screen">

    <div class="max-w-6xl mx-auto bg-yellow-50 border-2 border-yellow-500 rounded-lg shadow-lg p-6">
        <!-- Centered title and description -->
        <div class="text-center mb-8">
            <h2 class="text-3xl font-bold text-yellow-900 mb-2">Overview</h2>
            <p class="text-yellow-900 text-lg">
Terokai semua kategori dan calon mereka di satu tempat. Navigasi melalui calon untuk melihat siapa yang menyertai setiap kategori.            </p>
        </div>

        <div class="space-y-6">
            <?php
            // Fetch all categories with their singers
            $catQuery = "SELECT * FROM categories ORDER BY name ASC";
            $catStmt = $db->prepare($catQuery);
            $catStmt->execute();
            $allCategories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($allCategories as $category):
                // Get singers for this category
                $singQuery = "SELECT * FROM singers WHERE category_id = :cat_id ORDER BY votes DESC";
                $singStmt = $db->prepare($singQuery);
                $singStmt->bindParam(':cat_id', $category['id']);
                $singStmt->execute();
                $categorySingers = $singStmt->fetchAll(PDO::FETCH_ASSOC);
            ?>
                <div class="bg-white border border-yellow-200 rounded-lg p-4">
                    <!-- Category node -->
                    <h3 class="text-xl font-bold text-yellow-700 mb-3"><?php echo $category['name']; ?></h3>
                    <p class="text-yellow-600 mb-3"><?php echo $category['description']; ?></p>

                    <!-- Singers tree -->
                    <div class="ml-4 border-l-2 border-yellow-300 pl-4 space-y-3">
                        <?php foreach ($categorySingers as $singer): ?>
                            <div class="flex items-center space-x-3">
                                <div class="w-12 h-12 flex-shrink-0">
                                    <img src="<?php echo $singer['photo']; ?>" alt="<?php echo $singer['name']; ?>"
                                         class="w-full h-full object-cover rounded-full border">
                                </div>
                                <div>
                                    <p class="font-semibold text-yellow-700"><?php echo $singer['name']; ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<custom-footer></custom-footer>
<script src="components/footer.js"></script>
    <script src="components/navbar.js"></script>
    <script>
        feather.replace();
    </script>
</body>
</html>
