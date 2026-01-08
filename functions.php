<?php
// ===========================================
// 1. YAPILANDIRMA VE VERİTABANI BAĞLANTISI (PDO/MySQL)
// ===========================================
// KRİTİK DÜZELTME: Oturumu Başlat - EN ÜSTTE OLMALI
session_start();

// Bağlantı dosyasını dahil et
require_once 'config.php';

// Dil ayarı (Türkçe tarihler için)
setlocale(LC_TIME, 'tr_TR.UTF-8', 'tr_TR', 'tr');

// Veritabanı Bağlantı (PDO) Fonksiyonu
function getDB() {
    global $pdo; 
    return $pdo; 
}

// Zaman Ayarları
date_default_timezone_set('Europe/Istanbul'); 
$current_date_tr = date('d F Y');
$current_time = date('H:i:s');
$current_day_number = date('N'); 

// Kullanıcı Arayüzü için Haftanın Günleri
$days = [
    1 => 'Pazartesi', 2 => 'Salı', 3 => 'Çarşamba', 4 => 'Perşembe',
    5 => 'Cuma', 6 => 'Cumartesi', 7 => 'Pazar'
];

// Mesaj sistemi
$message = $_SESSION['message'] ?? '';
$message_type = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message']);
unset($_SESSION['message_type']);

// Global helper fonksiyonlar
function redirectTo($url) {
    header("Location: " . $url);
    exit;
}

function setMessage($msg, $type = 'success') {
    $_SESSION['message'] = $msg;
    $_SESSION['message_type'] = $type;
}

function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

function isAuthenticated() {
    return isset($_SESSION['user_id']);
}

function logout() {
    session_unset();
    session_destroy();
    setMessage("Başarıyla çıkış yapıldı.", 'success');
}

function deleteAccount() {
    $db = getDB();
    $user_id = getUserId();
    
    if (!$user_id) {
        setMessage("Silinecek bir oturum bulunamadı.", 'error');
        return false;
    }

    try {
        $db->beginTransaction();

        $stmt_plans = $db->prepare("DELETE FROM plans WHERE user_id = ?");
        $stmt_plans->execute([$user_id]);

        $stmt_weeks = $db->prepare("DELETE FROM weeks WHERE user_id = ?");
        $stmt_weeks->execute([$user_id]);

        $stmt_habits = $db->prepare("DELETE FROM habits WHERE user_id = ?");
        $stmt_habits->execute([$user_id]);

        $stmt_user = $db->prepare("DELETE FROM users WHERE id = ?");
        $stmt_user->execute([$user_id]);

        $db->commit();

        session_destroy();
        setMessage("Hesabınız ve tüm verileriniz kalıcı olarak silinmiştir.", 'success');
        return true;

    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        setMessage("Hesap silme işlemi sırasında kritik bir hata oluştu.", 'error');
        return false;
    }
}

function registerWeek($week_id) {
    $db = getDB();
    $user_id = getUserId();
    if (!$user_id) return false;

    $stmt = $db->prepare("INSERT IGNORE INTO weeks (week_id, user_id) VALUES (?, ?)");
    return $stmt->execute([$week_id, $user_id]);
}


// TARIH YÖNETİM FONKSİYONLARI
function formatWeekDisplay($week_start_date) {
    $start = new DateTime($week_start_date);
    $end   = (clone $start)->modify('+6 days');

    $months = [
        1 => 'Ocak', 2 => 'Şubat', 3 => 'Mart', 4 => 'Nisan',
        5 => 'Mayıs', 6 => 'Haziran', 7 => 'Temmuz', 8 => 'Ağustos',
        9 => 'Eylül', 10 => 'Ekim', 11 => 'Kasım', 12 => 'Aralık'
    ];

    $start_str = $start->format('d') . ' ' . $months[(int)$start->format('m')];
    $end_str   = $end->format('d') . ' ' . $months[(int)$end->format('m')];

    return $start_str . ' - ' . $end_str . ' ' . $end->format('Y');
}
function calculateNextWeekId($current_week_id = null) {

    // Eğer hiç hafta yoksa → bu haftanın pazartesini al
    if (empty($current_week_id)) {
        $date = new DateTime();
        $date->modify('monday this week');
        return $date->format('Y-m-d');
    }

    // Mevcut haftanın +7 günü
    $date = new DateTime($current_week_id);
    $date->modify('+7 days');

    return $date->format('Y-m-d');
}

