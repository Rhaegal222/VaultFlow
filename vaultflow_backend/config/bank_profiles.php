<?php

/**
 * Italian bank CSV import profiles.
 *
 * Mirrors vaultflow_frontend/src/features/transactions/application/bankProfiles.ts
 * (the frontend's bundled ITALIAN_BANKS list). The frontend fetches this
 * list at startup via App\Http\Controllers\Api\V1\ReferenceDataController
 * and merges it into its own bundled copy, so keep the two in sync when
 * adding/editing a bank — VaultFlow works fully offline by design, this
 * endpoint only ever enriches the client's defaults.
 */
return [
    [
        'id' => 'fineco',
        'name' => 'Fineco Bank',
        'country' => 'IT',
        'logo' => 'fineco.svg',
        'csvConfig' => [
            'encoding' => 'utf-8',
            'delimiter' => ';',
            'dateFormat' => 'DD/MM/YYYY',
            'decimalSeparator' => ',',
            'hasHeader' => true,
            'skipRows' => 0,
            'columns' => [
                'date' => 'Data',
                'description' => 'Descrizione',
                'amount' => 'Importo',
                'balance' => 'Saldo',
            ],
        ],
    ],
    [
        'id' => 'intesa-sanpaolo',
        'name' => 'Intesa Sanpaolo',
        'country' => 'IT',
        'logo' => 'intesa.svg',
        'csvConfig' => [
            'encoding' => 'iso-8859-1',
            'delimiter' => ';',
            'dateFormat' => 'DD/MM/YYYY',
            'decimalSeparator' => ',',
            'hasHeader' => true,
            'skipRows' => 0,
            'columns' => [
                'date' => 'Data operazione',
                'description' => 'Descrizione',
                'debit' => 'Addebiti',
                'credit' => 'Accrediti',
                'balance' => 'Saldo',
            ],
        ],
    ],
    [
        'id' => 'unicredit',
        'name' => 'UniCredit',
        'country' => 'IT',
        'logo' => 'unicredit.svg',
        'csvConfig' => [
            'encoding' => 'utf-8',
            'delimiter' => ';',
            'dateFormat' => 'DD.MM.YYYY',
            'decimalSeparator' => ',',
            'hasHeader' => true,
            'skipRows' => 0,
            'columns' => [
                'date' => 'Data Valuta',
                'description' => 'Descrizione',
                'debit' => 'Dare',
                'credit' => 'Avere',
                'reference' => 'Riferimento',
            ],
        ],
    ],
    [
        'id' => 'n26',
        'name' => 'N26',
        'country' => 'IT',
        'logo' => 'n26.svg',
        'csvConfig' => [
            'encoding' => 'utf-8',
            'delimiter' => ',',
            'dateFormat' => 'YYYY-MM-DD',
            'decimalSeparator' => '.',
            'hasHeader' => true,
            'skipRows' => 0,
            'columns' => [
                'date' => 'Date',
                'description' => 'Payee',
                'amount' => 'Amount (EUR)',
                'category' => 'Category',
                'reference' => 'Reference',
            ],
        ],
    ],
    [
        'id' => 'revolut',
        'name' => 'Revolut',
        'country' => 'IT',
        'logo' => 'revolut.svg',
        'csvConfig' => [
            'encoding' => 'utf-8',
            'delimiter' => ',',
            'dateFormat' => 'DD MMM YYYY',
            'decimalSeparator' => '.',
            'hasHeader' => true,
            'skipRows' => 0,
            'columns' => [
                'date' => 'Started Date',
                'description' => 'Description',
                'amount' => 'Amount',
                'balance' => 'Balance',
                'category' => 'Category',
                'reference' => 'Reference',
            ],
        ],
    ],
    [
        'id' => 'ing-italia',
        'name' => 'ING Italia',
        'country' => 'IT',
        'logo' => 'ing.svg',
        'csvConfig' => [
            'encoding' => 'utf-8',
            'delimiter' => ';',
            'dateFormat' => 'DD/MM/YYYY',
            'decimalSeparator' => ',',
            'hasHeader' => true,
            'skipRows' => 1,
            'columns' => [
                'date' => 'Data contabile',
                'description' => 'Descrizione',
                'amount' => 'Importo',
                'balance' => 'Saldo',
            ],
        ],
    ],
    [
        'id' => 'bancoposta',
        'name' => 'BancoPosta',
        'country' => 'IT',
        'logo' => 'poste.svg',
        'csvConfig' => [
            'encoding' => 'utf-8',
            'delimiter' => ';',
            'dateFormat' => 'DD/MM/YYYY',
            'decimalSeparator' => ',',
            'hasHeader' => true,
            'skipRows' => 0,
            'columns' => [
                'date' => 'Data Contabile',
                'valueDate' => 'Data Valuta',
                'description' => 'Descrizione operazioni',
                'debit' => 'Addebiti (euro)',
                'credit' => 'Accrediti (euro)',
            ],
        ],
    ],
    [
        'id' => 'bper',
        'name' => 'BPER Banca',
        'country' => 'IT',
        'logo' => 'bper.svg',
        'csvConfig' => [
            'encoding' => 'utf-8',
            'delimiter' => ';',
            'dateFormat' => 'DD/MM/YYYY',
            'decimalSeparator' => ',',
            'hasHeader' => true,
            'skipRows' => 0,
            'columns' => [
                'date' => 'Data',
                'description' => 'Causale',
                'debit' => 'Dare',
                'credit' => 'Avere',
            ],
        ],
    ],
    [
        'id' => 'banco-bpm',
        'name' => 'Banco BPM',
        'country' => 'IT',
        'logo' => 'bancobpm.svg',
        'csvConfig' => [
            'encoding' => 'utf-8',
            'delimiter' => ';',
            'dateFormat' => 'DD/MM/YYYY',
            'decimalSeparator' => ',',
            'hasHeader' => true,
            'skipRows' => 0,
            'columns' => [
                'date' => 'Data Operazione',
                'description' => 'Descrizione',
                'amount' => 'Importo',
                'balance' => 'Saldo Disponibile',
            ],
        ],
    ],
];
