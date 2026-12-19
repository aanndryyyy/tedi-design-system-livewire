<?php

// The sample content of angular/src/tedi/components/layout/top-nav/top-nav.stories.ts
// (Angular 11.0.0): `marriage`, `familyGroups` and `documents`. Required by
// the TopNav stories, which cannot share PHP variables through @include.

$marriage = ['title' => 'Abielu', 'links' => ['Abiellumine', 'Abielu lahutamine', 'Kooselu registreerimine']];

return [
    'marriage' => $marriage,
    'familyGroups' => [
        $marriage,
        ['title' => 'Dokumendid', 'links' => [
            'Perekonnasündmuse tõend ja abieluvõimetõend',
            'Rahvastikuregistri väljavõte',
            'Teatis ja perekonnaseisundi kinnitatud koopia',
        ]],
        ['title' => 'Lapse saamine', 'links' => [
            'Lapsendamine',
            'Raseduse planeerimine',
            'Viljatus ja kunstlik viljastamine',
        ]],
        ['title' => 'Sünnitus', 'links' => [
            'Ennetähtaegse lapse sünd ja toetused',
            'Erivajadusega lapse sünd',
            'Kodusünnitus',
            'Lapsest loobumine',
            'Rasedus, rasedusega arvele võtmine ja sünnitus',
        ]],
        ['title' => 'Abi', 'links' => [
            'Kohaliku omavalitsuse sotsiaalabi',
            'Kohaliku omavalitsuse sünnitoetus',
            'Lasteaiakoht ja selle taotlemine',
        ]],
        ['title' => 'Vanemas eas toimetulek', 'links' => ['Eakate toimetulek ja hoolekanne', 'Tervishoid vanemas eas']],
        ['title' => 'Elulised muutused', 'links' => [
            'Nime muutmine',
            'Soo muutmine',
            'Surma registreerimine ja matused',
            'Lemmikloom',
        ]],
    ],
    'documents' => ['title' => 'Dokumendid', 'links' => [
        'Lastega perede nõustamine',
        'Lapsendamine',
        'Terviseprobleemiga laps',
    ]],
];
