<?php
require_once 'functions.php';

if (!isAuthenticated()) {
    redirectTo('entrance.php');
}

// Değişkenleri tanımla (header.php için gereklidir)
$page_title = "Alışkanlığa Adım Adım";
$container_class = "container-md";

// Verileri çek
$user_habits = getUserHabits();
$all_weeks_success_data = getAllWeeksSuccessData(); // Grafikler için

require 'header.php';
?>

        <h2 style="margin-top: 20px;">Yeni Alışkanlık Ekle</h2>
        <form method="POST" action="functions.php" class="add-habit-form">
            <input type="hidden" name="action" value="add_habit">
            <input type="hidden" name="redirect_to" value="habits.php">
            <input type="text" name="title" placeholder="Yeni alışkanlığın adı" required>
            <button type="submit" class="btn-primary-success">Alışkanlık Ekle</button>
        </form>

        <h2 style="margin-top: 20px;">Alışkanlık Sayaçları</h2>

        <div class="habit-grid">
            <?php if (empty($user_habits)): ?>
                <p style="grid-column: 1 / -1; color: #555;">Henüz hiç alışkanlık eklenmedi. Lütfen yukarıdaki formu kullanın.</p>
            <?php endif; ?>
            <?php foreach ($user_habits as $habit): ?>
                <div class="habit-box">
                    <div>
                        <form method="POST" action="functions.php" onsubmit="return confirm('Bu alışkanlık silinecek. Emin misiniz?');" style="display: inline;">
                            <input type="hidden" name="action" value="delete_habit">
                            <input type="hidden" name="habit_id" value="<?php echo $habit['id']; ?>">
                            <input type="hidden" name="redirect_to" value="habits.php">
                            <button type="submit" class="btn-delete" title="Alışkanlığı Sil">🗑️</button>
                        </form>

                        <h3><?php echo htmlspecialchars($habit['title']); ?></h3>
                        <div class="counter-display"><?php echo $habit['count'] ?? 0; ?></div>
                    </div>
                    
                    <div class="actions">
                        <form method="POST" action="functions.php" style="flex-grow: 3;">
                            <input type="hidden" name="action" value="increment_count">
                            <input type="hidden" name="habit_id" value="<?php echo $habit['id']; ?>">
                            <input type="hidden" name="redirect_to" value="habits.php">
                            <button type="submit" class="btn-success-lg">+ Yapıldı</button>
                        </form>
                        
                        <form method="POST" action="functions.php" style="flex-grow: 1;">
                            <input type="hidden" name="action" value="reset_count">
                            <input type="hidden" name="habit_id" value="<?php echo $habit['id']; ?>">
                            <input type="hidden" name="redirect_to" value="habits.php">
                            <button type="submit" class="btn-warning-sm">🔄</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
          