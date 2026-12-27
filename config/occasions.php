<?php

/*
 * Occasions shown on the home page. Dates are month-day (MM-DD), repeat every year, and both ends are included.
 * 'theme' picks the screen effect: snow, confetti, fireworks, flags or none. ":year" and ":next" become this year and next year.
 * Moving dates (Eid, Ashura ...) are not listed here: they come from the school calendar (holidays) automatically.
 */
return [
    // Falling snow in winter. Set 'winter' to [] or use HOME_EFFECTS=false in .env to turn it off.
    'effects' => env('HOME_EFFECTS', true),
    'winter' => ['start' => '12-15', 'end' => '02-10'],

    'list' => [
        ['key' => 'christmas', 'start' => '12-24', 'end' => '12-26', 'emoji' => '🎄', 'theme' => 'snow',
            'text' => 'ڪرسمس جون مبارڪون! مسيحي ڀائرن ۽ ڀينرن کي دل جون واڌايون.'],
        ['key' => 'quaid-birth', 'start' => '12-25', 'end' => '12-25', 'emoji' => '🇵🇰', 'theme' => 'flags',
            'text' => 'قائداعظم محمد علي جناح جي ڄم جي ڏينهن جون مبارڪون.'],
        ['key' => 'benazir', 'start' => '12-27', 'end' => '12-27', 'emoji' => '🕯️', 'theme' => 'none',
            'photos' => ['images/occasions/benazir/1.jpg', 'images/occasions/benazir/2.jpg', 'images/occasions/benazir/3.jpg', 'images/occasions/benazir/4.jpg', 'images/occasions/benazir/5.jpg', 'images/occasions/benazir/6.jpg', 'images/occasions/benazir/7.jpg'],
            'text' => "شهيد محترمه بينظير ڀٽو جي ورسي.\nالله پاڪ انهن کي جنت ۾ جاءِ ڏئي. آمين"],
        ['key' => 'new-year-eve', 'start' => '12-31', 'end' => '12-31', 'emoji' => '🎆', 'theme' => 'fireworks', 'style' => 'nye', 'badge' => ':year',
            'text' => 'سال :year جو آخري ڏينهن.'],
        ['key' => 'new-year', 'start' => '01-01', 'end' => '01-02', 'emoji' => '🎉', 'theme' => 'fireworks',
            'text' => 'نئون سال :year مبارڪ! الله ڪري هي سال سڀني لاءِ خوشين ۽ ڪاميابين وارو ثابت ٿئي.'],
        ['key' => 'kashmir', 'start' => '02-05', 'end' => '02-05', 'emoji' => '🇵🇰', 'theme' => 'flags',
            'text' => 'ڪشمير سان يڪجهتي جو ڏينهن.'],
        ['key' => 'pakistan-day', 'start' => '03-23', 'end' => '03-23', 'emoji' => '🇵🇰', 'theme' => 'flags',
            'text' => 'يوم پاڪستان مبارڪ!'],
        ['key' => 'labour', 'start' => '05-01', 'end' => '05-01', 'emoji' => '🛠️', 'theme' => 'none',
            'text' => 'مزدور ڏينهن مبارڪ!'],
        ['key' => 'independence', 'start' => '08-13', 'end' => '08-14', 'emoji' => '🇵🇰', 'theme' => 'flags',
            'text' => 'جشن آزادي مبارڪ! پاڪستان زنده باد!'],
        ['key' => 'defence', 'start' => '09-06', 'end' => '09-06', 'emoji' => '🇵🇰', 'theme' => 'none',
            'text' => 'يوم دفاع. وطن جي محافظن کي سلام.'],
        ['key' => 'quaid-death', 'start' => '09-11', 'end' => '09-11', 'emoji' => '🕊️', 'theme' => 'none',
            'text' => 'بانيءِ پاڪستان قائداعظم جي ورسي.'],
        ['key' => 'iqbal', 'start' => '11-09', 'end' => '11-09', 'emoji' => '📖', 'theme' => 'none',
            'text' => 'يوم اقبال. علامه اقبال کي ياد ڪندي.'],
    ],
];
