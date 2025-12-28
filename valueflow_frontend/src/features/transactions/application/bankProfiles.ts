/**
 * Italian Bank Profiles for CSV Import
 * Each profile defines how to parse that bank's specific CSV format
 */

import { BankProfile } from "../domain/types";

/**
 * Fineco Bank
 * Export: Movimenti → Esporta CSV
 * Format: Semicolon separated, Italian date format
 */
export const FINECO: BankProfile = {
  id: "fineco",
  name: "Fineco Bank",
  country: "IT",
  logo: "fineco.svg",
  csvConfig: {
    encoding: "utf-8",
    delimiter: ";",
    dateFormat: "DD/MM/YYYY",
    decimalSeparator: ",",
    hasHeader: true,
    skipRows: 0,
    columns: {
      date: "Data",
      description: "Descrizione",
      amount: "Importo",
      balance: "Saldo",
    },
  },
};

/**
 * Intesa Sanpaolo
 * Export: Lista movimenti → Scarica XLS/CSV
 */
export const INTESA_SANPAOLO: BankProfile = {
  id: "intesa-sanpaolo",
  name: "Intesa Sanpaolo",
  country: "IT",
  logo: "intesa.svg",
  csvConfig: {
    encoding: "iso-8859-1",
    delimiter: ";",
    dateFormat: "DD/MM/YYYY",
    decimalSeparator: ",",
    hasHeader: true,
    skipRows: 0,
    columns: {
      date: "Data operazione",
      description: "Descrizione",
      debit: "Addebiti",
      credit: "Accrediti",
      balance: "Saldo",
    },
  },
};

/**
 * UniCredit
 * Export: Movimenti → Export CSV
 */
export const UNICREDIT: BankProfile = {
  id: "unicredit",
  name: "UniCredit",
  country: "IT",
  logo: "unicredit.svg",
  csvConfig: {
    encoding: "utf-8",
    delimiter: ";",
    dateFormat: "DD.MM.YYYY",
    decimalSeparator: ",",
    hasHeader: true,
    skipRows: 0,
    columns: {
      date: "Data Valuta",
      description: "Descrizione",
      debit: "Dare",
      credit: "Avere",
      reference: "Riferimento",
    },
  },
};

/**
 * N26 (Italia)
 * Export: App → Statistiche → Scarica CSV
 * Format: Standard CSV, ISO dates
 */
export const N26: BankProfile = {
  id: "n26",
  name: "N26",
  country: "IT",
  logo: "n26.svg",
  csvConfig: {
    encoding: "utf-8",
    delimiter: ",",
    dateFormat: "YYYY-MM-DD",
    decimalSeparator: ".",
    hasHeader: true,
    skipRows: 0,
    columns: {
      date: "Date",
      description: "Payee",
      amount: "Amount (EUR)",
      category: "Category",
      reference: "Reference",
    },
  },
};

/**
 * Revolut
 * Export: Statements → Export CSV
 */
export const REVOLUT: BankProfile = {
  id: "revolut",
  name: "Revolut",
  country: "IT",
  logo: "revolut.svg",
  csvConfig: {
    encoding: "utf-8",
    delimiter: ",",
    dateFormat: "DD MMM YYYY", // e.g. "24 Dec 2024"
    decimalSeparator: ".",
    hasHeader: true,
    skipRows: 0,
    columns: {
      date: "Started Date",
      description: "Description",
      amount: "Amount",
      balance: "Balance",
      category: "Category",
      reference: "Reference",
    },
  },
};

/**
 * ING Italia
 * Export: Movimenti → Scarica CSV
 */
export const ING_ITALIA: BankProfile = {
  id: "ing-italia",
  name: "ING Italia",
  country: "IT",
  logo: "ing.svg",
  csvConfig: {
    encoding: "utf-8",
    delimiter: ";",
    dateFormat: "DD/MM/YYYY",
    decimalSeparator: ",",
    hasHeader: true,
    skipRows: 1, // ING has an extra header row
    columns: {
      date: "Data contabile",
      description: "Descrizione",
      amount: "Importo",
      balance: "Saldo",
    },
  },
};

/**
 * Poste Italiane (BancoPosta)
 * Export: Lista movimenti → Esporta
 * Columns: Data Contabile, Data Valuta, Addebiti (euro), Accrediti (euro), Descrizione operazioni
 */
export const BANCOPOSTA: BankProfile = {
  id: "bancoposta",
  name: "BancoPosta",
  country: "IT",
  logo: "poste.svg",
  csvConfig: {
    encoding: "utf-8",
    delimiter: ";",
    dateFormat: "DD/MM/YYYY",
    decimalSeparator: ",",
    hasHeader: true,
    skipRows: 0, // No extra rows before header in exported CSV
    columns: {
      date: "Data Contabile",
      valueDate: "Data Valuta",
      description: "Descrizione operazioni",
      debit: "Addebiti (euro)",
      credit: "Accrediti (euro)",
    },
  },
};

/**
 * BPER Banca
 * Export: Movimenti → CSV
 */
export const BPER: BankProfile = {
  id: "bper",
  name: "BPER Banca",
  country: "IT",
  logo: "bper.svg",
  csvConfig: {
    encoding: "utf-8",
    delimiter: ";",
    dateFormat: "DD/MM/YYYY",
    decimalSeparator: ",",
    hasHeader: true,
    skipRows: 0,
    columns: {
      date: "Data",
      description: "Causale",
      debit: "Dare",
      credit: "Avere",
    },
  },
};

/**
 * Banco BPM
 * Export: Estratto conto → Download CSV
 */
export const BANCO_BPM: BankProfile = {
  id: "banco-bpm",
  name: "Banco BPM",
  country: "IT",
  logo: "bancobpm.svg",
  csvConfig: {
    encoding: "utf-8",
    delimiter: ";",
    dateFormat: "DD/MM/YYYY",
    decimalSeparator: ",",
    hasHeader: true,
    skipRows: 0,
    columns: {
      date: "Data Operazione",
      description: "Descrizione",
      amount: "Importo",
      balance: "Saldo Disponibile",
    },
  },
};

/**
 * All supported Italian banks
 */
export const ITALIAN_BANKS: BankProfile[] = [
  FINECO,
  INTESA_SANPAOLO,
  UNICREDIT,
  N26,
  REVOLUT,
  ING_ITALIA,
  BANCOPOSTA,
  BPER,
  BANCO_BPM,
];

/**
 * Get bank profile by ID
 */
export const getBankProfile = (id: string): BankProfile | undefined => {
  return ITALIAN_BANKS.find((bank) => bank.id === id);
};
