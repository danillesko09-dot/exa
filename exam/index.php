<?php
session_start();

$link = mysqli_connect("localhost", "root", "", "passenger_rf");
if (!$link) die("Ошибка БД");

$page = $_GET['page'] ?? 'main';

// регистрация
if ($page == 'register' && isset($_POST['register'])) {
    $login = $_POST['login'];
    $pass = md5($_POST['password']);
    if (strlen($_POST['login']) < 6) $error = "Логин >= 6 символов";
    elseif (strlen($_POST['password']) < 8) $error = "Пароль >= 8 символов";
    else {
        $check = mysqli_query($link, "SELECT id FROM users WHERE login='$login'");
        if (mysqli_num_rows($check) > 0) $error = "Логин занят";
        else {
            mysqli_query($link, "INSERT INTO users (login, password, full_name, birth_date, phone, email) 
                                 VALUES ('$login', '$pass', '{$_POST['full_name']}', '{$_POST['birth_date']}', 
                                         '{$_POST['phone']}', '{$_POST['email']}')");
            header("Location: index.php?page=login&ok=1");
            exit;
        }
    }
}

// вход
if ($page == 'login' && isset($_POST['login_btn'])) {
    $res = mysqli_query($link, "SELECT * FROM users WHERE login='{$_POST['login']}' AND password=md5('{$_POST['password']}')");
    $user = mysqli_fetch_assoc($res);
    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['is_admin'] = $user['is_admin'];
        $_SESSION['name'] = $user['full_name'];
        header("Location: index.php?page=" . ($user['is_admin'] ? 'admin' : 'cabinet'));
        exit;
    } else $error = "Неверный логин или пароль";
}

