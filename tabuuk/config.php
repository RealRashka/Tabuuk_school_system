<?php
// Beddel halkan haddii MySQL-kaagu leeyahay password ama magac kale.
return [
    'dsn'      => 'mysql:host=localhost;dbname=tabuuk_school;charset=utf8mb4',
    'user'     => 'root',
    'password' => '',
    'idle_seconds' => 300,      // 5 daqiiqo haddaan waxba la taaban, waa lagaa saarayaa
    'timezone' => 'Africa/Mogadishu',

    // Macluumaadka dugsiga (bogga hore): halkan ka beddel
    'school' => [
        'school_name' => 'TABUUK School',
        'motto'       => 'Aqoon, Anshax iyo Horumar',
        'hero_title'  => 'Where every child learns, grows and leads',
        'hero_text'   => 'A primary and secondary school that combines strong academics, good character and close partnership with parents.',
        'about'       => 'TABUUK School serves children from Grade 1 to Grade 12. Our teachers focus on understanding, discipline and respect, and parents can follow attendance, results and fees online.',
        'address'     => 'Hodan, Mogadishu',
        'phone'       => '+252 61 5000000',
        'email'       => 'info@tabuuk.school',
    ],
];
