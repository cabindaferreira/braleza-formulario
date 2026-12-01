<?php
declare(strict_types=1);
require '/home/braleza/form-data/lib.php';
session_name('bt_adm');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
header('Cache-Control: no-store, private');
header('X-Frame-Options: DENY');
header('X-Robots-Tag: noindex');

if (isset($_GET['sair'])) { $_SESSION = []; session_destroy(); header('Location: admin.php'); exit; }
$erroLogin = '';
if (empty($_SESSION['adm'])) {
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    usleep(400000);
    $okMail = strcasecmp(trim((string)($_POST['email'] ?? '')), (string)($CFG['admin_email'] ?? '')) === 0;
    if (password_verify((string)($_POST['senha'] ?? ''), $CFG['admin_hash']) && $okMail) { session_regenerate_id(true); $_SESSION['adm'] = 1; header('Location: admin.php'); exit; }
    $erroLogin = 'E-mail ou senha incorretos.';
  }
  ?><!doctype html><html lang="pt"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Inscrições · Entrar</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/style.css?v=2"><link rel="icon" type="image/png" href="assets/brand/icon64.png"></head>
  <body><main class="cartao" style="max-width:420px;margin-top:60px"><img src="assets/brand/logo-480.png" alt="" style="height:56px;margin-bottom:12px"><h1>Inscrições</h1><p style="color:var(--suave)"><?= h($CFG['marca']) ?> · área reservada</p>
  <?php if ($erroLogin): ?><p class="aviso"><?= h($erroLogin) ?></p><?php endif; ?>
  <form method="post"><div class="q"><label for="e">E-mail</label><input id="e" type="email" name="email" autofocus required autocomplete="username" value="<?= h((string)($_POST['email'] ?? '')) ?>"></div><div class="q"><label for="s">Senha</label><input id="s" type="password" name="senha" required autocomplete="current-password"></div><button class="btn" style="width:100%">Entrar</button></form></main></body></html><?php
  exit;
}

$pdo = db();
$f = in_array($_GET['r'] ?? '', ['reservado', 'espera'], true) ? $_GET['r'] : '';
$busca = trim((string)($_GET['q'] ?? ''));
$where = []; $par = [];
if ($f) { $where[] = 'resultado = ?'; $par[] = $f; }
if ($busca !== '') { $where[] = '(nome LIKE ? OR email LIKE ? OR whatsapp LIKE ? OR codigo LIKE ?)'; array_push($par, ...array_fill(0, 4, '%' . $busca . '%')); }
$sql = 'SELECT * FROM inscricoes' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY id DESC';
$st = $pdo->prepare($sql); $st->execute($par); $linhas = $st->fetchAll();

