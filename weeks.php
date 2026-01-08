<?php

require_once 'functions.php';



if (!isAuthenticated()) {

    redirectTo('entrance.php');

}



// Verileri çekmeden önce mevcut haftayı tarih formatında (YYYY-MM-DD) belirle

$available_weeks = getAvailableWeeks();



// Eğer URL'de hafta yoksa, mevcut haftalar dizisinin sonuncusunu (en son eklenen) göster.

$default_week = !empty($available_weeks) ? end($available_weeks) : calculateNextWeekId([]);

$current_week_id = $_GET['week'] ?? $default_week;



// Eğer URL'den gelen hafta mevcut haftalar arasında DEĞİLSE, varsayılana geri dön.

if (!in_array($current_week_id, $available_weeks) && !empty($available_weeks)) {

    $current_week_id = end($available_weeks);

}



// Değişkenleri tanımla (header.php için gereklidir)

$page_title = formatWeekDisplay($current_week_id); // Haftanın tarih aralığını başlık yap

$container_class = "container-lg";



// Verileri çek

$user_plans_by_day = getUserPlansByDay($current_week_id); 

$success_data = getWeeklySuccessRate($current_week_id);

$all_weeks_success_data = getAllWeeksSuccessData(); 

$monthly_success_data = getMonthlySuccessData(); 



global $days; // functions.php'den günleri alır



require 'header.php';

?>

        

        <h2 style="margin-top: 10px;">Haftalık Başarı Durumu (<?php echo htmlspecialchars(formatWeekDisplay($current_week_id)); ?>)</h2>

        

        <div class="success-box">

            <div class="success-rate-display">

                <?php echo $success_data['rate']; ?>%

            </div>

            <p class="success-info">

                Tamamlanan görev sayısı: <b><?php echo $success_data['completed']; ?></b> / 

                Toplam görev sayısı: <b><?php echo $success_data['total']; ?></b>

            </p>

        </div>





        <h2 style="margin-top: 10px;">Hafta Yönetimi</h2>



        <div class="week-manager">

            

            <div style="flex-grow: 1;">

                <label for="week-select" style="font-weight: bold;">Gösterilen Hafta:</label>

                <select id="week-select" onchange="window.location.href='weeks.php?week=' + this.value" class="week-select-dropdown">

                    <?php foreach ($available_weeks as $week_id): ?>

                        <option value="<?php echo htmlspecialchars($week_id); ?>" <?php echo ($week_id === $current_week_id) ? 'selected' : ''; ?>>

                            <?php echo formatWeekDisplay($week_id); // Tarih formatında göster ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>



            <form method="POST" action="functions.php" style="margin: 0;">

                <input type="hidden" name="action" value="add_note">

                <input type="hidden" name="day_index" value="1"> 

                

                <?php 

                    // calculateNextWeekId fonksiyonu kullanılarak yeni hafta ID'si (Tarih) hesaplandı

                   $next_week_id = calculateNextWeekId(!empty($available_weeks) ? end($available_weeks) : null);

                ?>

                                <input type="hidden" name="content" value="."> 

                <input type="hidden" name="redirect_to" value="weeks.php?week=<?php echo urlencode($next_week_id); ?>">

                <input type="hidden" name="week_id" value="<?php echo htmlspecialchars($next_week_id); ?>">

                <button type="submit" class="btn-primary-success">+ Yeni Hafta Ekle</button>

            </form>



            <?php 

            // Kullanıcının silmemesi gereken ilk haftayı (varsayılan) korumak için kontrol

            $initial_week = calculateNextWeekId([]); 

            if ($current_week_id !== $initial_week): 

            ?>

                <form method="POST" action="functions.php" onsubmit="return confirm('<?php echo formatWeekDisplay($current_week_id); ?> ve içindeki tüm notlar silinecek. Emin misiniz?');" style="margin: 0;">

                    <input type="hidden" name="action" value="delete_week">

                    <input type="hidden" name="week_to_delete" value="<?php echo htmlspecialchars($current_week_id); ?>">

                    <input type="hidden" name="redirect_to" value="weeks.php">

                    <button type="submit" class="btn-delete-week">Bu Haftayı Sil</button>

                </form>

            <?php endif; ?>



        </div>

        

        <h2 style="margin-top: 30px;"><?php echo formatWeekDisplay($current_week_id); ?> Planı</h2>



        <div class="grid">

            <?php foreach ($days as $index => $day_name): ?>

                <div class="day-box">

                    <h3><?php echo $day_name; ?></h3>

                    

                    <div style="flex-grow: 1;">

                        <?php if (isset($user_plans_by_day[$index])): ?>

                            <?php foreach ($user_plans_by_day[$index] as $plan): 

                                $status_color = $plan['completed'] ? '#28a745' : '#007bff';

                                $status_icon = $plan['completed'] ? '✅' : '⬜';

                            ?>

                                                                <div class="note" style="border-left-color: <?php echo $status_color; ?>;">

                                    

                                                                        <form method="POST" style="margin: 0; margin-right: 5px; flex-shrink: 0;" action="functions.php">

                                        <input type="hidden" name="action" value="toggle_status">

                                        <input type="hidden" name="plan_id" value="<?php echo $plan['id']; ?>">

                                        <input type="hidden" name="redirect_to" value="weeks.php?week=<?php echo urlencode($current_week_id); ?>">

                                        <button type="submit" class="note-status-btn" title="Durumu Değiştir" style="color: <?php echo $status_color; ?>;">

                                            <?php echo $status_icon; ?>

                                        </button>

                                    </form>

                                    

                                                                        <form method="POST" action="functions.php" class="edit-form-inline">

                                        <input type="hidden" name="action" value="update_note">

                                        <input type="hidden" name="plan_id" value="<?php echo $plan['id']; ?>">

                                        <input type="hidden" name="redirect_to" value="weeks.php?week=<?php echo urlencode($current_week_id); ?>">

                                        

                                        <textarea name="content" rows="1" style="text-decoration: <?php echo $plan['completed'] ? 'line-through' : 'none'; ?>;"><?php echo htmlspecialchars($plan['content']); ?></textarea>

                                        

                                        <button type="submit" class="btn-update-inline"></button>

                                    </form>

                                    

                                                                        <form method="POST" style="margin: 0; flex-shrink: 0;" action="functions.php" onsubmit="return confirm('Bu not silinecek. Emin misiniz?');">

                                        <input type="hidden" name="action" value="delete_note">

                                        <input type="hidden" name="plan_id" value="<?php echo $plan['id']; ?>">

                                        <input type="hidden" name="redirect_to" value="weeks.php?week=<?php echo urlencode($current_week_id); ?>">

                                        <button type="submit" title="Sil" class="btn-delete-inline">X</button>

                                    </form>

                                </div>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <p class="empty-day-message">Boş</p>

                        <?php endif; ?>



                        <form method="POST" action="functions.php" class="management-edit-form" style="margin-top: 10px;">

                            <input type="hidden" name="action" value="add_note">

                            <input type="hidden" name="week_id" value="<?php echo htmlspecialchars($current_week_id); ?>">

                            <input type="hidden" name="day_index" value="<?php echo $index; ?>">

                            <input type="hidden" name="redirect_to" value="weeks.php?week=<?php echo urlencode($current_week_id); ?>">



                            <textarea name="content" rows="1" placeholder="Yeni görev ekle..." required></textarea>

                            

                            <button type="submit" class="btn-add-note">Ekle</button>

                        </form>

                    </div>

                    

                </div>

            <?php endforeach; ?>

        </div>