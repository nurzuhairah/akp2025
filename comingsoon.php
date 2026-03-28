<?php
// comingsoon.php
date_default_timezone_set('Asia/Brunei'); // Ensure Brunei time

$start_time = strtotime('2025-11-03 10:00:00'); // Voting start
$now = time();

// Redirect to voting page if start time has passed
if ($now >= $start_time) {
    header('Location: categories.php');
    exit;
}

// Calculate countdown in seconds
$time_left = $start_time - $now;
$days = floor($time_left / (24 * 60 * 60));
$hours = floor(($time_left % (24 * 60 * 60)) / 3600);
$minutes = floor(($time_left % 3600) / 60);
$seconds = $time_left % 60;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voting Coming Soon - Anugerah Karya Penyiaran 2025</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
    <style>
        body, html {
            height: 100%;
            margin: 0;
            padding: 0;
            background: black;
            display: flex;
            justify-content: center;
            align-items: center;
            font-family: sans-serif;
        }
        #bg-video {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            object-fit: cover;
            z-index: 0;
        }
        #bg-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.4);
            z-index: 5;
        }
        .coming-container {
            position: relative;
            z-index: 10;
            text-align: center;
            color: white;
            padding: 3rem;
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,0.1);
            max-width: 600px;
        }
        .coming-container h1 {
            font-size: 2.5rem;
            color: #FACC15; /* yellow */
            margin-bottom: 1rem;
        }
        .countdown {
            font-size: 1.25rem;
            margin-top: 1rem;
            color: #FFD700;
        }
    </style>
</head>
<body>
    <video autoplay muted loop id="bg-video">
        <source src="assets/background.mp4" type="video/mp4">
    </video>
    <div id="bg-overlay"></div>

    <div class="coming-container">
        <h1>Voting Coming Soon!</h1>
        <p>Voting for Anugerah Karya Penyiaran 2025 will start on</p>
        <p class="font-bold text-yellow-400">3rd November 2025 at 10:00 AM (BNT)</p>
        <div class="countdown" id="countdown">
            <?php echo "$days days $hours hours $minutes minutes $seconds seconds"; ?>
        </div>
    </div>

    <script>
        // Countdown timer update every second
        const countdownEl = document.getElementById('countdown');
        const votingStart = new Date("2025-11-03T22:00:00+08:00").getTime();

        function updateCountdown() {
            const now = new Date().getTime();
            const distance = votingStart - now;

            if (distance <= 0) {
                window.location.href = 'categories.php';
                return;
            }

            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);

            countdownEl.innerHTML = `${days} days ${hours}h ${minutes}m ${seconds}s`;
        }

        setInterval(updateCountdown, 1000);
        updateCountdown();

        feather.replace();
    </script>
</body>
</html>
