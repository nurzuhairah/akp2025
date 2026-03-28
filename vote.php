<?php
require_once 'db.php';
date_default_timezone_set('Asia/Brunei'); // Brunei time

$database = new Database();
$db = $database->getConnection();

// Voting start & end
//$start_time = strtotime('2025-11-03 22:00:00'); // 10 PM
$deadline = strtotime('2025-11-21 23:59:00');
$now = time();

//if ($now < $start_time) {
//    header('Location: comingsoon.php');
//    exit;
//}
if ($now > $deadline) {
    header('Location: close.php');
    exit;
}

// Assign user token if not exists
if (!isset($_COOKIE['user_token'])) {
    $user_token = bin2hex(random_bytes(16));
    setcookie('user_token', $user_token, strtotime('tomorrow'), "/");
} else {
    $user_token = $_COOKIE['user_token'];
}

// Get category
$category_id = $_GET['category_id'] ?? null;
if (!$category_id) {
    header('Location: categories.php');
    exit;
}

$category_stmt = $db->prepare("SELECT * FROM categories WHERE id = :id");
$category_stmt->bindParam(':id', $category_id);
$category_stmt->execute();
$category = $category_stmt->fetch(PDO::FETCH_ASSOC);

if (!$category) {
    header('Location: categories.php');
    exit;
}

// Get singers
$singers_stmt = $db->prepare("SELECT * FROM singers WHERE category_id = :category_id ORDER BY name");
$singers_stmt->bindParam(':category_id', $category_id);
$singers_stmt->execute();
$singers = $singers_stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle vote submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['singer_id'])) {
    $singer_id = $_POST['singer_id'];

    // Check if user has already voted today for this category
    $check_vote = $db->prepare("
        SELECT COUNT(*) FROM user_votes 
        WHERE user_token = :token AND category_id = :category_id AND vote_date = CURDATE()
    ");
    $check_vote->bindParam(':token', $user_token);
    $check_vote->bindParam(':category_id', $category_id);
    $check_vote->execute();
    $already_voted = $check_vote->fetchColumn() > 0;

    if ($already_voted) {
        $vote_error = "You've already voted in this category today. Try again tomorrow.";
    } else {
        // Record vote
        $insert_vote = $db->prepare("
            INSERT INTO user_votes (user_token, category_id, vote_date) 
            VALUES (:token, :category_id, CURDATE())
        ");
        $insert_vote->bindParam(':token', $user_token);
        $insert_vote->bindParam(':category_id', $category_id);
        $insert_vote->execute();

        // Increment singer votes
        $vote_stmt = $db->prepare("UPDATE singers SET votes = votes + 1 WHERE id = :singer_id");
        $vote_stmt->bindParam(':singer_id', $singer_id);
        $vote_stmt->execute();

        $singer_stmt = $db->prepare("SELECT name FROM singers WHERE id = :id");
        $singer_stmt->bindParam(':id', $singer_id);
        $singer_stmt->execute();
        $voted_singer = $singer_stmt->fetch(PDO::FETCH_ASSOC);

        $vote_message = "Thank you for voting for " . htmlspecialchars($voted_singer['name']) . " in " . htmlspecialchars($category['name']) . "!";
    }
}

// Count votes left
$total_categories = $db->query("SELECT COUNT(*) FROM categories")->fetchColumn();

$stmt = $db->prepare("
    SELECT COUNT(*) FROM user_votes 
    WHERE user_token = :token AND vote_date = CURDATE()
");
$stmt->bindParam(':token', $user_token);
$stmt->execute();
$voted_categories = $stmt->fetchColumn();

$votes_left = $total_categories - $voted_categories;

// Get categories not yet voted today
$all_categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$categories_not_voted = array_filter($all_categories, function ($cat) use ($db, $user_token) {
    $stmt = $db->prepare("SELECT COUNT(*) FROM user_votes WHERE user_token = :token AND category_id = :cat_id AND vote_date = CURDATE()");
    $stmt->bindParam(':token', $user_token);
    $stmt->bindParam(':cat_id', $cat['id']);
    $stmt->execute();
    return $stmt->fetchColumn() == 0;
});
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vote - <?php echo $category['name']; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
    <style>
        body,
        html {
            height: 100%;
            margin: 0;
            padding: 0;
            background: black;
        }

        #bg-video {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 0;
        }

        #bg-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.2);
            z-index: 5;
        }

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
            padding-top: 6rem;
            padding-bottom: 6rem;
            /* Added space for footer */
            min-height: 100vh;
        }


        .singers-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            padding: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .singer-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 1.5rem;
            text-align: center;
            color: white;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .singer-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0 20px rgba(255, 215, 0, 0.5);
        }

        .singer-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 15px;
            margin-bottom: 1rem;
        }

        .singer-name {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: #FFD700;
        }

        .singer-votes {
            font-size: 1rem;
            color: #ccc;
            margin-bottom: 1rem;
        }

        .vote-btn {
            background: #FFD700;
            color: black;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            cursor: pointer;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            width: 100%;
            border: none;
        }

        .vote-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 0 15px rgba(255, 215, 0, 0.8);
        }


        .countdown {
            margin: 100px auto;
            width: 50%;
            display: flex;
            gap: 30px;
            font-family: sans-serif;
        }

        .time-section {
            text-align: center;
            font-size: 30px;
        }

        .time-group {
            display: flex;
            gap: 10px;
        }

        .time-segment {
            display: block;
            font-size: 100px;
            font-weight: 900;
            width: 100px;
        }

        .segment-display {
            position: relative;
            height: 100%;
        }

        .segment-display__top,
        .segment-display__bottom {
            overflow: hidden;
            text-align: center;
            width: 100%;
            height: 50%;
            position: relative;
        }

        .segment-display__top {
            line-height: 1.5;
            color: #eee;
            background-color: #111;
        }

        .segment-display__bottom {
            line-height: 0;
            color: #fff;
            background-color: #333;
        }

        .segment-overlay {
            position: absolute;
            top: 0;
            perspective: 400px;
            height: 100%;
            width: 100px;
        }

        .segment-overlay__top,
        .segment-overlay__bottom {
            position: absolute;
            overflow: hidden;
            text-align: center;
            width: 100%;
            height: 50%;
        }

        .segment-overlay__top {
            top: 0;
            line-height: 1.5;
            color: #fff;
            background-color: #111;
            transform-origin: bottom;
        }

        .segment-overlay__bottom {
            bottom: 0;
            line-height: 0;
            color: #eee;
            background-color: #333;
            border-top: 2px solid black;
            transform-origin: top;
        }

        .segment-overlay.flip .segment-overlay__top {
            animation: flip-top 0.8s linear;
        }

        .segment-overlay.flip .segment-overlay__bottom {
            animation: flip-bottom 0.8s linear;
        }

        .countdown-container {
            display: flex;
            justify-content: center;
            gap: 1rem;
            flex-wrap: nowrap;
            /* prevent wrapping to vertical */
            flex-shrink: 0;
            /* prevent shrinking breaking layout */
        }


        .clock-frame {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            flex-shrink: 0;
            /* don't let clock shrink weirdly */
        }

        .neon-clock {
            font-size: 5rem;
            font-weight: 900;
            padding: 1rem 2rem;
            border: 3px solid #FFD700;
            border-radius: 12px;
            color: #FFD700;
            text-align: center;
            text-shadow: 0 0 3px #FFD700, 0 0 6px #FFD700, 0 0 10px #FFD700;
            transition: all 0.3s ease;
            background: #000;
            min-width: 60px;
            width: auto;
            box-sizing: border-box;
        }

        /* Mobile responsiveness */
        /* Mobile responsiveness - just reduce the size, keep horizontal */
        @media (max-width: 768px) {
            .neon-clock {
                font-size: 3rem;
                padding: 0.5rem 1rem;
            }
        }

        @media (max-width: 480px) {
            .neon-clock {
                font-size: 2.2rem;
                padding: 0.3rem 0.6rem;
            }
        }

        .neon-clock:hover {
            box-shadow:
                0 0 6px #FFD700,
                0 0 12px #FFD700,
                0 0 18px #FFD700;
            /* softer glow on hover */
        }


        @keyframes flip-top {
            0% {
                transform: rotateX(0deg);
            }

            50%,
            100% {
                transform: rotateX(-90deg);
            }
        }

        @keyframes flip-bottom {

            0%,
            50% {
                transform: rotateX(90deg);
            }

            100% {
                transform: rotateX(0deg);
            }
        }
    </style>
