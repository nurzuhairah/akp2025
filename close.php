<?php
// voting_closed.php
// You can include session check or navbar if needed
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voting Closed - Anugerah Karya Penyiaran 2025</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
    <style>
        body, html { height: 100%; margin: 0; padding: 0; background: black; display: flex; align-items: center; justify-content: center; }
        #bg-video { position: fixed; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; z-index: 0; }
        #bg-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.3); z-index: 5; }
        .message-container {
            position: relative;
            z-index: 10;
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 4rem;
            color: white;
            text-align: center;
            border: 1px solid rgba(255,255,255,0.1);
            max-width: 600px;
            margin: 1rem;
        }
        .message-container h1 {
            font-size: 3rem;
            color: #FACC15; /* yellow-400 */
            margin-bottom: 1rem;
        }
        .message-container p {
            font-size: 1.25rem;
            color: white;
        }
.btn-home {
    padding: 0.75rem 2rem;
    background-color: #991b1b; /* red-400 */
    color: white;
    border-radius: 0.5rem;
    font-weight: bold;
    text-decoration: none;
    transition: background 0.3s;
}

        .btn-home:hover {
            background-color: rgba(44, 8, 8, 1); /* red-500 */
        }
    </style>
</head>
<body>
    <!-- Optional: Background video -->
    <video autoplay muted loop id="bg-video">
        <source src="assets/background.mp4" type="video/mp4">
    </video>
    <div id="bg-overlay"></div>

<div class="message-container flex flex-col items-center gap-6">
    <h1>Voting is Closed</h1>
    <p>Thank you for tuning in! We appreciate your support and enthusiasm. Stay tuned for the winners announcement.</p>
    <a href="about.php" class="btn-home">About AKP2025</a>
</div>

    </div>

    <script>
        feather.replace();
    </script>
</body>
</html>
