<?php
// Configuração do formulário de pré-inscrição Braleza Travel.
// Edite estes valores; o formulário lê tudo daqui.
return [
  'marca'        => 'Braleza Travel',
  'endereco'     => 'Av. 21 de Janeiro, Bairro Cassequel, Edf. Procenter, lado oposto à Academia 1º de Agosto, Luanda',
  'titulo'       => 'Pré-inscrição para Bolsa de Estudos',
  'whatsapp'     => '244900000000',   // número da Braleza (só dígitos, com 244)
  'notificar'    => 'comercial@braleza.com', // recebe um e-mail por inscrição ('' para desligar)
  'remetente'    => 'inscricoes@braleza.com',
  'pontuacao_minima' => 60,
  'vagas'        => null,             // número máximo de lugares reservados; null = sem limite
  'aberto'       => true,             // false fecha o formulário
  'admin_email'  => 'admin@exemplo.ao',
  'admin_hash'   => 'GERAR_COM_password_hash()',
  'db' => ['host'=>'localhost','name'=>'braleza_form','user'=>'braleza_form','pass'=>'ALTERAR'],
];