</head>

<body>
    <custom-navbar></custom-navbar>

    <video autoplay muted loop id="bg-video">
        <source src="assets/background.mp4" type="video/mp4">
    </video>
    <div id="bg-overlay"></div>

    <div id="app">
        <div class="mb-6 px-4">
            <a href="categories.php"
                class="inline-flex items-center bg-yellow-500 hover:bg-yellow-600 text-black font-semibold py-2 px-4 rounded-lg shadow-md transition-colors ml-2 md:ml-4">
                <i data-feather="arrow-left" class="mr-2"></i>
                Kembali ke Kategori
            </a>
        </div>


        <div class="flex flex-col items-center justify-center my-12 text-center text-white">
            <h2 class="text-3xl font-bold mb-6">Undian akan berakhir dalam:</h2>
            <div class="countdown-container p-6 rounded-xl shadow-lg flex justify-center gap-6">
                <div class="clock-frame">
                    <div id="days" class="neon-clock">00</div>
                    <div class="mt-2 text-sm uppercase tracking-wider text-white">Hari</div>
                </div>
                <div class="clock-frame">
                    <div id="hours" class="neon-clock">00</div>
                    <div class="mt-2 text-sm uppercase tracking-wider text-white">Jam</div>
                </div>
                <div class="clock-frame">
                    <div id="minutes" class="neon-clock">00</div>
                    <div class="mt-2 text-sm uppercase tracking-wider text-white">Minit</div>
                </div>
                <div class="clock-frame">
                    <div id="seconds" class="neon-clock">00</div>
                    <div class="mt-2 text-sm uppercase tracking-wider text-white">Saat</div>
                </div>
            </div>

            <!-- Divider -->
            <hr class="w-2/3 border-t-2 border-yellow-500 my-10">
        </div>


        <div class="text-center">
            <h1 class="text-5xl font-bold text-yellow-100 mb-2"><?php echo $category['name']; ?></h1>
            <p class="text-white text-lg"><?php echo $category['description']; ?></p>
            <p class="text-gray-300 mt-2">Undi untuk kegemaran anda!</p>
        </div>

        <div id="remainingVotes" class="text-center text-yellow-200 font-medium mb-4">
            Baki undian anda: <?php echo $votes_left; ?>/<?php echo $total_categories; ?> undian.
        </div>



        <div class="singers-container">
            <?php if (empty($singers)): ?>
                <div class="col-span-full text-center text-white py-8">
                    <i data-feather="users" class="w-16 h-16 mx-auto mb-4 text-gray-400"></i>
                    <p class="text-xl">No artists available in this category yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($singers as $singer): ?>
                    <div class="singer-card">
                        <img src="<?php echo $singer['photo']; ?>" alt="<?php echo $singer['name']; ?>">
                        <h3 class="singer-name"><?php echo $singer['name']; ?></h3>
                        <form method="POST" class="mt-2">
                            <input type="hidden" name="singer_id" value="<?php echo $singer['id']; ?>">
                            <button type="submit" class="vote-btn">
                                Undi untuk <?php echo explode(' ', $singer['name'])[0]; ?>
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>


        <!-- Dropdown for unvoted categories -->
        <?php if (!empty($categories_not_voted)): ?>
            <div class="text-center mb-5"> <!-- Increased margin-bottom -->
                <label for="unvotedDropdown" class="block text-yellow-200 mb-2">Anda masih boleh mengundi dalam kategori-kategori berikut:</label>
                <select id="unvotedDropdown" class="bg-yellow-500 text-black font-semibold py-2 px-4 rounded-lg"
                    onchange="if(this.value) window.location.href=this.value;">
                    <option value="">Pilih Kategori</option>
                    <?php foreach ($categories_not_voted as $cat): ?>
                        <option value="vote.php?category_id=<?php echo $cat['id']; ?>">
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php else: ?>
            <div class="text-center mb-12 text-yellow-300"> <!-- Increased margin-bottom -->