if (isset($_GET['csv'])) {
  header('Content-Type: text/csv; charset=UTF-8');
  header('Content-Disposition: attachment; filename="inscricoes-' . date('Y-m-d-Hi') . '.csv"');
  $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
  if ($linhas) {
    $cab = array_keys($linhas[0]); fputcsv($o, $cab, ';');
    foreach ($linhas as $l) fputcsv($o, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) && !preg_match('/^\+\d[\d ]+$/', $v) ? "'" . $v : $v, $l), ';');
  }
  exit;
}
$tot = $pdo->query("SELECT resultado, COUNT(*) n FROM inscricoes GROUP BY resultado")->fetchAll(PDO::FETCH_KEY_PAIR);
$nR = (int)($tot['reservado'] ?? 0); $nE = (int)($tot['espera'] ?? 0);
$k = $pdo->query("SELECT SUM(passaporte LIKE 'Sim%') pass, SUM(investir LIKE 'Sim%') inv, SUM(DATE(criado_em) = CURDATE()) hoje FROM inscricoes")->fetch();
$prov = $pdo->query("SELECT provincia, COUNT(*) n FROM inscricoes GROUP BY provincia ORDER BY n DESC LIMIT 4")->fetchAll();
$qs = fn(array $x) => '?' . http_build_query(array_filter(array_merge(['r' => $f, 'q' => $busca], $x), fn($v) => $v !== '' && $v !== null));
$sim = fn(?string $v) => stripos((string)$v, 'sim') === 0;
$idade = fn(?string $d) => $d ? (int)date_diff(date_create($d), date_create('today'))->y : null;
$iniciais = function (string $n): string { $p = preg_split('/\s+/', trim($n)); return mb_strtoupper(mb_substr($p[0] ?? '', 0, 1) . mb_substr(count($p) > 1 ? end($p) : '', 0, 1)); };
$secoes = [
  'Dados pessoais' => ['nascimento' => 'Data de nascimento', 'genero' => 'Género', 'provincia' => 'Província'],
  'Estudos' => ['situacao' => 'Situação atual', 'curso' => 'Curso pretendido', 'escola' => 'Escola'],
  'Bolsa e documentos' => ['investir' => 'Disposto a investir', 'passaporte' => 'Passaporte', 'dificuldade' => 'Maior dificuldade'],
  'Família e compromisso' => ['acompanhante' => 'Com quem vai', 'enc_nome' => 'Encarregado', 'enc_contacto' => 'Contacto do encarregado', 'compromisso' => 'Compromisso'],
  'Origem' => ['origem' => 'Como soube', 'utm_source' => 'utm_source', 'utm_campaign' => 'utm_campaign'],
];
?><!doctype html><html lang="pt"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Inscrições · <?= h($CFG['marca']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/style.css?v=2"><link rel="icon" type="image/png" href="assets/brand/icon64.png">
<style>
body{background:var(--bg)}
.barra{background:#fff;border-bottom:3px solid var(--sol);box-shadow:0 1px 2px rgba(14,42,71,.06)}
.barra .in{max-width:1200px;margin:0 auto;padding:12px 16px;display:flex;align-items:center;gap:14px;flex-wrap:wrap}
.barra img{height:40px}.barra .tt{font-weight:800;color:var(--navy);font-size:1.05rem;line-height:1.2}.barra .tt small{display:block;color:var(--suave);font-weight:600;font-size:.8rem}
.barra .acoes{margin-left:auto;display:flex;gap:8px}
.adm{max-width:1200px;margin:20px auto;padding:0 16px}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:18px}
.kpi{background:#fff;border-radius:14px;padding:14px 16px;box-shadow:0 1px 2px rgba(14,42,71,.06);border-top:4px solid var(--navy)}
.kpi.l{border-top-color:var(--sol)}.kpi.g{border-top-color:var(--ok)}
.kpi b{display:block;font-size:1.7rem;color:var(--navy);line-height:1.1}.kpi span{color:var(--suave);font-size:.82rem;font-weight:600}
.kpi .prov{font-size:.82rem;color:var(--texto);margin-top:2px}
.filtros{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px}
.filtros a{padding:7px 14px;border-radius:999px;background:#fff;text-decoration:none;font-size:.9rem;border:1px solid #dfe3ee;color:var(--navy)}
.filtros a.on{background:var(--navy);color:#fff;border-color:var(--navy)}.filtros a em{font-style:normal;opacity:.7;margin-left:4px}
.filtros form{display:flex;gap:6px;margin-left:auto}.filtros input{min-height:38px;padding:6px 12px;width:240px;border-radius:999px}
@media(max-width:700px){.filtros form{margin-left:0;width:100%}.filtros input{flex:1;width:auto}}
.tab{background:#fff;border-radius:14px;overflow:auto;box-shadow:0 1px 2px rgba(14,42,71,.06)}
table{border-collapse:collapse;width:100%;font-size:.9rem}
th,td{padding:11px 12px;text-align:left;border-bottom:1px solid #eef0f5;vertical-align:middle}
th{background:#f7f8fc;font-size:.74rem;text-transform:uppercase;letter-spacing:.05em;color:var(--suave)}
tbody tr{cursor:pointer;transition:background .12s}tbody tr:hover{background:#f6f8ff}
.pess{display:flex;align-items:center;gap:10px;min-width:230px}.av{flex:none;width:36px;height:36px;border-radius:50%;background:#e8edfb;color:var(--navy);font-weight:800;font-size:.8rem;display:flex;align-items:center;justify-content:center}
.pess b{display:block;color:var(--texto)}.pess small{color:var(--suave)}
.cod{font-family:ui-monospace,monospace;font-size:.8rem;color:var(--suave)}
.tag{display:inline-block;padding:3px 10px;border-radius:999px;font-size:.76rem;font-weight:700;white-space:nowrap}
.tag.reservado{background:var(--ok-bg);color:var(--ok)}.tag.espera{background:#fff1e8;color:var(--sol-esc)}
.sinais{display:flex;gap:4px}.s{font-size:.72rem;font-weight:700;padding:2px 7px;border-radius:6px;background:#f0f1f5;color:#9aa3ae}.s.on{background:#e8edfb;color:var(--navy)}
.pts{display:flex;align-items:center;gap:8px;min-width:90px}.pts i{flex:1;height:6px;border-radius:9px;background:#eef0f5;overflow:hidden}.pts i u{display:block;height:100%;background:var(--navy)}.pts.alto i u{background:var(--ok)}
.btn.peq{padding:8px 14px;min-height:38px;font-size:.88rem;text-decoration:none;display:inline-flex;align-items:center;justify-content:center}
.wa{text-decoration:none;white-space:nowrap}
@media(max-width:760px){.hm{display:none}.pess{min-width:170px}.pts i{display:none}.pts{min-width:0}.barra .acoes{margin-left:0;width:100%}}
dialog{border:0;padding:0;border-radius:18px;width:min(640px,calc(100vw - 32px));max-height:calc(100vh - 40px);box-shadow:0 20px 60px rgba(14,42,71,.3)}
dialog::backdrop{background:rgba(2,39,135,.35)}
.fi-cab{background:var(--navy);color:#fff;padding:20px 22px;display:flex;gap:14px;align-items:center;position:sticky;top:0}
.fi-cab .av{width:52px;height:52px;font-size:1.05rem;background:#fff}
.fi-cab h2{margin:0;color:#fff;font-size:1.2rem}.fi-cab p{margin:2px 0 0;font-size:.85rem;opacity:.85}
.fi-cab .x{margin-left:auto;background:rgba(255,255,255,.15);border:0;color:#fff;width:34px;height:34px;border-radius:50%;font-size:1.2rem;cursor:pointer}
.fi-corpo{padding:16px 22px 22px}
.fi-res{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:6px}.fi-res a,.fi-res span{font-size:.86rem}
.sec{margin-top:16px}.sec h3{font-size:.76rem;text-transform:uppercase;letter-spacing:.06em;color:var(--sol-esc);margin:0 0 8px;padding-bottom:6px;border-bottom:1px solid #eef0f5}
.sec dl{margin:0;display:grid;grid-template-columns:170px 1fr;gap:6px 14px;font-size:.9rem}.sec dt{color:var(--suave)}.sec dd{margin:0}
@media(max-width:520px){.sec dl{grid-template-columns:1fr}.sec dd{margin-bottom:6px}}
</style></head><body>
<header class="barra"><div class="in"><img src="assets/brand/logo-480.png" alt="<?= h($CFG['marca']) ?>"><div class="tt">Inscrições<small><?= h($CFG['titulo']) ?></small></div>
<div class="acoes"><a class="btn peq" href="<?= h($qs(['csv' => 1])) ?>">⬇ Exportar CSV</a><a class="btn sec peq" href="?sair=1">Sair</a></div></div></header>
<div class="adm">
<div class="kpis">
  <div class="kpi"><b><?= $nR + $nE ?></b><span>Total de inscrições</span></div>
  <div class="kpi g"><b><?= $nR ?><?= $CFG['vagas'] ? ' / ' . (int)$CFG['vagas'] : '' ?></b><span>Prioritários</span></div>
  <div class="kpi l"><b><?= $nE ?></b><span>Outros</span></div>
  <div class="kpi"><b><?= (int)$k['hoje'] ?></b><span>Hoje</span></div>
  <div class="kpi"><b><?= (int)$k['pass'] ?></b><span>Com passaporte</span></div>
  <div class="kpi"><b><?= (int)$k['inv'] ?></b><span>Dispostos a investir</span></div>
  <div class="kpi l"><span>Províncias</span><?php foreach ($prov as $p): ?><div class="prov"><?= h($p['provincia']) ?> · <b style="display:inline;font-size:.85rem"><?= (int)$p['n'] ?></b></div><?php endforeach; ?></div>
</div>
<div class="filtros">
  <a class="<?= $f === '' ? 'on' : '' ?>" href="<?= h($qs(['r' => null])) ?>">Todas<em><?= $nR + $nE ?></em></a>
  <a class="<?= $f === 'reservado' ? 'on' : '' ?>" href="<?= h($qs(['r' => 'reservado'])) ?>">Prioritários<em><?= $nR ?></em></a>
  <a class="<?= $f === 'espera' ? 'on' : '' ?>" href="<?= h($qs(['r' => 'espera'])) ?>">Outros<em><?= $nE ?></em></a>
  <form method="get"><?php if ($f): ?><input type="hidden" name="r" value="<?= h($f) ?>"><?php endif; ?><input name="q" value="<?= h($busca) ?>" placeholder="🔍 Nome, e-mail, telefone, código"><button class="btn peq">Procurar</button></form>
</div>
<div class="tab"><table><thead><tr><th>Inscrito</th><th>WhatsApp</th><th class="hm">Idade</th><th class="hm">Província</th><th class="hm">Curso</th><th class="hm">Perfil</th><th>Pontos</th><th>Estado</th></tr></thead><tbody>
<?php if (!$linhas): ?><tr><td colspan="8" style="text-align:center;color:var(--suave);padding:36px;cursor:default">Ainda não há inscrições<?= $f || $busca ? ' com este filtro' : '' ?>.</td></tr><?php endif; ?>
<?php foreach ($linhas as $l): $wa = preg_replace('/\D/', '', $l['whatsapp']); $pt = (int)$l['pontuacao']; $id = (int)$l['id']; $ida = $idade($l['nascimento']); ?>
<tr data-f="f<?= $id ?>" title="Clique para ver a ficha completa">
<td><div class="pess"><span class="av"><?= h($iniciais($l['nome'])) ?></span><div><b><?= h($l['nome']) ?></b><small><?= h(date('d/m H:i', strtotime($l['criado_em']))) ?> · <span class="cod"><?= h($l['codigo']) ?></span></small></div></div></td>
<td><a class="wa" href="https://wa.me/<?= h($wa) ?>" target="_blank" rel="noopener">💬 <?= h($l['whatsapp']) ?></a></td>
<td class="hm"><?= $ida !== null ? $ida . ' anos' : '—' ?></td>
<td class="hm"><?= h($l['provincia']) ?></td>
<td class="hm"><?= h($l['curso']) ?></td>
<td class="hm"><div class="sinais"><span class="s <?= $sim($l['passaporte']) ? 'on' : '' ?>" title="Passaporte: <?= h($l['passaporte']) ?>">Passaporte</span><span class="s <?= $sim($l['investir']) ? 'on' : '' ?>" title="Investir: <?= h($l['investir']) ?>">Investe</span><span class="s <?= $sim($l['compromisso']) ? 'on' : '' ?>" title="Compromisso: <?= h($l['compromisso']) ?>">Compromisso</span></div></td>
<td><div class="pts <?= $pt >= (int)$CFG['pontuacao_minima'] ? 'alto' : '' ?>"><b><?= $pt ?></b><i><u style="width:<?= min(100, $pt) ?>%"></u></i></div></td>
<td><span class="tag <?= h($l['resultado']) ?>"><?= $l['resultado'] === 'reservado' ? 'Prioritário' : 'Outro' ?></span></td></tr>
<?php endforeach; ?>
</tbody></table></div></div>

<?php foreach ($linhas as $l): $wa = preg_replace('/\D/', '', $l['whatsapp']); $id = (int)$l['id']; $ida = $idade($l['nascimento']); ?>
<dialog id="f<?= $id ?>"><div class="fi-cab"><span class="av"><?= h($iniciais($l['nome'])) ?></span><div><h2><?= h($l['nome']) ?></h2><p><?= h($l['codigo']) ?> · inscrito a <?= h(date('d/m/Y \à\s H:i', strtotime($l['criado_em']))) ?></p></div><button class="x" type="button" aria-label="Fechar" onclick="this.closest('dialog').close()">×</button></div>
<div class="fi-corpo">
<div class="fi-res"><span class="tag <?= h($l['resultado']) ?>"><?= $l['resultado'] === 'reservado' ? 'Prioritário' : 'Outro' ?> · <?= (int)$l['pontuacao'] ?> pts</span>
<a class="wa" href="https://wa.me/<?= h($wa) ?>" target="_blank" rel="noopener">💬 <?= h($l['whatsapp']) ?></a><a href="mailto:<?= h($l['email']) ?>">✉ <?= h($l['email']) ?></a></div>
<?php foreach ($secoes as $tit => $campos): $itens = array_filter($campos, fn($c) => ($l[$c] ?? '') !== '' && $l[$c] !== null, ARRAY_FILTER_USE_KEY); if (!$itens) continue; ?>
<div class="sec"><h3><?= h($tit) ?></h3><dl>
<?php foreach ($itens as $c => $t): ?><dt><?= h($t) ?></dt><dd><?php
  if ($c === 'nascimento') echo h(date('d/m/Y', strtotime($l[$c]))) . ($ida !== null ? ' (' . $ida . ' anos)' : '');
  elseif ($c === 'enc_contacto') echo '<a class="wa" href="https://wa.me/' . h(preg_replace('/\D/', '', $l[$c])) . '" target="_blank" rel="noopener">💬 ' . h($l[$c]) . '</a>';
  else echo h($l[$c]); ?></dd><?php endforeach; ?>
</dl></div>
<?php endforeach; ?>
</div></dialog>
<?php endforeach; ?>
<script>
document.querySelectorAll('tr[data-f]').forEach(function (tr) {
  tr.addEventListener('click', function (e) { if (e.target.closest('a')) return; var d = document.getElementById(tr.dataset.f); if (d && d.showModal) d.showModal(); });
});
document.querySelectorAll('dialog').forEach(function (d) { d.addEventListener('click', function (e) { if (e.target === d) d.close(); }); });
</script>
</body></html>
