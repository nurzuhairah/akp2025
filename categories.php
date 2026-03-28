<?php
require_once 'db.php';

date_default_timezone_set('Asia/Brunei'); // Set timezone to Brunei

$now = time();

//$start_time = strtotime('2025-11-03 10:00:00'); // Voting start at 10 PM Brunei time
$deadline   = strtotime('2025-11-21 23:59:00'); // Voting end

//if ($now < $start_time) {
//    header('Location: comingsoon.php');
//    exit;
//}


if ($now > $deadline) {
    header('Location: close.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Get all categories
$query = "SELECT * FROM categories ORDER BY id";
$stmt = $db->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories - Anugerah Karya Penyiaran 2025</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
    
    <style>
        body, html { height: 100%; margin: 0; padding: 0; background: #000000ff; }
        custom-navbar { position: fixed; top: 0; left: 0; width: 100%; z-index: 20; }
        #app { position: relative; z-index: 10; padding-top: 6rem; min-height: 100vh; }
        
        .category-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            padding: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .category-card {
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
            color: white;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.1);
        }

        .category-card:hover {
            transform: translateY(-10px) scale(1.05);
            box-shadow: 0 0 30px rgba(255, 215, 0, 0.7);
        }

        .category-card img {
            width: 100%;
            aspect-ratio: 4 / 3;
            object-fit: cover;
            border-radius: 15px;
            margin-bottom: 1rem;
            flex-shrink: 0;
        }

        .category-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: #FFD700;
        }

        .category-desc {
            font-size: 1rem;
            line-height: 1.4;
            flex-grow: 1;
            margin-bottom: 1rem;
        }

        .singer-count {
            font-size: 0.9rem;
            color: #ccc;
            margin-bottom: 1rem;
        }

        .sparkle {
            position: absolute;
            width: 4px;
            height: 4px;
            background: radial-gradient(circle, #ffcc00 0%, transparent 70%);
            border-radius: 50%;
            animation: sparkleAnim 2s infinite;
        }

        @keyframes sparkleAnim {
            0% { transform: translate(0,0) scale(0.5); opacity: 1; }
            50% { transform: translate(20px, -20px) scale(1); opacity: 0.8; }
            100% { transform: translate(-20px, 20px) scale(0.5); opacity: 0; }
        }
        
    </style>
</head>
<body>
    <custom-navbar></custom-navbar>
    
    <div id="app">
<div class="text-center mb-8 pt-8 flex flex-col items-center justify-center space-y-4">
    <img src="assets/akp-logo.png" alt="AKP Logo" class="w-24 sm:w-32 md:w-40 mb-2 animate-pulse drop-shadow-[0_0_10px_#FFD700]">
    <h1 class="text-2xl sm:text-3xl md:text-4xl font-bold text-yellow-100 tracking-wide">Anugerah Karya Penyiaran 2025</h1>
    <p class="text-white text-lg sm:text-xl">Pilih kategori untuk mengundi kegemaran anda.</p>
</div>


        <div class="category-container">
            <?php foreach ($categories as $category): 
                // Get singer count for this category
                $count_query = "SELECT COUNT(*) as singer_count FROM singers WHERE category_id = :category_id";
                $count_stmt = $db->prepare($count_query);
                $count_stmt->bindParam(':category_id', $category['id']);
                $count_stmt->execute();
                $singer_count = $count_stmt->fetch(PDO::FETCH_ASSOC)['singer_count'];
            ?>
                <div class="category-card" onclick="window.location.href='vote.php?category_id=<?php echo $category['id']; ?>'">
                    <?php if (!empty($category['image'])): ?>
                        <img src="<?php echo $category['image']; ?>" alt="<?php echo $category['name']; ?>">
                    <?php else: ?>
                        <div class="w-full aspect-video bg-gradient-to-br from-red-500 to-yellow-500 rounded-lg mb-4 flex items-center justify-center">
                            <i data-feather="music" class="w-16 h-16 text-white"></i>
                        </div>
                    <?php endif; ?>
                    
                    <h2 class="category-title"><?php echo $category['name']; ?></h2>
                    <p class="category-desc"><?php echo $category['description']; ?></p>
                    <p class="singer-count"><?php echo $singer_count; ?> calon</p>
                    <button class="vote-btn w-full bg-yellow-500 text-black font-semibold py-3 px-6 rounded-lg hover:bg-yellow-400 transition-colors transform hover:scale-105">
                        Undi Sekarang!
                    </button>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <custom-footer></custom-footer>
<script src="components/footer.js"></script>
    <script src="components/navbar.js"></script>
    <script>
        feather.replace();
        
        // Add sparkle effects
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.category-card');
            cards.forEach(card => {
                for(let i = 0; i < 6; i++) {
                    const sparkle = document.createElement('div');
                    sparkle.classList.add('sparkle');
                    sparkle.style.top = Math.random() * 100 + '%';
                    sparkle.style.left = Math.random() * 100 + '%';
                    sparkle.style.animationDelay = Math.random() + 's';
                    card.appendChild(sparkle);
                }
            });
        });
    </script>
</body>
</html>