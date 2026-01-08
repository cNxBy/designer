<?php
require_once 'functions.php';

if (!isAuthenticated()) {
    redirectTo('entrance.php');
}

$search = $_GET['search'] ?? '';
$books = getBooks($search);

$page_title = "Kitaplığım";
require 'header.php';
?>

<div class="container container-md">
    <h2 style="margin-bottom: 20px;">📚 Kitap Kitaplığım</h2>

    <div class="success-box" style="background-color: #f8f9fa; border: 1px solid #ddd;">
        <h4 style="margin-top:0">Yeni Kitap Ekle</h4>
        <form method="POST" action="functions.php">
            <input type="hidden" name="action" value="add_book">
            <input type="hidden" name="redirect_to" value="books.php">
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                <input type="text" name="title" placeholder="Kitap Adı" required>
                <input type="text" name="author" placeholder="Yazar" required>
            </div>
            <input type="text" name="subject" placeholder="Konu (Roman, Bilim, Tarih vb.)">
            <button type="submit" class="btn-primary-success" style="width: 100%;">Kitaplığa Ekle</button>
        </form>
    </div>

    <div class="week-manager" style="margin: 20px 0;">
        <form method="GET" style="display: flex; gap: 10px; width: 100%;">
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                   placeholder="Kitap, yazar veya konuya göre ara..." style="margin-bottom: 0; flex-grow: 1;">
            <button type="submit" class="nav-link-info">Ara</button>
            <?php if(!empty($search)): ?>
                <a href="books.php" class="btn-delete-week" style="text-decoration: none; display: flex; align-items: center;">X</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="grid">
        <?php if (empty($books)): ?>
            <p style="text-align: center; grid-column: 1 / -1; color: #666; padding: 20px;">Henüz kitap eklenmemiş veya arama sonucu bulunamadı.</p>
        <?php else: ?>
            <?php foreach ($books as $book): 
                $status_color = $book['is_read'] ? '#28a745' : '#6c757d';
                $status_text = $book['is_read'] ? 'Okundu ✅' : 'Okunmadı 📖';
            ?>
                <div class="day-box" style="border-top: 5px solid <?php echo $status_color; ?>; min-height: auto; position: relative;">
                    <form method="POST" action="functions.php" onsubmit="return confirm('Silmek istediğine emin misin?');" 
                          style="position: absolute; right: 8px; top: 5px;">
                        <input type="hidden" name="action" value="delete_book">
                        <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                        <input type="hidden" name="redirect_to" value="books.php">
                        <button type="submit" class="btn-delete-inline" style="font-size: 1.2em;">&times;</button>
                    </form>
                    
                    <h3 style="margin-bottom: 5px;"><?php echo htmlspecialchars($book['title']); ?></h3>
                    <p style="margin: 2px 0;"><strong>Yazar:</strong> <?php echo htmlspecialchars($book['author']); ?></p>
                    <p style="margin: 2px 0; font-size: 0.9em; color: #555;"><strong>Konu:</strong> <?php echo htmlspecialchars($book['subject']); ?></p>
                    
                    <div style="margin-top: 15px;">
                        <form method="POST" action="functions.php">
                            <input type="hidden" name="action" value="toggle_book_status">
                            <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                            <input type="hidden" name="redirect_to" value="books.php">
                            <button type="submit" style="background-color: <?php echo $status_color; ?>; width: 100%; padding: 8px; border-radius: 4px; font-size: 0.85em;">
                                <?php echo $status_text; ?>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>