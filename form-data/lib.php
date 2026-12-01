<?php
// Núcleo do formulário: perguntas, pontuação, base de dados.
declare(strict_types=1);

$CFG = require __DIR__ . '/config.php';

function h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

const PROVINCIAS = ['Luanda','Benguela','Huambo','Huíla','Bié','Cabinda','Uíge','Cuanza Sul','Malanje','Outra província'];

// Perguntas de escolha única. 'pts' = pontos somados à pontuação oculta.
function escolhas(): array {
  return [
    'genero' => ['titulo' => 'Género', 'opcoes' => ['Feminino','Masculino']],
    'situacao' => [
      'titulo' => 'Qual é a sua situação académica atual?',
      'opcoes' => [
        'Já terminei o Ensino Médio (PUNIV/Técnico) e estou pronto para ingressar na Universidade.',
        'Estou a frequentar o último ano do Ensino Médio.',
        'Já estou na Universidade, mas quero transferir-me/recomeçar fora.',
        'Já sou licenciado(a) e quero fazer mestrado/pós-graduação.',
      ],
      'pts' => [30, 24, 18, 12],
    ],
    'investir' => [
      'titulo' => 'As bolsas cobrem grande parte dos custos, mas há sempre despesas mínimas (documentação, viagem, instalação). A sua família está disposta a investir esse mínimo?',
      'opcoes' => [
        'Sim, estamos dispostos a investir o mínimo necessário para garantir a oportunidade.',
        'Não, de momento procuramos apenas bolsas que cubram 100% de todos os custos (incluindo custos pessoais).',
      ],
      'pts' => [25, 3],
    ],
    'passaporte' => [
      'titulo' => 'Tem passaporte válido?',
      'opcoes' => ['Sim, tenho passaporte válido.', 'Está em tratamento.', 'Ainda não tenho.'],
      'pts' => [15, 10, 4],
    ],
    'dificuldade' => [
      'titulo' => 'Qual é hoje a sua maior dificuldade para avançar?',
      'opcoes' => [
        'Nenhuma, estou 100% pronto para avançar com a documentação.',
        'Documentos (passaporte ou bilhete de identidade).',
        'Falta de apoio ou autorização da minha família.',
        'Questão financeira.',
        'Outra dificuldade.',
      ],
    ],
    'acompanhante' => [
      'titulo' => 'Se for convidado(a) para uma sessão presencial de orientação, com quem iria?',
      'opcoes' => [
        'Vou levar o meu Pai / Mãe / Encarregado de Educação (Recomendado).',
        'Vou sozinho(a), mas os meus pais estão a par e apoiam a minha candidatura.',
        'Sou maior de idade e decido sozinho(a).',
        'Vou sozinho(a) e os meus pais ainda não sabem deste projeto.',
      ],
      'pts' => [15, 12, 11, 4],
    ],
    'compromisso' => [
      'titulo' => '', // preenchido em runtime com data/local
      'opcoes' => [
        'Sim, assumo o compromisso de comparecer ou avisar com antecedência.',
        'Ainda não tenho a certeza, por agora prefiro apenas receber informação.',
      ],
      'pts' => [15, 0],
    ],
    'origem' => [
      'titulo' => 'Como soube desta pré-inscrição?',
      'opcoes' => ['Redes Sociais','Indicação de amigo ou familiar','Participei no encontro de agosto','Escola / Colégio','Outro'],
    ],
  ];
}

function titulo_compromisso(array $c): string {
  return 'Se for convidado(a) para os próximos passos (sessão de orientação, entrega de documentos), assume o compromisso de comparecer ou avisar com antecedência?';
}

