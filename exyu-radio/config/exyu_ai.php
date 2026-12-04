<?php

/*
| AI agents configuration (static part). Runtime settings – API key, default model, budgets,
| modes and rules – are edited in Admin → AI agenti and stored in the database.
*/
return [
    'provider' => 'anthropic',

    'default_model' => 'claude-opus-5-5',

    // USD per million tokens (input / output). Used to compute and cap spend.
    'models' => [
        'claude-opus-5-5' => ['label' => 'Claude Opus 5.5 (najbolji kvalitet)', 'input' => 4.00, 'output' => 20.00, 'web_search' => true, 'fallbacks' => true],
        'claude-sonnet-5-5' => ['label' => 'Claude Sonnet 5.5 (brži, jeftiniji)', 'input' => 2.00, 'output' => 10.00, 'web_search' => true, 'fallbacks' => true],
        'claude-haiku-5-5' => ['label' => 'Claude Haiku 5.5 (najjeftiniji, za moderaciju)', 'input' => 0.10, 'output' => 0.50, 'web_search' => false, 'fallbacks' => false],
    ],

    // USD per web search request (server-side web search tool).
    'web_search_price' => 0.01,

    'timeout' => 120,

    // AI music journalist (2.4.1) – themes for ExYu Magazine.
    'journalist_categories' => [
        'pop_rock' => 'ExYu pop i rok muzika',
        'decades' => 'Muzička scena 1970-ih, 1980-ih i 1990-ih',
        'legends' => 'Legendarni izvođači i bendovi',
        'album_stories' => 'Istorija albuma i pesama',
        'new_wave' => 'Novi talas i alternativna scena',
        'festivals' => 'Muzički festivali i koncerti',
        'trivia' => 'Zanimljivosti iz muzičke istorije',
        'on_this_day' => 'Na današnji dan u ExYu muzičkoj istoriji',
        'news' => 'Aktuelne vesti i događaji vezani za ExYu muziku',
    ],

    // 2.7.0 – "Ex-Yu Muzičke Zanimljivosti": kinds of stories (the agent rotates through the selected ones).
    'trivia_topics' => [
        'on_this_day' => 'Na današnji dan',
        'birthdays' => 'Rođendani muzičara',
        'remembrance' => 'Godišnjice smrti (sećanje)',
        'anniversaries' => 'Godišnjice osnivanja bendova, albuma i pesama',
        'concerts' => 'Istorijski koncerti i turneje',
        'stories' => 'Priče iza pesama i albuma',
        'little_known' => 'Manje poznate činjenice',
        'recording' => 'Detalji snimanja i produkcije',
        'collaborations' => 'Saradnje i rivalstva',
        'comebacks' => 'Povratci, reizdanja i turneje',
        'news' => 'Aktuelne vesti i nova izdanja',
        'archive' => 'Arhivski intervjui i materijali',
    ],

    'topic_categories' => [
        'history' => 'Istorija jugoslovenske pop i rok muzike',
        'bands' => 'Kultni bendovi i solo izvođači',
        'song_stories' => 'Priče iza pesama, tekstova i albuma',
        'festivals' => 'Festivali i koncerti',
        'genres' => 'Novi talas, pank, disko i drugi žanrovi',
        'scenes' => 'Muzičke scene gradova',
        'media' => 'Muzički časopisi, radio stanice i TV emisije',
        'labels' => 'Jugoton, PGP RTB/RTS i druge diskografske kuće',
        'hits' => 'Kako su nastajali trajni hitovi',
        'forgotten' => 'Zaboravljeni izvođači, albumi i pesme',
        'then_now' => 'Muzički trendovi nekad i sad',
        'gear' => 'Muzička oprema, studiji i produkcija tog vremena',
    ],
];