// =================================================================
// 2. KİMLİK DOĞRULAMA (AUTH) VE KONTROLCÜ (CONTROLLER)
// =================================================================

function register($username, $password) {
    $db = getDB();
    
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        setMessage("Kullanıcı adı zaten mevcut.", 'error');
        return false;
    }
    
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO users (username, password_hash) VALUES (?, ?)");
    if ($stmt->execute([$username, $hash])) {
        
        $new_user_id = $db->lastInsertId(); 
        
        $first_week_id = (date('N') == 1) ? date('Y-m-d') : date('Y-m-d', strtotime('last Monday'));

        registerWeek($first_week_id); 

        $stmt_plan = $db->prepare("INSERT INTO plans (user_id, day_index, content, week_id, completed, created_at) VALUES (?, 1, 'Haftaya başlangıç planı.', ?, 0, NOW())");
        $stmt_plan->execute([$new_user_id, $first_week_id]);
        
        setMessage("Kayıt başarılı! Şimdi giriş yapabilirsiniz.", 'success');
        return true;
    }
    return false;
}

function login($username, $password) {
    $db = getDB();
    $stmt = $db->prepare("SELECT id, password_hash FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user) {
        return "not_found"; 
    }

    if (password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $username;
        setMessage("Giriş başarılı!", 'success');
        return true;
    }
    
    return "password_error"; 
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $redirect_to = $_POST['redirect_to'] ?? 'weeks.php'; 

    switch ($action) {
        case 'register':
            register($_POST['username'] ?? '', $_POST['password'] ?? '');
            break;
        case 'login':
            $login_result = login($_POST['username'] ?? '', $_POST['password'] ?? '');
            $attempted_username = $_POST['username'] ?? '';
            
            if ($login_result === true) {
                redirectTo($redirect_to);
            } elseif ($login_result === "not_found") {
                setMessage("'" . htmlspecialchars($attempted_username) . "' adlı kullanıcı bulunamadı. Lütfen kayıt olun.", 'error');
                redirectTo('entrance.php#register'); 
            } else {
                setMessage("Kullanıcı adı veya şifre hatalı.", 'error');
                redirectTo('entrance.php');
            }
            break;
        case 'add_note':
            addNote($_POST['week_id'] ?? 'Week_1', $_POST['day_index'] ?? 1, $_POST['content'] ?? '');
            break;
        case 'update_note':
            updateNote($_POST['plan_id'] ?? '', $_POST['content'] ?? '');
            break;
        case 'toggle_status':
            toggleStatus($_POST['plan_id'] ?? '');
            break;
        case 'delete_note':
            deleteNote($_POST['plan_id'] ?? '');
            break;
        case 'delete_week':
            deleteWeek($_POST['week_to_delete'] ?? '');
            break;
        case 'add_habit':
            addHabit($_POST['title'] ?? '');
            break;
        case 'increment_count':
            updateHabitCount($_POST['habit_id'] ?? '', 'increment');
            break;
        case 'reset_count':
            updateHabitCount($_POST['habit_id'] ?? '', 'reset');
            break;
        case 'delete_habit':
            deleteHabit($_POST['habit_id'] ?? '');
            break;
        case 'delete_account': 
            deleteAccount();
            redirectTo('entrance.php'); 
            break;
        case 'add_book':
            addBook($_POST['title'] ?? '', $_POST['author'] ?? '', $_POST['subject'] ?? '');
            break;
        case 'delete_book':
            deleteBook($_POST['book_id'] ?? '');
            break;
            case 'toggle_book_status':
    toggleBookStatus($_POST['book_id'] ?? '');
    break;
        default:
            setMessage("Geçersiz eylem.", 'error');
    }
    
    redirectTo($redirect_to);
}

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    logout();
    redirectTo('entrance.php');
}

// =================================================================
// 3. PLAN YÖNETİMİ (CRUD) VE VERİ ÇEKME FONKSİYONLARI (MySQL)
// =================================================================

function addNote($week_id, $day_index, $content) {
    $db = getDB();
    $user_id = getUserId();
    
    if (empty($content) || !$user_id) {
        setMessage("Plan içeriği boş olamaz.", 'error');
        return;
    }
    
    registerWeek($week_id);

    $stmt = $db->prepare("INSERT INTO plans (user_id, day_index, content, week_id, completed, created_at) VALUES (?, ?, ?, ?, 0, NOW())");
    $stmt->execute([$user_id, $day_index, $content, $week_id]);
    setMessage("Plan başarıyla eklendi.", 'success');
}

