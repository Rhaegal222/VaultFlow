export const it = {
  title: "Transazioni",
  subtitle: "Importa e gestisci i movimenti del tuo conto",
  import: "Importa",
  import_csv: "Importa CSV",
  add_manual: "Aggiungi Manuale",

  // Import wizard
  wizard: {
    title: "Importa Transazioni",
    step1_title: "Seleziona Banca",
    step1_desc: "Scegli la tua banca per il parsing automatico",
    step2_title: "Carica File",
    step2_desc: "Trascina il file CSV esportato dalla banca",
    step3_title: "Anteprima",
    step3_desc: "Rivedi le transazioni prima dell'importazione",
    step4_title: "Completato",
    step4_desc: "Transazioni importate con successo",

    select_bank: "Seleziona banca",
    drop_file: "Trascina il file CSV qui",
    or_click: "oppure clicca per selezionare",
    supported_formats: "Formati supportati: .csv",
    parsing: "Analisi in corso...",
    found_transactions: "{{count}} transazioni trovate",
    import_button: "Importa {{count}} transazioni",
    skip_duplicates: "Salta duplicati",
    auto_categorize: "Auto-categorizza",
  },

  // Banks
  banks: {
    fineco: "Fineco Bank",
    intesa: "Intesa Sanpaolo",
    unicredit: "UniCredit",
    n26: "N26",
    revolut: "Revolut",
    ing: "ING Italia",
    poste: "Poste Italiane",
    bper: "BPER Banca",
    bancobpm: "Banco BPM",
    other: "Altro (CSV generico)",
  },

  // Transaction list
  list: {
    empty: "Nessuna transazione",
    empty_desc: "Importa i movimenti dalla tua banca o aggiungili manualmente",
    filter_all: "Tutte",
    filter_income: "Entrate",
    filter_expense: "Uscite",
    filter_transfer: "Giroconti",
    search_placeholder: "Cerca descrizione, importo o data...",
  },

  // Categories
  categories: {
    food: "Alimentari",
    restaurant: "Ristoranti",
    transport: "Trasporti",
    utilities: "Utenze",
    health: "Salute",
    shopping: "Shopping",
    subscriptions: "Abbonamenti",
    insurance: "Assicurazione",
    salary: "Stipendio",
    bonus: "Bonus",
    refund: "Rimborso",
    transfer: "Giroconto",
    other: "Altro",
  },

  // Card/Modal
  card: {
    reconciled: "Riconciliata",
    imported: "Importata",
    manual: "Manuale",
  },

  modal: {
    title_add: "Nuova Transazione",
    title_edit: "Modifica Transazione",
    date: "Data",
    amount: "Importo",
    type: "Tipo",
    description: "Descrizione",
    category: "Categoria",
    account: "Conto",
    from_account: "Da conto",
    to_account: "A conto",
    notes: "Note",
  },

  // Stats
  stats: {
    total_income: "Totale Entrate",
    total_expense: "Totale Uscite",
    balance: "Bilancio",
    this_month: "Questo mese",
  },
};