Anda telah mengundi dalam semua kategori yang tersedia untuk hari ini!            </div>
        <?php endif; ?>


        <!-- Vote message -->
        <?php if (isset($vote_message)): ?>
            <div class="fixed top-20 right-4 bg-green-500 text-white px-6 py-3 rounded-md shadow-lg z-50">
                <?php echo $vote_message; ?>
            </div>
            <script>setTimeout(() => { document.querySelector('.fixed').remove(); }, 3000);</script>
        <?php endif; ?>
    </div>



    <?php if (isset($vote_error)): ?>
        <div id="voteModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <div class="bg-white p-6 rounded-lg text-center w-80">
                <h2 class="text-red-600 font-semibold mb-4">Vote Limit Reached</h2>
                <p class="text-gray-700 mb-4"><?php echo $vote_error; ?></p>
                <button onclick="document.getElementById('voteModal').remove()"
                    class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">OK</button>
            </div>
        </div>
    <?php endif; ?>



    <custom-footer></custom-footer>
    <script src="components/footer.js"></script>

    <script src="components/navbar.js"></script>
    <script>
        feather.replace();
        const deadline = new Date('2025-11-21T23:59:00+08:00').getTime();

        function updateCountdown() {
            const now = new Date().getTime();
            const distance = deadline - now;

            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);

            document.getElementById('days').textContent = String(days).padStart(2, '0');
            document.getElementById('hours').textContent = String(hours).padStart(2, '0');
            document.getElementById('minutes').textContent = String(minutes).padStart(2, '0');
            document.getElementById('seconds').textContent = String(seconds).padStart(2, '0');

            if (distance < 0) {
                clearInterval(timer);
                document.querySelector('.flex.flex-col.items-center').textContent = "Voting has ended!";
            }
        }

        const timer = setInterval(updateCountdown, 1000);
        updateCountdown();


        document.addEventListener("DOMContentLoaded", () => {
            function refreshRemainingVotes() {
                fetch("get_remaining_votes.php")
                    .then(response => response.json())
                    .then(data => {
                        const remainingVotesElement = document.getElementById("remainingVotes");
                        if (remainingVotesElement) {
                            remainingVotesElement.textContent = data.remaining_votes;
                        }

                        const unvotedCategoriesElement = document.getElementById("unvotedCategories");
                        if (unvotedCategoriesElement) {
                            unvotedCategoriesElement.innerHTML = data.unvoted_categories.length
                                ? data.unvoted_categories.map(c => `<li>${c}</li>`).join("")
                                : "<li>All categories voted today ✅</li>";
                        }
                    })
                    .catch(error => console.error("Error refreshing votes:", error));
            }

            // Initial load
            refreshRemainingVotes();

            // Refresh every 15 seconds
            setInterval(refreshRemainingVotes, 15000);
        });
    </script>
</body>

</html>