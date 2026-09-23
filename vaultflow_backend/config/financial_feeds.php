<?php

/**
 * Official Italian sources polled by `php artisan insights:fetch` for
 * regulation/tax/benefit updates. Each entry must be a real RSS/Atom feed.
 *
 * IMPORTANT: verify these URLs before relying on this in production —
 * government sites change their feed paths periodically, and these were
 * not (and could not be) tested from this environment. Update freely;
 * the fetch command skips any source that fails to respond.
 */
return [
    [
        'name' => 'Agenzia delle Entrate - Comunicati stampa',
        'url' => 'https://www.agenziaentrate.gov.it/portale/rss/comunicati-stampa.xml',
        'default_category' => 'NORMATIVA',
    ],
    [
        'name' => 'INPS - Notizie',
        'url' => 'https://www.inps.it/it/it/inps-comunica/notizie.rss.html',
        'default_category' => 'AGEVOLAZIONE',
    ],
    [
        'name' => 'Gazzetta Ufficiale - Serie Generale',
        'url' => 'https://www.gazzettaufficiale.it/rss/serie_generale',
        'default_category' => 'NORMATIVA',
    ],
];
