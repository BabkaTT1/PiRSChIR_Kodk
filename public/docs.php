<?php
// api/docs.php  — серверная страница со списком PDF

require __DIR__ . '/api/config.php';
require __DIR__ . '/api/theme.php';
startDbSession();

$user = currentUser();
if (!$user) { header('Location: /login.html'); exit; }

$t    = translations($user['language']);
$lang = $user['language'];
$theme= $user['theme'];
$csrf = csrfToken();

$stmt = getPDO()->prepare(
    'SELECT id, original_name, size_bytes, uploaded_at FROM documents
     WHERE user_id = :u ORDER BY id DESC'
);
$stmt->execute([':u' => $user['id']]);
$docs = $stmt->fetchAll();

$rows = '';
if (!$docs) {
    $rows = '<tr><td colspan="4">' . htmlspecialchars($t['no_docs'], ENT_QUOTES, 'UTF-8') . '</td></tr>';
} else {
    foreach ($docs as $d) {
        $name = htmlspecialchars($d['original_name'], ENT_QUOTES, 'UTF-8');
        $size = number_format($d['size_bytes'] / 1024, 1) . ' KB';
        $date = htmlspecialchars($d['uploaded_at'], ENT_QUOTES, 'UTF-8');
        $id   = (int)$d['id'];
        $rows .= "<tr>
          <td>$name</td><td>$size</td><td>$date</td>
          <td>
            <a href=\"/api/documents.php?action=download&id=$id\">{$t['download']}</a>
            <button class=\"del\" data-id=\"$id\">{$t['delete']}</button>
          </td>
        </tr>";
    }
}

$body = <<<HTML
<h1>{$t['title_docs']}</h1>
<div class="card">
  <form id="upload-form" enctype="multipart/form-data">
    <input type="file" name="file" accept="application/pdf" required>
    <button type="submit">{$t['upload']}</button>
  </form>
</div>
<div class="card">
  <table>
    <thead><tr><th>PDF</th><th>Размер</th><th>Дата</th><th></th></tr></thead>
    <tbody>$rows</tbody>
  </table>
</div>
<script>
const CSRF = "$csrf";
document.getElementById('upload-form').addEventListener('submit', async e => {
  e.preventDefault();
  const fd = new FormData(e.target);
  const res = await fetch('/api/documents.php', {
    method: 'POST',
    headers: {'X-CSRF-Token': CSRF},
    body: fd
  });
  if (res.ok) location.reload(); else alert(await res.text());
});
document.querySelectorAll('button.del').forEach(b => {
  b.addEventListener('click', async () => {
    if (!confirm('Удалить?')) return;
    const res = await fetch('/api/documents.php?id=' + b.dataset.id, {
      method: 'DELETE', headers: {'X-CSRF-Token': CSRF}
    });
    if (res.ok) location.reload(); else alert(await res.text());
  });
});
</script>
HTML;

renderPage($t['title_docs'], $body, $user, $lang, $theme);