function db(): PDO {
  global $CFG; static $pdo = null;
  if ($pdo) return $pdo;
  $d = $CFG['db'];
  $pdo = new PDO("mysql:host={$d['host']};dbname={$d['name']};charset=utf8mb4", $d['user'], $d['pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
  $pdo->exec("CREATE TABLE IF NOT EXISTS inscricoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(12) NOT NULL UNIQUE,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    nome VARCHAR(160) NOT NULL, whatsapp VARCHAR(32) NOT NULL, email VARCHAR(190) NOT NULL,
    nascimento DATE NULL, genero VARCHAR(40), provincia VARCHAR(60),
    situacao VARCHAR(200), curso VARCHAR(160), escola VARCHAR(200),
    investir VARCHAR(200), passaporte VARCHAR(80), dificuldade VARCHAR(120),
    acompanhante VARCHAR(200), enc_nome VARCHAR(160), enc_contacto VARCHAR(32),
    compromisso VARCHAR(200), origem VARCHAR(80),
    pontuacao INT NOT NULL, resultado ENUM('reservado','espera') NOT NULL,
    utm_source VARCHAR(80), utm_campaign VARCHAR(80), ip VARCHAR(45), user_agent VARCHAR(255),
    INDEX (resultado), INDEX (criado_em)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  return $pdo;
}

function novo_codigo(): string {
  $abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
  $s = ''; for ($i = 0; $i < 6; $i++) $s .= $abc[random_int(0, strlen($abc) - 1)];
  return 'BT-' . $s;
}

function telefone(string $pais, string $num): string {
  $p = preg_replace('/\D/', '', $pais); $n = preg_replace('/\D/', '', $num);
  return ($p && $n) ? "+$p $n" : '';
}

/** Valida o POST. Devolve [dados, erros]. */
function validar(array $in): array {
  $E = []; $q = escolhas(); $v = [];
  $txt = fn($k, $max) => mb_substr(trim((string)($in[$k] ?? '')), 0, $max);
  $v['nome'] = $txt('nome', 160);           if (mb_strlen($v['nome']) < 3) $E['nome'] = 'Indique o nome completo.';
  $v['whatsapp'] = telefone($in['whatsapp_pais'] ?? '', $in['whatsapp'] ?? '');
  if (strlen(preg_replace('/\D/', '', $v['whatsapp'])) < 9) $E['whatsapp'] = 'Indique um número de WhatsApp válido.';
  $v['email'] = $txt('email', 190);         if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $E['email'] = 'Indique um e-mail válido.';
  $v['nascimento'] = $txt('nascimento', 10);
  $dt = DateTime::createFromFormat('!Y-m-d', $v['nascimento']);
  if (!$dt || $dt->format('Y-m-d') !== $v['nascimento'] || $dt > new DateTime() || (int)$dt->format('Y') < 1940) $E['nascimento'] = 'Indique a data de nascimento.';
  $v['provincia'] = $txt('provincia', 60);  if (!in_array($v['provincia'], PROVINCIAS, true)) $E['provincia'] = 'Escolha a província.';
  $v['curso'] = $txt('curso', 160);         if (mb_strlen($v['curso']) < 2) $E['curso'] = 'Indique o curso.';
  $v['escola'] = $txt('escola', 200);
  $pts = 0; $idx = [];
  foreach ($q as $k => $def) {
    $i = filter_var($in[$k] ?? null, FILTER_VALIDATE_INT);
    if ($i === false || !isset($def['opcoes'][$i])) { $E[$k] = 'Escolha uma opção.'; $v[$k] = null; continue; }
    $idx[$k] = $i; $v[$k] = $def['opcoes'][$i];
    $pts += $def['pts'][$i] ?? 0;
  }
  $v['enc_nome'] = ''; $v['enc_contacto'] = '';
  if (($idx['acompanhante'] ?? -1) === 0) {
    $v['enc_nome'] = $txt('enc_nome', 160);  if (mb_strlen($v['enc_nome']) < 3) $E['enc_nome'] = 'Indique o nome do encarregado.';
    $v['enc_contacto'] = telefone($in['enc_pais'] ?? '', $in['enc_contacto'] ?? '');
    if (strlen(preg_replace('/\D/', '', $v['enc_contacto'])) < 9) $E['enc_contacto'] = 'Indique o contacto do encarregado.';
  }
  $v['pontuacao'] = $pts;
  $v['_compromisso_sim'] = (($idx['compromisso'] ?? 1) === 0);
  $v['utm_source'] = $txt('utm_source', 80); $v['utm_campaign'] = $txt('utm_campaign', 80);
  return [$v, $E];
}

function gravar(array $v): array {
  global $CFG; $pdo = db();
  $pdo->beginTransaction();
  try {
    $res = ($v['pontuacao'] >= $CFG['pontuacao_minima'] && $v['_compromisso_sim']) ? 'reservado' : 'espera';
    if ($res === 'reservado' && $CFG['vagas']) {
      $n = (int)$pdo->query("SELECT COUNT(*) FROM inscricoes WHERE resultado='reservado' FOR UPDATE")->fetchColumn();
      if ($n >= (int)$CFG['vagas']) $res = 'espera';
    }
    $cols = ['nome','whatsapp','email','nascimento','genero','provincia','situacao','curso','escola','investir','passaporte',
             'dificuldade','acompanhante','enc_nome','enc_contacto','compromisso','origem','pontuacao','utm_source','utm_campaign'];
    $row = array_intersect_key($v, array_flip($cols));
    $row['resultado'] = $res;
    $row['ip'] = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
    $row['user_agent'] = mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
    for ($t = 0; $t < 5; $t++) {
      $row['codigo'] = novo_codigo();
      $k = array_keys($row);
      $st = $pdo->prepare('INSERT INTO inscricoes (' . implode(',', $k) . ') VALUES (:' . implode(',:', $k) . ')');
      try { $st->execute($row); break; }
      catch (PDOException $e) { if ($e->errorInfo[1] != 1062 || $t === 4) throw $e; }
    }
    $pdo->commit();
  } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
  return $row;
}

function notificar(array $row): void {
  global $CFG;
  if (!$CFG['notificar']) return;
  $estado = $row['resultado'] === 'reservado' ? 'PRIORITÁRIO' : 'Outros';
  $assunto = "[{$CFG['marca']}] Nova pré-inscrição: {$row['nome']} ({$estado}, {$row['pontuacao']} pts)";
  $campos = ['codigo'=>'Código','nome'=>'Nome','whatsapp'=>'WhatsApp','email'=>'E-mail','nascimento'=>'Nascimento','genero'=>'Género',
    'provincia'=>'Província','situacao'=>'Situação académica','curso'=>'Curso','escola'=>'Escola','investir'=>'Investimento',
    'passaporte'=>'Passaporte','dificuldade'=>'Dificuldade','acompanhante'=>'Acompanhante','enc_nome'=>'Encarregado',
    'enc_contacto'=>'Contacto do encarregado','compromisso'=>'Compromisso','origem'=>'Como soube','pontuacao'=>'Pontuação',
    'utm_source'=>'utm_source','utm_campaign'=>'utm_campaign'];
  $corpo = "Estado: $estado\n\n";
  foreach ($campos as $k => $l) if (($row[$k] ?? '') !== '') $corpo .= "$l: {$row[$k]}\n";
  $hdr = "From: {$CFG['marca']} <{$CFG['remetente']}>\r\nReply-To: {$row['email']}\r\nContent-Type: text/plain; charset=UTF-8";
  @mail($CFG['notificar'], '=?UTF-8?B?' . base64_encode($assunto) . '?=', $corpo, $hdr, '-f' . $CFG['remetente']);
}