// новая заявка
if ($page == 'new_app' && isset($_POST['create_app'])) {
    mysqli_query($link, "INSERT INTO applications (user_id, transport_type, start_date, payment_method) 
                         VALUES ('{$_SESSION['user_id']}', '{$_POST['transport']}', '{$_POST['start_date']}', '{$_POST['payment']}')");
    header("Location: index.php?page=cabinet&ok=1");
    exit;
}

// отзыв
if ($page == 'cabinet' && isset($_POST['review_btn'])) {
    mysqli_query($link, "INSERT INTO reviews (user_id, review_text) VALUES ('{$_SESSION['user_id']}', '{$_POST['review_text']}')");
    header("Location: index.php?page=cabinet&ok=2");
    exit;
}

// смена статуса
if ($page == 'admin' && isset($_GET['set_status'])) {
    mysqli_query($link, "UPDATE applications SET status='{$_GET['set_status']}' WHERE id='{$_GET['app_id']}'");
    header("Location: index.php?page=admin");
    exit;
}

// доступ к админке
if ($page == 'admin' && (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1)) {
    die("Доступ запрещен");
}

// выход
if ($page == 'logout') { session_destroy(); header("Location: index.php"); exit; }
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Пассажирам.РФ</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="wrap">

<div class="header">
    <div class="logo-block">
        <img src="img/logo.jpg" alt="Логотип"> <!-- КАРТИНКА: логотип -->
        <h1>Пассажирам.РФ</h1>
    </div>
    <div class="nav">
        <?php if (isset($_SESSION['user_id'])): ?>
            <span>👋 <?= $_SESSION['name'] ?></span>
            <a href="?page=main">Главная</a>
            <a href="?page=cabinet">Кабинет</a>
            <?php if ($_SESSION['is_admin'] == 1): ?>
                <a href="?page=admin" class="btn btn-warning">Админка</a>
            <?php endif; ?>
            <a href="?page=logout" class="btn btn-danger">Выйти</a>
        <?php else: ?>
            <a href="?page=main">Главная</a>
            <a href="?page=login">Вход</a>
            <a href="?page=register" class="btn">Регистрация</a>
        <?php endif; ?>
    </div>
</div>

<?php
// главная
if ($page == 'main'): ?>
    <div style="text-align: center; margin-bottom: 30px;">
        <h2 style="font-size: 28px; font-weight: 800;">Начни обучение уже сегодня</h2>
        <p style="color: #64748b; font-size: 18px;">Выбери свой вид транспорта</p>
    </div>

    <div class="slider-container">
        <div class="slider-track" id="sliderTrack">
            <div class="slide" style="background-image: url('img/1.png');"> <!-- КАРТИНКА: слайд 1 -->
                <span>🚍 Автобус</span>
            </div>
            <div class="slide" style="background-image: url('img/2.png');"> <!-- КАРТИНКА: слайд 2 -->
                <span>⚡ Электробус</span>
            </div>
            <div class="slide" style="background-image: url('img/3.png');"> <!-- КАРТИНКА: слайд 3 -->
                <span>🚊 Трамвай</span>
            </div>
        </div>
    </div>

    <div class="card-grid">
        <div class="card-item">
            <img src="img/1.png" alt="Автобус" class="card-icon"> <!-- КАРТИНКА: иконка автобус -->
            <h3>Автобус</h3>
            <p style="color: #64748b; font-size: 14px;">Категория D</p>
        </div>
        <div class="card-item">
            <img src="img/2.png" alt="Электробус" class="card-icon"> <!-- КАРТИНКА: иконка электробус -->
            <h3>Электробус</h3>
            <p style="color: #64748b; font-size: 14px;">Экологичный</p>
        </div>
        <div class="card-item">
            <img src="img/3.png" alt="Трамвай" class="card-icon"> <!-- КАРТИНКА: иконка трамвай -->
            <h3>Трамвай</h3>
            <p style="color: #64748b; font-size: 14px;">Городской</p>
        </div>
    </div>

    <div style="text-align: center; margin-top: 10px;">
        <?php if (!isset($_SESSION['user_id'])): ?>
            <a href="?page=register" class="btn" style="padding: 14px 50px; font-size: 16px;">Присоединиться →</a>
        <?php else: ?>
            <a href="?page=new_app" class="btn" style="padding: 14px 50px; font-size: 16px;">+ Создать заявку</a>
        <?php endif; ?>
    </div>

<?php
// регистрация
elseif ($page == 'register'): ?>
    <h2>Регистрация</h2>
    <?php if (isset($error)) echo "<div class='error'>$error</div>"; ?>
    <form method="POST">
        <div class="form-group"><label>Логин (мин 6)</label><input type="text" name="login" minlength="6" required></div>
        <div class="form-group"><label>Пароль (мин 8)</label><input type="password" name="password" minlength="8" required></div>
        <div class="form-group"><label>ФИО</label><input type="text" name="full_name" required></div>
        <div class="form-group"><label>Дата рождения</label><input type="date" name="birth_date" required></div>
        <div class="form-group"><label>Телефон</label><input type="tel" name="phone" required></div>
        <div class="form-group"><label>E-mail</label><input type="email" name="email" required></div>
        <button type="submit" name="register" class="btn">Зарегистрироваться</button>
    </form>
    <p><a href="?page=login">Уже есть аккаунт? Войти</a></p>

<?php
// вход
elseif ($page == 'login'): ?>
    <h2>Вход</h2>
    <?php if (isset($_GET['ok'])) echo "<div class='success'>Регистрация успешна! Войдите.</div>"; ?>
    <?php if (isset($error)) echo "<div class='error'>$error</div>"; ?>
    <form method="POST">
        <div class="form-group"><label>Логин</label><input type="text" name="login" required></div>
        <div class="form-group"><label>Пароль</label><input type="password" name="password" required></div>
        <button type="submit" name="login_btn" class="btn">Войти</button>
    </form>
    <p><a href="?page=register">Еще не зарегистрированы? Регистрация</a></p>

<?php
// личный кабинет
elseif ($page == 'cabinet'):
    $uid = $_SESSION['user_id'];
    $apps = mysqli_query($link, "SELECT * FROM applications WHERE user_id=$uid ORDER BY id DESC");
    $reviews = mysqli_query($link, "SELECT * FROM reviews WHERE user_id=$uid ORDER BY id DESC");
    $msg = isset($_GET['ok']) ? ($_GET['ok'] == 1 ? "Заявка отправлена!" : "Отзыв добавлен!") : "";
?>
    <h2>Личный кабинет</h2>
    <?php if ($msg) echo "<div class='success'>$msg</div>"; ?>

    <h3>Мои заявки</h3>
    <table>
        <tr><th>Транспорт</th><th>Дата</th><th>Оплата</th><th>Статус</th></tr>
        <?php while($row = mysqli_fetch_assoc($apps)): ?>
            <tr><td><?= $row['transport_type'] ?></td><td><?= $row['start_date'] ?></td><td><?= $row['payment_method'] ?></td><td><b><?= $row['status'] ?></b></td></tr>
        <?php endwhile; ?>
    </table>

    <h3>Оставить отзыв</h3>
    <form method="POST">
        <div class="form-group"><textarea name="review_text" rows="2" placeholder="Ваш отзыв..." required></textarea></div>
        <button type="submit" name="review_btn" class="btn">Отправить</button>
    </form>

    <h3>Мои отзывы</h3>
    <?php while($r = mysqli_fetch_assoc($reviews)): ?>
        <div class="review-item"><b><?= $r['created_at'] ?>:</b> <?= $r['review_text'] ?></div>
    <?php endwhile; ?>

    <a href="?page=new_app" class="btn">+ Новая заявка</a>

<?php
// новая заявка
elseif ($page == 'new_app'): ?>
    <h2>Оформление заявки</h2>
    <form method="POST">
        <div class="form-group"><label>Вид транспорта</label>
            <select name="transport" required>
                <option>Автобус</option><option>Электробус</option><option>Трамвай</option>
            </select>
        </div>
        <div class="form-group"><label>Дата начала</label><input type="date" name="start_date" required></div>
        <div class="form-group"><label>Способ оплаты</label>
            <select name="payment" required>
                <option>Наличные</option><option>Карта</option><option>Безнал</option>
            </select>
        </div>
        <button type="submit" name="create_app" class="btn">Отправить</button>
    </form>
    <a href="?page=cabinet">← Вернуться</a>

<?php
// админка
elseif ($page == 'admin'):
    $all = mysqli_query($link, "SELECT a.*, u.full_name FROM applications a JOIN users u ON a.user_id = u.id ORDER BY a.id DESC");
?>
    <h2>Панель администратора</h2>
    <table>
        <tr><th>ID</th><th>Пользователь</th><th>Транспорт</th><th>Дата</th><th>Оплата</th><th>Статус</th><th>Действия</th></tr>
        <?php while($row = mysqli_fetch_assoc($all)): ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td><?= $row['full_name'] ?></td>
                <td><?= $row['transport_type'] ?></td>
                <td><?= $row['start_date'] ?></td>
                <td><?= $row['payment_method'] ?></td>
                <td><b><?= $row['status'] ?></b></td>
                <td>
                    <a href="?page=admin&set_status=Идет обучение&app_id=<?= $row['id'] ?>" class="btn btn-warning">В обучение</a>
                    <a href="?page=admin&set_status=Обучение завершено&app_id=<?= $row['id'] ?>" class="btn btn-success">Завершить</a>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>
<?php endif; ?>

<div class="footer">© 2026 Пассажирам.РФ</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var track = document.getElementById('sliderTrack');
    if (track) {
        var index = 0;
        var slides = track.children.length;
        setInterval(function() {
            index = (index + 1) % slides;
            track.style.transform = 'translateX(-' + (index * 100) + '%)';
        }, 3000);
    }
});
</script>
</body>
</html>