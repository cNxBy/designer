<?php
require_once 'functions.php';

if (!isAuthenticated()) {
    redirectTo('entrance.php');
}

// Değişkenleri tanımla (header.php için gereklidir)
$current_week_id = $_GET['week'] ?? 'Week_1';
$page_title = "Plan Yönetim Paneli";
$container_class = "container-lg";

// Verileri çek
$available_weeks = getAvailableWeeks();
$user_plans_by_day = getUserPlansByDay($current_week_id); 
global $days;

require 'header.php';
?>

        <h2 style="margin-top: 10px;">Hafta Yönetimi</h2>

        <div class="week-manager">

            <div style="flex-grow: 1;">
                <label for="week-select" style="font-weight: bold;">Gösterilen Hafta:</label>
                <select id="week-select" onchange="window.location.href='arrangement.php?week=' + this.value" class="week-select-dropdown">
                    <?php foreach ($available_weeks as $week): ?>
                        <option value="<?php echo htmlspecialchars($week); ?>" <?php echo ($week === $current_week_id) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($week); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <form method="POST" action="functions.php" style="margin: 0;">
                <input type="hidden" name="action" value="add_note">
                <input type="hidden" name="day_index" value="1"> 
                
                <?php 
                    $next_week_num = 1;
                    foreach($available_weeks as $w) {
                        $num = (int) str_replace('Week_', '', $w);
                        if ($num >= $next_week_num) $next_week_num = $num + 1;
                    }
                    $next_week_id = 'Week_' . $next_week_num;
                ?>
                
                <input type="hidden" name="content" value=""> 
                <input type="hidden" name="redirect_to" value="arrangement.php?week=<?php echo urlencode($next_week_id); ?>">
                <input type="hidden" name="week_id" value="<?php echo htmlspecialchars($next_week_id); ?>">
                <button type="submit" class="btn-primary-success">+ Yeni Hafta Ekle</button>
            </form>

            <?php if ($current_week_id !== 'Week_1'): ?>
                <form method="POST" action="functions.php" onsubmit="return confirm('<?php echo htmlspecialchars($current_week_id); ?> ve içindeki tüm notlar silinecek. Emin misiniz?');" style="margin: 0;">
                    <input type="hidden" name="action" value="delete_week">
                    <input type="hidden" name="week_to_delete" value="<?php echo htmlspecialchars($current_week_id); ?>">
                    <input type="hidden" name="redirect_to" value="arrangement.php?week=Week_1">
                    <button type="submit" class="btn-delete-week">Bu Haftayı Sil</button>
                </form>
            <?php endif; ?>
        </div>

        <h2 style="margin-top: 30px;"><?php echo htmlspecialchars($current_week_id); ?> Görev Ekleme/Düzenleme</h2>
        
        <table class="management-table">
            <thead>
                <tr>
                    <th style="width: 20%;">Gün</th>
                    <th style="width: 70%;">Yeni Not Ekle</th>
                    <th style="width: 10%;">Eylem</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($days as $index => $day_name): ?>
                    <tr>
                        <td><?php echo $day_name; ?></td>
                        <td>
                            <form method="POST" action="functions.php" class="management-edit-form">
                                <input type="hidden" name="action" value="add_note">
                                <input type="hidden" name="week_id" value="<?php echo htmlspecialchars($current_week_id); ?>">
                                <input type="hidden" name="day_index" value="<?php echo $index; ?>">
                                <input type="hidden" name="redirect_to" value="arrangement.php?week=<?php echo urlencode($current_week_id); ?>">

                                <textarea name="content" rows="1" placeholder="<?php echo $day_name; ?> için yeni plan..." required></textarea>
                                
                                <button type="submit" class="btn-add-note">Ekle</button>
                            </form>
                        </td>
                        <td>
                            <?php if (isset($user_plans_by_day[$index])): ?>
                                <p style="font-size: 0.8em; color: #555;"><?php echo count($user_plans_by_day[$index]); ?> görev var</p>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
