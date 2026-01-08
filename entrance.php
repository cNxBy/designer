<?php

require_once 'functions.php'; 



if (isAuthenticated()) {

    redirectTo('weeks.php');

}



// Mesajları çek

global $message, $message_type;

?>

<!DOCTYPE html>

<html lang="tr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Giriş ve Kayıt</title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

    <div class="container container-sm">

        <h1>Haftalık Planlama Sistemi</h1>



        <?php if ($message): ?>

            <div class="message <?php echo $message_type; ?>"><?php echo $message; ?></div>

        <?php endif; ?>

        

        <div class="auth-wrapper">

            <form id="auth-form" method="POST" action="functions.php">

                <h3 id="form-title">Giriş Yap</h3>

                <input type="hidden" name="action" id="action-input" value="login">

                <input type="hidden" name="redirect_to" id="redirect-input" value="weeks.php"> 

                

                <input type="text" name="username" placeholder="Kullanıcı Adı" required>

                <input type="password" name="password" placeholder="Şifre" required>

                

                <button type="submit" id="submit-button">Giriş Yap</button>

            </form>



            <p style="text-align: center; margin-top: 15px;">

                <span id="toggle-link" style="color: #007bff; cursor: pointer; text-decoration: underline;">

                    Hesabın yok mu? Kayıt Ol

                </span>

            </p>

        </div>



    </div>



   <script>
    const form = document.getElementById('auth-form');
    const actionInput = document.getElementById('action-input');
    const redirectInput = document.getElementById('redirect-input'); 
    const formTitle = document.getElementById('form-title');
    const submitButton = document.getElementById('submit-button');
    const toggleLink = document.getElementById('toggle-link');
    let isLogin = true;

    // Fonksiyon: Form durumunu Giriş/Kayıt olarak ayarlar
    function setFormMode(modeIsLogin) {
        isLogin = modeIsLogin;

        if (isLogin) {
            formTitle.textContent = "Giriş Yap";
            actionInput.value = "login";
            submitButton.textContent = "Giriş Yap";
            toggleLink.textContent = "Hesabın yok mu? Kayıt Ol";
            redirectInput.value = 'weeks.php'; 
        } else {
            formTitle.textContent = "Kayıt Ol";
            actionInput.value = "register";
            submitButton.textContent = "Kayıt Ol";
            toggleLink.textContent = "Hesabın var mı? Giriş Yap";
            redirectInput.value = 'entrance.php'; 
        }
    }

    // KRİTİK EKLENTİ: Hash kontrolü. Eğer URL'de #register varsa Kayıt moduna geç.
    if (window.location.hash === '#register') {
        setFormMode(false);
    }

    // Toggle linkine tıklandığında modu değiştir
    toggleLink.addEventListener('click', function() {
        setFormMode(!isLogin);
        // URL hash'ini de değiştir (sayfa yenilense bile kayıt modunda kalması için)
        window.location.hash = isLogin ? '' : '#register';
    });
</script>

</body>

</html>