<?php
declare(strict_types=1);
require '/home/braleza/form-data/lib.php';
session_name('bt_insc');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
header('X-Frame-Options: SAMEORIGIN');
header('Cache-Control: no-store, private');
header('Referrer-Policy: strict-origin-when-cross-origin');

$C = $CFG; $Q = escolhas(); $Q['compromisso']['titulo'] = titulo_compromisso($C);
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

$val = []; $err = []; $resultado = null; $falha = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $C['aberto']) {
  if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
    $err['_geral'] = 'A sessão expirou. Confirme os dados e envie de novo.';
  } elseif (($_POST['site'] ?? '') !== '') {
    $resultado = ['resultado' => 'espera', 'nome' => '', 'codigo' => '']; // robô: finge sucesso
  }
  if (!$err && !$resultado) {
    [$val, $err] = validar($_POST);
    if (!$err) {
      try { $resultado = gravar($val); notificar($resultado); $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
      catch (Throwable $e) { error_log('inscricao: ' . $e->getMessage()); $falha = true; }
    }
  }
  if (!$resultado) { $val = $_POST; }
}

$self = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'form.braleza.com') . strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
$wa = fn(string $t) => 'https://wa.me/' . $C['whatsapp'] . '?text=' . rawurlencode($t);
$waFmt = preg_replace('/^244(\d{3})(\d{3})(\d{3})$/', '$1 $2 $3', $C['whatsapp']);
$convite = 'https://wa.me/?text=' . rawurlencode("Fiz a pré-inscrição para Bolsa de Estudos da {$C['marca']}. Faz também a tua aqui: $self?utm_source=indicacao");

function campo_val(array $v, string $k): string { return h((string)($v[$k] ?? '')); }
function erro(array $e, string $k): string { return isset($e[$k]) ? '<p class="erro" role="alert">' . h($e[$k]) . '</p>' : ''; }
function escolha(string $k, array $def, array $v, array $e): string {
  $o = '<fieldset class="q' . (isset($e[$k]) ? ' tem-erro' : '') . '" data-req="radio"><legend>' . h($def['titulo']) . ' <span class="req">*</span></legend><div class="opcoes">';
  foreach ($def['opcoes'] as $i => $t) {
    $chk = (isset($v[$k]) && (string)$v[$k] === (string)$i) ? ' checked' : '';
    $o .= '<label class="opcao"><input type="radio" name="' . $k . '" value="' . $i . '"' . $chk . ' required><span class="letra">' . chr(65 + $i) . '</span><span class="txt">' . h($t) . '</span></label>';
  }
  return $o . '</div>' . erro($e, $k) . '</fieldset>';
}
function tel(string $k, string $pk, string $label, array $v, array $e, bool $req = true): string {
  $pais = $v[$pk] ?? '244';
  $ops = ['244' => '🇦🇴 +244', '351' => '🇵🇹 +351', '55' => '🇧🇷 +55', '27' => '🇿🇦 +27', '264' => '🇳🇦 +264'];
  $sel = ''; foreach ($ops as $c => $l) $sel .= '<option value="' . $c . '"' . ($pais == $c ? ' selected' : '') . '>' . $l . '</option>';
  return '<div class="q' . (isset($e[$k]) ? ' tem-erro' : '') . '"><label for="' . $k . '">' . h($label) . ($req ? ' <span class="req">*</span>' : '') . '</label>'
    . '<div class="tel"><select name="' . $pk . '" aria-label="Indicativo">' . $sel . '</select><input id="' . $k . '" name="' . $k . '" type="tel" inputmode="tel" autocomplete="tel-national" placeholder="9XX XXX XXX" value="' . campo_val($v, $k) . '"' . ($req ? ' required' : '') . ' pattern="[0-9 ]{7,15}"></div>'
    . erro($e, $k) . '</div>';
}
$passos = ['Os seus dados', 'Perfil académico', 'Prontidão para avançar', 'Compromisso'];
$erroPasso = 0;
if ($err) {
  $mapa = ['nome'=>0,'whatsapp'=>0,'email'=>0,'nascimento'=>0,'genero'=>0,'provincia'=>0,'situacao'=>1,'curso'=>1,'escola'=>1,'investir'=>2,'passaporte'=>2,'dificuldade'=>2];
  $erroPasso = 3; foreach ($err as $k => $_) if (isset($mapa[$k])) { $erroPasso = min($erroPasso, $mapa[$k]); }
}
$utm = fn($k) => h(mb_substr((string)($val[$k] ?? $_GET[$k] ?? ''), 0, 80));
$encVisivel = isset($val['acompanhante']) && (string)$val['acompanhante'] === '0';
?><!doctype html>
<html lang="pt">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($C['titulo'] . ' | ' . $C['marca']) ?></title>
<meta name="description" content="Pré-inscrição para alunos interessados em bolsas de estudo · <?= h($C['marca']) ?>">
<meta name="robots" content="noindex">
<meta property="og:title" content="<?= h($C['titulo'] . ' | ' . $C['marca']) ?>">
<meta property="og:description" content="Pré-inscrição para alunos interessados em bolsas de estudo. Leva cerca de 2 minutos.">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=2">
<link rel="icon" type="image/png" href="assets/brand/icon64.png">
<link rel="apple-touch-icon" href="assets/brand/apple.png">
<meta property="og:image" content="https://form.braleza.com/assets/brand/logo-960.png">
<meta name="theme-color" content="#022787">
</head>
<body>
<header class="topo">
  <picture><source srcset="assets/brand/logo-480.webp 1x, assets/brand/logo-960.webp 2x" type="image/webp"><img class="marca-img" src="assets/brand/logo-480.png" srcset="assets/brand/logo-960.png 2x" alt="<?= h($C['marca']) ?> — Travel &amp; Rent a Car" width="192" height="64"></picture>
