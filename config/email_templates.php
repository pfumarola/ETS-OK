<?php

return [
    'types' => [
        'invito_ammissione' => [
            'label' => 'Invito domanda ammissione',
            'default_subject' => '[{{appName}}] Invito a presentare domanda di ammissione',
            'default_body' => '<p>Buongiorno,</p><p>Sei stato/a invitato/a a presentare domanda di ammissione come socio presso {{appName}}.</p><p>Clicca sul link qui sotto per compilare il modulo (il link è personale e a uso singolo):</p><p><a href="{{link}}">{{link}}</a></p><p>Il link è valido per {{expiry_days}} giorni. Non condividerlo con altri.</p><p>Cordiali saluti,<br>{{appName}}</p>',
            'default_subject_en' => '[{{appName}}] Invitation to apply for membership',
            'default_body_en' => '<p>Hello,</p><p>You have been invited to apply for membership of {{appName}}.</p><p>Click the link below to fill in the form (the link is personal and can be used only once):</p><p><a href="{{link}}">{{link}}</a></p><p>The link is valid for {{expiry_days}} days. Please do not share it.</p><p>Kind regards,<br>{{appName}}</p>',
            'placeholders' => [
                'link' => 'Link per compilare la domanda (a uso singolo); nel testo inglese apre il modulo in inglese',
                'expiry_days' => 'Giorni di validità del link',
                'quota_importo' => 'Importo quota annuale formattato (es. 50,00)',
                'appName' => 'Nome associazione',
                'year' => 'Anno corrente',
            ],
        ],
        'ricevuta' => [
            'label' => 'Ricevuta inviata per email',
            'default_subject' => '[{{appName}}] Ricevuta n. {{receipt_number}}',
            'default_body' => '<p>Buongiorno,</p><p>In allegato trovi la ricevuta n. <strong>{{receipt_number}}</strong> emessa il {{receipt_issued_at}}.</p><p>Saluti,<br>{{appName}}</p>',
            'default_subject_en' => '[{{appName}}] Receipt no. {{receipt_number}}',
            'default_body_en' => '<p>Hello,</p><p>Please find attached receipt no. <strong>{{receipt_number}}</strong> issued on {{receipt_issued_at}}.</p><p>Best regards,<br>{{appName}}</p>',
            'placeholders' => [
                'receipt_number' => 'Numero ricevuta',
                'receipt_issued_at' => 'Data emissione (formattata)',
                'appName' => 'Nome associazione',
                'receipt_amount' => 'Importo (opzionale)',
                'recipient_name' => 'Nome destinatario (opzionale)',
                'year' => 'Anno corrente',
            ],
        ],
        'notifica_approvazione_socio' => [
            'label' => 'Notifica approvazione socio',
            'default_subject' => '[{{appName}}] Domanda di ammissione accolta – benvenuto/a tra i soci',
            'default_body' => '<p>Buongiorno {{member_name}},</p><p>La tua domanda di ammissione è stata accolta. Sei stato/a iscritto/a come socio presso {{appName}}.</p><p>Ti invitiamo a saldare la quota sociale di <strong>€ {{quota_importo}}</strong> per l\'anno in corso.</p><p>Cordiali saluti,<br>{{appName}}</p>',
            'default_subject_en' => '[{{appName}}] Membership application accepted – welcome',
            'default_body_en' => '<p>Hello {{member_name}},</p><p>Your membership application has been accepted. You are now registered as a member of {{appName}}.</p><p>Please pay the membership fee of <strong>€ {{quota_importo}}</strong> for the current year.</p><p>Kind regards,<br>{{appName}}</p>',
            'placeholders' => [
                'appName' => 'Nome associazione',
                'member_name' => 'Nome e cognome del socio',
                'quota_importo' => 'Importo quota annuale formattato (es. 50,00)',
                'iban' => 'IBAN del conto bancario per il bonifico (facoltativo)',
                'year' => 'Anno corrente',
                'signed_token' => 'Token firmato del socio (id, email, scadenza), da usare in un link verso un servizio esterno, es. https://esempio.it/attiva?token={{signed_token}}. Si verifica con l\'API /api/v1/signed-tokens/verify',
                'expiry_days' => 'Giorni di validità del token firmato',
            ],
        ],
    ],
];