function toggleStatus($plan_id) {
    $db = getDB();
    $user_id = getUserId();
    
    $stmt = $db->prepare("UPDATE plans SET completed = NOT completed WHERE id = ? AND user_id = ?");
    $stmt->execute([$plan_id, $user_id]);
    setMessage("Plan durumu güncellendi.", 'success');
}

function updateNote($plan_id, $content) {
    $db = getDB();
    $user_id = getUserId();
    
    $stmt = $db->prepare("UPDATE plans SET content = ? WHERE id = ? AND user_id = ?");
    $stmt->execute([$content, $plan_id, $user_id]);
    setMessage("Plan içeriği güncellendi.", 'success');
}

function deleteNote($plan_id) {
    $db = getDB();
    $user_id = getUserId();
    
    $stmt = $db->prepare("DELETE FROM plans WHERE id = ? AND user_id = ?");
    $stmt->execute([$plan_id, $user_id]);
    setMessage("Plan silindi.", 'success');
}

function deleteWeek($week_id) {
    $db = getDB();
    $user_id = getUserId();
    
    $stmt = $db->prepare("DELETE FROM plans WHERE week_id = ? AND user_id = ?");
    $stmt->execute([$week_id, $user_id]);

    $stmt_weeks = $db->prepare("DELETE FROM weeks WHERE week_id = ? AND user_id = ?");
    $stmt_weeks->execute([$week_id, $user_id]);
    
    setMessage("Hafta ve ona ait tüm planlar başarıyla silindi.", 'success');
}

function getAvailableWeeks() {
    $db = getDB();
    $user_id = getUserId();
    
    $today_start_date = (date('N') == 1) ? date('Y-m-d') : date('Y-m-d', strtotime('last Monday'));

    if (!$user_id) {
        return [$today_start_date];
    }
    
    $stmt = $db->prepare("SELECT week_id FROM weeks WHERE user_id = ? ORDER BY week_id ASC");
    $stmt->execute([$user_id]);
    $results = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array($today_start_date, $results)) {
        array_push($results, $today_start_date);
    }

    sort($results);
    
    return $results;
}


function getUserPlansByDay($week_id) {
    global $days;
    $db = getDB();
    $user_id = getUserId();
    $user_plans_by_day = [];

    if (!$user_id) return $user_plans_by_day;
    
    $stmt = $db->prepare("SELECT * FROM plans WHERE user_id = ? AND week_id = ? ORDER BY day_index ASC, created_at ASC");
    $stmt->execute([$user_id, $week_id]);
    $all_plans = $stmt->fetchAll();

    foreach ($all_plans as $plan) {
        if (isset($days[$plan['day_index']])) {
            $user_plans_by_day[$plan['day_index']][] = $plan;
        }
    }
    return $user_plans_by_day;
}

function getWeeklySuccessRate($week_id) {
    $db = getDB();
    $user_id = getUserId();
    
    if (!$user_id) return ['total' => 0, 'completed' => 0, 'rate' => 0];

    $stmt = $db->prepare("SELECT COUNT(*) AS total, SUM(completed) AS completed FROM plans WHERE user_id = ? AND week_id = ?");
    $stmt->execute([$user_id, $week_id]);
    $data = $stmt->fetch();
    
    $total_tasks = (int)$data['total'];
    $completed_tasks = (int)$data['completed'];
    $rate = $total_tasks > 0 ? round(($completed_tasks / $total_tasks) * 100) : 0;

    return ['total' => $total_tasks, 'completed' => $completed_tasks, 'rate' => $rate];
}

// -------------------------------------------------------------
// GRAFİK VERİSİ FONKSİYONLARI
// -------------------------------------------------------------
 function getAllWeeksSuccessData() {
    $available_weeks = getAvailableWeeks();
    $chart_data = ['labels' => [], 'data' => []];

    foreach ($available_weeks as $week_id) {
        $week_data = getWeeklySuccessRate($week_id);

        // Haftayı HER ZAMAN ekle (plan yoksa %0)
        $chart_data['labels'][] = formatWeekDisplay($week_id);
        $chart_data['data'][] = (int)$week_data['rate'];
    }

    return $chart_data;
}