</header>
<main class="cartao">
<?php if ($resultado): ?>
  <section class="final ok">
    <h1>Pré-inscrição recebida!</h1>
    <p>Obrigado<?= $resultado['nome'] ? ', <strong>' . h($resultado['nome']) . '</strong>' : '' ?>! Recebemos as suas respostas.</p>
    <p>A nossa equipa vai analisar o seu perfil e entrará em contacto consigo pelo WhatsApp com os próximos passos sobre as bolsas de estudo.</p>
    <h2>Enquanto isso</h2>
    <ul class="passos-seg">
      <li>💬 <a href="<?= h($wa("Olá! Acabei de fazer a minha pré-inscrição para Bolsa de Estudos." . ($resultado['codigo'] ? " Código: {$resultado['codigo']}" : ''))) ?>" target="_blank" rel="noopener">Fale connosco no WhatsApp (<?= h($waFmt) ?>)</a> — guarde o número para receber as novidades.</li>
      <li>👫 <a href="<?= h($convite) ?>" target="_blank" rel="noopener">Convide um amigo que também sonha estudar fora</a></li>
    </ul>
  </section>
<?php elseif (!$C['aberto']): ?>
  <section class="final"><h1>Inscrições encerradas</h1><p>As pré-inscrições para Bolsa de Estudos já fecharam. Dúvidas? <a href="<?= h($wa('Olá! Tenho uma dúvida sobre as bolsas de estudo.')) ?>">Fale connosco no WhatsApp</a>.</p></section>
