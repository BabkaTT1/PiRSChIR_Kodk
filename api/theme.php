<?php
// api/theme.php

function translations(string $lang): array
{
    $dict = [
        'ru' => [
            'title_profile'   => 'Профиль',
            'title_docs'      => 'Мои PDF-документы',
            'title_categories'=> 'Категории',
            'title_delivery'  => 'Доставка',
            'title_requisites'=> 'Реквизиты',
            'title_models'  => 'Модели',
            'login'           => 'Логин',
            'theme'           => 'Тема',
            'language'        => 'Язык',
            'save'            => 'Сохранить',
            'logout'          => 'Выйти',
            'upload'          => 'Загрузить PDF',
            'download'        => 'Скачать',
            'delete'          => 'Удалить',
            'no_docs'         => 'Документов пока нет.',
            'theme_light'     => 'Светлая',
            'theme_dark'      => 'Тёмная',
            'theme_colorblind'=> 'Для цветовой слепоты',
            'welcome'         => 'Добро пожаловать',
            'footer'=> 'Сервис каталогизации 3D-моделей и текстур',
        ],
        'en' => [
            'title_profile'   => 'Profile',
            'title_docs'      => 'My PDF documents',
            'title_categories'=> 'Categories',
            'title_delivery'  => 'Delivery',
            'title_requisites'=> 'Requisitis',
            'title_models'  => 'Models',
            'login'           => 'Login',
            'theme'           => 'Theme',
            'language'        => 'Language',
            'save'            => 'Save',
            'logout'          => 'Log out',
            'upload'          => 'Upload PDF',
            'download'        => 'Download',
            'delete'          => 'Delete',
            'no_docs'         => 'No documents yet.',
            'theme_light'     => 'Light',
            'theme_dark'      => 'Dark',
            'theme_colorblind'=> 'Colorblind-friendly',
            'welcome'         => 'Welcome',
            'footer'=> 'Service of catalogition of 3D-models and textures',
        ],
    ];
    return $dict[$lang] ?? $dict['ru'];
}

/** CSS-класс темы на <body> */
function themeClass(string $theme): string
{
    return match ($theme) {
        'dark'       => 'theme-dark',
        'colorblind' => 'theme-colorblind',
        default      => 'theme-light',
    };
}

/** Общий каркас страницы (серверный рендер) */
function renderPage(string $title, string $bodyHtml, ?array $user, string $lang, string $theme): void
{
    $t = translations($lang);
    $userInfo = $user
        ? htmlspecialchars($t['welcome'] . ', ' . $user['login'], ENT_QUOTES, 'UTF-8')
        : '';
    $cls = themeClass($theme);
    $html = <<<HTML
<!DOCTYPE html>
<html lang="$lang">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>$title</title>
  <link rel="stylesheet" href="/style.css">
</head>
<body class="$cls">
<header>
  <strong>3D Catalog</strong>
  <nav>
    <a href="/categories.html">{$t['title_categories']}</a>
    <a href="/models.html">{$t['title_models']}</a>
    <a href="/profile.php">{$t['title_profile']}</a>
    <a href="/docs.php">{$t['title_docs']}</a>
    <a href="/delivery.html">{$t['title_delivery']}</a>
    <a href="/requisites.html">{$t['title_requisites']}</a>
  </nav>
  <span class="user">$userInfo</span>
</header>
<main>
$bodyHtml
</main>
<footer>{$t['footer']}</footer>
</body>
</html>
HTML;
    header('Content-Type: text/html; charset=utf-8');
    echo $html;
    exit;
}
