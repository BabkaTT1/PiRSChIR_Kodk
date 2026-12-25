<?php
// api/profile.php

require __DIR__ . '/api/config.php';
require __DIR__ . '/api/theme.php';
startDbSession();

$user = currentUser();
if (!$user) {
    header('Location: /login.html');
    exit;
}

$t    = translations($user['language']);
$lang = $user['language'];
$theme= $user['theme'];
$csrf = csrfToken();

// Список тем для select
$themes = [
    'light'      => $t['theme_light'],
    'dark'       => $t['theme_dark'],
    'colorblind' => $t['theme_colorblind'],
];
$themeOpts = '';
foreach ($themes as $val => $label) {
    $sel = $val === $theme ? 'selected' : '';
    $themeOpts .= "<option value=\"$val\" $sel>$label</option>";
}
$langOpts = '';
foreach (['ru' => 'Русский', 'en' => 'English'] as $val => $label) {
    $sel = $val === $lang ? 'selected' : '';
    $langOpts .= "<option value=\"$val\" $sel>$label</option>";
}

$login = htmlspecialchars($user['login'], ENT_QUOTES, 'UTF-8');

$body = <<<HTML
<h1>{$t['title_profile']}</h1>
<div class="card">
  <p><strong>{$t['login']}:</strong> $login</p>
  <form id="prefs-form">
    <label>{$t['theme']}:
      <select name="theme">$themeOpts</select>
    </label>
    <label>{$t['language']}:
      <select name="language">$langOpts</select>
    </label>
    <button type="submit">{$t['save']}</button>
  </form>
  <button id="logout-btn">{$t['logout']}</button>
</div>
<script>
const CSRF = "$csrf";
document.getElementById('prefs-form').addEventListener('submit', async e => {
  e.preventDefault();
  const f = e.target;
  const res = await fetch('/api/auth.php?action=update_prefs', {
    method: 'PUT',
    headers: {'Content-Type':'application/json','X-CSRF-Token':CSRF},
    body: JSON.stringify({theme: f.theme.value, language: f.language.value})
  });
  if (res.ok) location.reload(); else alert(await res.text());
});
document.getElementById('logout-btn').addEventListener('click', async () => {
  await fetch('/api/auth.php?action=logout', {method:'POST', headers:{'X-CSRF-Token':CSRF}});
  location.href = '/login.html';
});
</script>
HTML;

renderPage($t['title_profile'], $body, $user, $lang, $theme);
