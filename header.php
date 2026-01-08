<?php
// Bu dosya, tüm sayfalarda (1.php hariç) ortak olan HTML başlığını, menüyü ve mesaj alanını içerir.

// Not: $current_week_id değişkeni bu dosyanın çağrıldığı sayfada tanımlanmalıdır.
$current_week_id = $current_week_id ?? 'Week_1';
$base_week_query = '?week=' . urlencode($current_week_id);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? "Haftalık Plan Uygulaması"; ?></title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container <?php echo $container_class ?? 'container-lg'; ?>">
        
        <?php global $message, $message_type; if ($message): ?>
            <div class="message <?php echo $message_type; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <h1 class="page-title"><?php echo $page_title ?? "Uygulama"; ?></h1>
        
        <button class="menu-toggle" id="menuToggle">☰</button>

        <div class="mobile-menu-box" id="mobileMenuBox">
            
            <p class="menu-header-info">
                🗓️ *<?php echo date('d F Y'); ?>* | ⏰ *<?php echo date('H:i'); ?>*<br>
                Hoş geldiniz, *<?php echo htmlspecialchars($_SESSION['username'] ?? 'Misafir'); ?>*
            </p>

            <div class="nav-menu">
    <a href="weeks.php<?php echo $base_week_query; ?>" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) === 'weeks.php') ? 'active' : ''; ?>">Haftalık Plan</a>
    <a href="arrangement.php<?php echo $base_week_query; ?>" class="nav-link <?php echo (basename($_SERVER['PHP_SELF']) === 'arrangement.php') ? 'active' : ''; ?>">Plan Yönetimi</a>
    <a href="habits.php" class="nav-link nav-link-success <?php echo (basename($_SERVER['PHP_SELF']) === 'habits.php') ? 'active' : ''; ?>">Alışkanlık Takibi</a>
    <a href="books.php" class="nav-link nav-link-book <?php echo (basename($_SERVER['PHP_SELF']) === 'books.php') ? 'active' : ''; ?>">📚 Kitaplarım</a>
    <a href="statistics.php" class="nav-link nav-link-info <?php echo (basename($_SERVER['PHP_SELF']) === 'statistics.php') ? 'active' : ''; ?>">📊 Raporlama & Analiz</a>
</div>

            <div class="account-actions-menu">
                <a href="functions.php?action=logout" class="logout-link menu-action-link">Çıkış Yap</a>
                
                <form method="POST" action="functions.php" onsubmit="return confirm('Tüm hesap verileriniz kalıcı olarak silinecek. Emin misiniz?');" style="display: inline;">
                    <input type="hidden" name="action" value="delete_account">
                    <button type="submit" class="menu-action-link delete-account-btn">Hesabımı Sil</button>
                </form>
            </div>
        </div>

        <script>
            // JavaScript ile menü açma/kapama mantığı
            document.getElementById('menuToggle').addEventListener('click', function() {
                var menu = document.getElementById('mobileMenuBox');
                menu.classList.toggle('is-open'); 
            });
        </script>
        
        <h1 style="border-bottom: 1px solid #ccc; padding-bottom: 10px; margin-top: 0; visibility: hidden; height: 0;"></h1>