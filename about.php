<?php
require_once 'db.php';

$database = new Database();
$db = $database->getConnection();

$query = "SELECT content FROM about_content WHERE id = 1";
$stmt = $db->prepare($query);
$stmt->execute();
$about = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About - Anugerah Karya Penyiaran 2025</title>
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
            min-height: 100vh;
        }

        .about-content {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 3rem;
            color: white;
            max-width: 800px;
            margin: 0 auto;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
    </style>
</head>

<body>
    <custom-navbar></custom-navbar>

    <video autoplay muted loop id="bg-video">
        <source src="assets/background.mp4" type="video/mp4">
    </video>
    <div id="bg-overlay"></div>



    <div id="app" class="container mx-auto px-4 py-8">

        <div class="about-content space-y-8">

            <!-- Image -->
            <div class="flex justify-center">
                <img src="assets/akp-logo.png" alt="Anugerah 2025" class=" rounded-lg max-w-full shadow-lg">
            </div>
            <h1 class="text-4xl font-bold text-yellow-100 mb-8 text-center">Tentang Anugerah Karya Penyiaran 2025</h1>

            <div class="prose prose-invert max-w-none space-y-4">
                <?php echo $about['content'] ?? ''; ?>

                <!-- Dummy Description -->
                <p class="text-center">
 Anugerah Karya Penyiaran 2025 meraikan kecemerlangan dalam penyiaran, menghargai persembahan, kandungan kreatif, dan inovasi yang paling
    cemerlang dalam industri. Sertai kami untuk malam yang penuh hiburan, anugerah, dan inspirasi!
</p>
                


<!-- Event Time & Date Container -->
<div class="bg-white/10 border border-white/20 rounded-xl p-6 text-center space-y-2 mt-6">
    <h2 class="text-2xl font-semibold text-yellow-200">Tarikh & Masa Acara</h2>
    <p class="text-white/80 text-lg">Tarikh dan masa akan diumumkan kemudian</p>
    <p class="text-white/80 text-sm">Tempat akan diberitahu kemudian</p>
</div>

<!-- Note about checking official media -->
<p class="text-center mt-4 text-white/80">
    Sila ikuti media rasmi kami (laman web dan Instagram) untuk makluman lanjut mengenai tarikh, masa, dan lokasi sebenar Anugerah.
</p>

                

                <!-- Links -->
                <div class="flex justify-center space-x-6 mt-4">
                    <a href="https://www.rtb.gov.bn" target="_blank"
                        class="text-yellow-300 hover:text-yellow-500 underline">RTB Official Website</a>
                    <a href="https://www.instagram.com/rtb.bn" target="_blank"
                        class="text-pink-400 hover:text-pink-600 underline">RTB Official Instagram</a>
                </div>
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