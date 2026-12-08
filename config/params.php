<?php

use PHPMailer\PHPMailer\PHPMailer;

return [
    'adminEmail' => 'admin@example.com',
    'senderEmail' => 'noreply@example.com',
    'senderName' => 'Example.com mailer',
    'webservice' => [
        'autorizacao' => [
            'email' => '',
            'password' => '',
            'grant_type' => 'password',
            'client_id' => 'c'
        ]
    ],

    'access' => [
        'acesso-basico' => '092020001',
    ],
    'sistema-logado' => 92,

    // Elegibilidade dos participantes (participante/default/elegibilidade)
    'elegibilidade' => [
        'destaque'        => 0.75, // frequência mínima para "Destaque" (ponto positivo)
        'atencao'         => 0.50, // abaixo disso: "Atenção"
        'faltasSeguidas'  => 3,    // faltas seguidas sem justificativa que geram "Atenção"
        'minimoRegistros' => 3,    // abaixo disso: "Dados insuficientes"
        'periodoDias'     => 90,   // período padrão analisado (0 = todo o histórico)
    ],
    'phpMailerConfig' => [
        'host' => 'smtp.office365.com',
        'username' => '',
        'password' => '',
        'port' => 587,
    ],
];