<?php else: ?>
  <div class="progresso" aria-hidden="true"><div class="barra" style="width:<?= (int)(($erroPasso + 1) / 4 * 100) ?>%"></div></div>
  <form id="f" method="post" action="" novalidate data-passo="<?= $erroPasso ?>">
    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
    <input type="hidden" name="utm_source" value="<?= $utm('utm_source') ?>">
    <input type="hidden" name="utm_campaign" value="<?= $utm('utm_campaign') ?>">
    <div class="hp" aria-hidden="true"><label>Site <input name="site" tabindex="-1" autocomplete="off"></label></div>
    <?php if ($falha): ?><p class="aviso">Não conseguimos gravar a sua inscrição agora. Tente de novo dentro de instantes ou fale connosco no WhatsApp.</p><?php endif; ?>
    <?php if (isset($err['_geral'])): ?><p class="aviso"><?= h($err['_geral']) ?></p><?php elseif ($err): ?><p class="aviso">Há campos por corrigir. Veja as mensagens a vermelho.</p><?php endif; ?>

    <section class="passo" data-i="0">
      <h1><?= h($C['titulo']) ?> <span class="sub"><?= h($C['marca']) ?></span></h1>
      <div class="intro">
        <p>Para alunos e encarregados de educação interessados em bolsas de estudo.</p>
        <p>Queremos conhecer o seu perfil e o seu interesse para o podermos orientar da melhor forma. Leva cerca de 2 minutos — responda com sinceridade.</p>
      </div>
      <h2>Os seus dados</h2>
      <div class="q<?= isset($err['nome']) ? ' tem-erro' : '' ?>"><label for="nome">Nome completo <span class="req">*</span></label><input id="nome" name="nome" autocomplete="name" placeholder="Ex.: Maria da Silva Fernandes" value="<?= campo_val($val, 'nome') ?>" required minlength="3"><?= erro($err, 'nome') ?></div>
      <?= tel('whatsapp', 'whatsapp_pais', 'Número de WhatsApp', $val, $err) ?>
      <div class="q<?= isset($err['email']) ? ' tem-erro' : '' ?>"><label for="email">Email <span class="req">*</span></label><input id="email" name="email" type="email" autocomplete="email" value="<?= campo_val($val, 'email') ?>" required><?= erro($err, 'email') ?></div>
      <div class="q<?= isset($err['nascimento']) ? ' tem-erro' : '' ?>"><label for="nascimento">Data de nascimento <span class="req">*</span></label><input id="nascimento" name="nascimento" type="date" min="1940-01-01" max="<?= date('Y-m-d') ?>" value="<?= campo_val($val, 'nascimento') ?>" required><?= erro($err, 'nascimento') ?></div>
      <?= escolha('genero', $Q['genero'], $val, $err) ?>
      <div class="q<?= isset($err['provincia']) ? ' tem-erro' : '' ?>"><label for="provincia">Província onde vive <span class="req">*</span></label>
        <select id="provincia" name="provincia" required><option value="">Selecione…</option><?php foreach (PROVINCIAS as $p): ?><option<?= ($val['provincia'] ?? '') === $p ? ' selected' : '' ?>><?= h($p) ?></option><?php endforeach; ?></select><?= erro($err, 'provincia') ?></div>
    </section>

    <section class="passo" data-i="1">
      <h2>Perfil académico</h2>
      <?= escolha('situacao', $Q['situacao'], $val, $err) ?>
      <div class="q<?= isset($err['curso']) ? ' tem-erro' : '' ?>"><label for="curso">Curso que pretende estudar <span class="req">*</span></label><input id="curso" name="curso" placeholder="Ex.: Engenharia Informática" value="<?= campo_val($val, 'curso') ?>" required minlength="2"><?= erro($err, 'curso') ?></div>
      <div class="q"><label for="escola">Última escola ou instituição que frequentou</label><input id="escola" name="escola" value="<?= campo_val($val, 'escola') ?>"></div>
    </section>

    <section class="passo" data-i="2">
      <h2>Prontidão para avançar</h2>
      <?= escolha('investir', $Q['investir'], $val, $err) ?>
      <?= escolha('passaporte', $Q['passaporte'], $val, $err) ?>
      <?= escolha('dificuldade', $Q['dificuldade'], $val, $err) ?>
    </section>

    <section class="passo" data-i="3">
      <h2>Compromisso</h2>
      <?= escolha('acompanhante', $Q['acompanhante'], $val, $err) ?>
      <div id="enc" class="enc"<?= $encVisivel ? '' : ' hidden' ?>>
        <div class="q<?= isset($err['enc_nome']) ? ' tem-erro' : '' ?>"><label for="enc_nome">Nome do encarregado de educação <span class="req">*</span></label><input id="enc_nome" name="enc_nome" value="<?= campo_val($val, 'enc_nome') ?>" minlength="3"><?= erro($err, 'enc_nome') ?></div>
        <?= tel('enc_contacto', 'enc_pais', 'Contacto do encarregado de educação', $val, $err) ?>
      </div>
      <?= escolha('compromisso', $Q['compromisso'], $val, $err) ?>
      <?= escolha('origem', $Q['origem'], $val, $err) ?>
    </section>

    <div class="nav">
      <button type="button" class="btn sec" id="voltar">← Voltar</button>
      <button type="button" class="btn" id="seguinte">Seguinte →</button>
      <button type="submit" class="btn" id="enviar">Enviar pré-inscrição</button>
    </div>
  </form>
<?php endif; ?>
</main>
<footer class="rodape">© <?= date('Y') ?> <?= h($C['marca']) ?> · Os seus dados são usados apenas para gerir a sua pré-inscrição.<span class="end">📍 <?= h($C['endereco'] ?? '') ?></span></footer>
<script src="assets/app.js?v=1" defer></script>
</body>
</html>