function getMonthlySuccessData() {
    $db = getDB();
    $user_id = getUserId();

    // ✅ En başta tanımla (best practice)
    $chart_data = ['labels' => [], 'data' => []];

    if (!$user_id) {
        return $chart_data;
    }

    $stmt = $db->prepare("
        SELECT 
            DATE_FORMAT(week_id, '%Y-%m') AS month_key, 
            (SUM(completed) / COUNT(*)) * 100 AS average_rate
        FROM plans
        WHERE user_id = ?
        GROUP BY month_key
        ORDER BY month_key ASC
    ");
    $stmt->execute([$user_id]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Hiç veri yoksa mevcut ayı %0 göster
    if (empty($results)) {
        $chart_data['labels'][] = date('m/Y');
        $chart_data['data'][] = 0;
        return $chart_data;
    }

    foreach ($results as $row) {
        $date = new DateTime($row['month_key'] . '-01');
        $chart_data['labels'][] = $date->format('m/Y');
        $chart_data['data'][] = round($row['average_rate']);
    }

    return $chart_data;
}

// ALIŞKANLIK YÖNETİMİ (MySQL) - (Diğer fonksiyonlar aynı bırakıldı)
function addHabit($title) {
    $db = getDB();
    $user_id = getUserId();
    if (!$user_id) return;

    $stmt = $db->prepare("INSERT INTO habits (user_id, title, count, created_at) VALUES (?, ?, 0, NOW())");
    $stmt->execute([$user_id, $title]);
    setMessage("Alışkanlık başarıyla eklendi.", 'success');
}

function updateHabitCount($habit_id, $action = 'increment') {
    $db = getDB();
    $user_id = getUserId();

    if ($action === 'increment') {
        $stmt = $db->prepare("UPDATE habits SET count = count + 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$habit_id, $user_id]);
        setMessage("Sayaç artırıldı!", 'success');
    } elseif ($action === 'reset') {
        $stmt = $db->prepare("UPDATE habits SET count = 0 WHERE id = ? AND user_id = ?");
        $stmt->execute([$habit_id, $user_id]);
        setMessage("Sayaç sıfırlandı.", 'success');
    }
}

function deleteHabit($habit_id) {
    $db = getDB();
    $user_id = getUserId();
    
    $stmt = $db->prepare("DELETE FROM habits WHERE id = ? AND user_id = ?");
    $stmt->execute([$habit_id, $user_id]);
    setMessage("Alışkanlık silindi.", 'success');
}

function getUserHabits() {
    $db = getDB();
    $user_id = getUserId();
    
    if (!$user_id) return [];
    
    $stmt = $db->prepare("SELECT * FROM habits WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    
    return $stmt->fetchAll();
}
// Kitap Ekleme Fonksiyonu
function addBook($title, $author, $subject) {
    $db = getDB();
    $user_id = getUserId();
    if (!$user_id || empty($title)) return false;

    $stmt = $db->prepare("INSERT INTO books (user_id, title, author, subject) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$user_id, $title, $author, $subject])) {
        setMessage("Kitap başarıyla eklendi.", 'success');
        return true;
    }
    return false;
}

// Kitap Listeleme ve Arama Fonksiyonu
function getBooks($search = '') {
    $db = getDB();
    $user_id = getUserId();
    if (!$user_id) return [];

    $query = "SELECT * FROM books WHERE user_id = ?";
    $params = [$user_id];

    if (!empty($search)) {
        $query .= " AND (title LIKE ? OR author LIKE ? OR subject LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }

    $query .= " ORDER BY created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Kitap Silme Fonksiyonu
function deleteBook($book_id) {
    $db = getDB();
    $user_id = getUserId();
    $stmt = $db->prepare("DELETE FROM books WHERE id = ? AND user_id = ?");
    $stmt->execute([$book_id, $user_id]);
    setMessage("Kitap silindi.", 'success');
}
function toggleBookStatus($book_id) {
    $db = getDB();
    $user_id = getUserId();
    
    // Mevcut durumu tersine çevir (0 ise 1, 1 ise 0 yap)
    $stmt = $db->prepare("UPDATE books SET is_read = NOT is_read WHERE id = ? AND user_id = ?");
    $stmt->execute([$book_id, $user_id]);
    setMessage("Kitap durumu güncellendi.", 'success');
}