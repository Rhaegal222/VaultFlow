export const en = {
  title: "Transactions",
  subtitle: "Import and manage your account movements",
  import: "Import",
  import_csv: "Import CSV",
  add_manual: "Add Manual",

  // Import wizard
  wizard: {
    title: "Import Transactions",
    step1_title: "Select Bank",
    step1_desc: "Choose your bank for automatic parsing",
    step2_title: "Upload File",
    step2_desc: "Drag the CSV file exported from your bank",
    step3_title: "Preview",
    step3_desc: "Review transactions before import",
    step4_title: "Completed",
    step4_desc: "Transactions imported successfully",

    select_bank: "Select bank",
    drop_file: "Drop the CSV file here",
    or_click: "or click to select",
    supported_formats: "Supported formats: .csv",
    parsing: "Parsing...",
    found_transactions: "{{count}} transactions found",
    import_button: "Import {{count}} transactions",
    skip_duplicates: "Skip duplicates",
    auto_categorize: "Auto-categorize",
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
    other: "Other (generic CSV)",
  },

  // Transaction list
  list: {
    empty: "No transactions",
    empty_desc: "Import movements from your bank or add them manually",
    filter_all: "All",
    filter_income: "Income",
    filter_expense: "Expenses",
    filter_transfer: "Transfers",
    search_placeholder: "Search description, amount or date...",
  },

  // Categories
  categories: {
    food: "Groceries",
    restaurant: "Restaurants",
    transport: "Transport",
    utilities: "Utilities",
    health: "Health",
    shopping: "Shopping",
    subscriptions: "Subscriptions",
    insurance: "Insurance",
    salary: "Salary",
    bonus: "Bonus",
    refund: "Refund",
    transfer: "Transfer",
    other: "Other",
  },

  // Card/Modal
  card: {
    reconciled: "Reconciled",
    imported: "Imported",
    manual: "Manual",
  },

  modal: {
    title_add: "New Transaction",
    title_edit: "Edit Transaction",
    date: "Date",
    amount: "Amount",
    type: "Type",
    description: "Description",
    category: "Category",
    account: "Account",
    from_account: "From account",
    to_account: "To account",
    notes: "Notes",
  },

  // Stats
  stats: {
    total_income: "Total Income",
    total_expense: "Total Expenses",
    balance: "Balance",
    this_month: "This month",
  },
};
