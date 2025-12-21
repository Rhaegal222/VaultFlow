export const resources = {
  it: {
    translation: {
      landing: {
        title: "VaultFlow",
        subtitle: "La cassaforte digitale che progetta il tuo futuro.\nPiattaforma stateless. Nessun database. I tuoi dati, il tuo file.",
        upload_title: "Carica Vault",
        upload_desc: "Riprendi da dove hai lasciato caricando il tuo file .json personale.",
        upload_btn: "Seleziona File",
        new_title: "Inizia da Zero",
        new_desc: "Configura una nuova struttura per l'anno corrente. Include wizard di profilazione.",
        new_btn: "Crea Nuovo",
        error_json: "Impossibile leggere il file. Assicurati che sia un JSON valido di VaultFlow.",
        error_meta: "Formato file non valido. Manca metadati o yearsData."
      },
      sidebar: {
        temporal_panel: "Pannello Temporale",
        annual_progress: "Completamento Annuale",
        monthly_progress: "Completamento Mensile",
        net_worth: "Patrimonio Netto",
        
        group_analysis: "Analisi",
        group_management: "Gestione",
        group_specialist: "Specialist",
        group_system: "Sistema",

        active_statement: "Rendiconto Attivo",
        strategy: "Strategia Mensile",
        assets_accounts: "Asset & Conti",
        funds_goals: "Fondi & Obiettivi",
        lifestyle: "Costi Fissi & Lifestyle",
        garage_vault: "Garage Vault",
        configuration: "Configurazione",
        
        search_placeholder: "Cerca asset...",
        logout: {
            title: "Modifiche non salvate!",
            message: "Hai delle modifiche in sospeso. Se esci ora senza scaricare il file, i dati andranno persi per sempre.",
            save_exit: "Salva & Esci",
            exit_nosave: "Esci senza salvare",
            cancel: "Annulla"
        }
      },
      nav: {
        dash: "Dash",
        asset: "Asset",
        funds: "Fondi",
        garage: "Garage"
      },
      header: {
        new_year: "Nuovo Anno {{year}}",
        finalize_year: "Finalizza Anno",
        delete_statement: "Elimina Rendiconto",
        end_session: "Termina Sessione",
        exit: "Esci",
        save: "Salva"
      },
      dashboard: {
          liquidity: "Liquidità Totale",
          investments: "Investimenti",
          strategy_title: "Bancomat Inverso",
          funds_title: "Fondi & Obiettivi",
          no_funds: "Nessun fondo configurato."
      },
      assets: {
          title: "Asset & Conti",
          subtitle: "Gestione patrimoniale dinamica",
          liquidity: "Liquidità",
          investments: "Investimenti",
          physical: "Fisico",
          rate: "Tasso",
          balance: "Saldo",
          projected: "Proiettato (1a)",
          monthly_yield: "Rendimento Mensile",
          weekly_target: "Target Settimanale"
      },
      funds: {
          title: "Fondi & Obiettivi",
          subtitle: "Sinking Funds e Risparmi",
          target: "Obiettivo",
          current: "Attuale",
          allocation: "Allocazione",
          add_fund: "Aggiungi Fondo",
          allocate_monthly: "Accantona Mensile",
          up_to_date: "Tutto aggiornato",
          future_date_warning: "Non puoi accantonare in anticipo"
      },
      garage: {
          title: "Garage Vault",
          subtitle: "Gestione flotta e costi veicoli",
          add_vehicle: "Aggiungi Veicolo",
          sync_fund: "Sincronizza Fondo",
          sync_done: "Sincronizzato",
          sync_completed: "Sincronizzazione completata! Il fondo è stato aggiornato con i costi del veicolo.",
          new_vehicle: "Nuovo Veicolo",
          save_vehicle: "Salva Veicolo",
          vehicle_name_placeholder: "Nome Veicolo (es. Mercedes W168)",
          costs: {
              tax: "Bollo",
              insurance: "Assicurazione",
              inspection: "Revisione",
              maintenance: "Manutenzione"
          },
          total_annual: "Costo Annuale",
          monthly_impact: "Impatto Mensile",
          no_vehicles: "Nessun veicolo nel Garage."
      },
      notifications: {
          title: "Centro Operativo",
          tab_strategy: "Strategy",
          tab_alerts: "Notifiche",
          protocol: {
              title: "Protocollo Mensile",
              desc: "Esegui queste operazioni in sequenza il 1° del mese.",
              transfer: "Bonifico",
              all_done: "Tutte le operazioni completate!",
              aligned: "Il sistema è perfettamente allineato."
          },
          alerts: {
              attention: "Attenzione Richiesta",
              history: "Cronologia",
              clear: "Cancella tutto",
              empty: "Nessuna notifica recente.",
              security_title: "Security Alert",
              security_msg: "Hai modifiche non salvate. I dati andranno persi se chiudi il browser.",
              save_exit: "Salva & Esci",
              secure: "Vault Sicuro",
              logout: "Termina sessione"
          }
      },
      strategy: {
          step_1: "Verifica Accredito Entrate",
          step_1_setup: "Configura Fonti di Reddito",
          step_1_desc: "Verifica accredito flussi di reddito.",
          step_1_action: "Verifica",
          
          step_2: "Accantonamento Fondi Speciali",
          step_2_setup: "Configura Obiettivi/Fondi",
          step_2_desc: "Accantonamento quote fondi e obiettivi.",
          step_2_action: "Esegui bonifici",

          step_3: "Segregazione Budget Vita & Costi",
          step_3_desc: "Copertura abbonamenti e budget spese.",

          step_4: "Reintegro Cassa Fisica (Cash)",
          step_4_desc: "Verifica consistenza portafoglio.",

          step_5: "Bonifico Surplus (Investimenti)",
          step_5_desc: "Eccedenza verso Investimenti/PAC.",
          step_5_action: "Bonifica eccedenza",
          step_5_empty: "Nessun surplus disponibile.",
          incomplete_config: "Configurazione incompleta",
          configure_to_generate: "Configura entrate e fondi per generare la strategia.",
          checklist_desc: "Checklist operativa mensile per garantire l'allocazione perfetta del capitale.",
          progress_status: "Stato Avanzamento",
          requires_transfer: "Richiede Bonifico"
      },
      defaults: {
          new_asset: "Nuovo Asset",
          new_income: "Nuova Entrata",
          new_fund: "Nuovo Fondo",
          new_item: "Nuova Voce",
          new_service: "Nuovo Servizio",
          welcome_title: "Benvenuto in VaultFlow",
          welcome_msg: "Configura i tuoi asset e le tue entrate per iniziare."
      },
      config: {
        title: "Configuratore",
        steps: { assets: "Asset", income: "Entrate", lifestyle: "Lifestyle", funds: "Fondi" },
        assets: {
          title: "Asset & Conti",
          add: "Aggiungi Asset",
          info: "Definisci i tuoi conti. Questo è il primo passo per il calcolo del Patrimonio Netto.",
          empty: "Nessun asset configurato. Aggiungine uno per iniziare.",
          name_label: "Nome Asset",
          type_label: "Tipo",
          balance_label: "Saldo Attuale"
        },
        income: {
            title: "Fonti di Reddito",
            add: "Aggiungi Fonte",
            info: "Usa il selettore per inserire entrate Annuali o Mensili. Il sistema calcolerà automaticamente la media mensile.",
            empty: "Nessuna fonte di reddito. Aggiungine una per abilitare la strategia.",
            desc_label: "Descrizione",
            amount_label: "Importo",
            from: "Dal",
            to: "Al"
        },
        lifestyle: {
            title: "Lifestyle & Spese Fisse",
            subs_title: "Abbonamenti & Costi Fissi",
            add_sub: "Aggiungi Servizio",
            daily_budget: "Budget Variabile Giornaliero",
            variable_monthly_est: "Totale Mensile Variabile"
        },
        funds: {
            title: "Fondi (Dettagliati)",
            add_fund: "Nuovo Fondo",
            car_template: "Template Auto",
            funds_title: "Fondi & Obiettivi",
            current_balance: "Saldo Attuale Fondo",
            add_item: "Aggiungi Voce",
            month_total: "Totale Mese"
        },
        actions: {
            reset: "Reset App",
            back: "Indietro",
            next: "Avanti",
            save: "Salva & Scarica",
            import: "Importa",
            export: "Esporta"
        }
      },
      common: {
          year: "Anno",
          month_names: ["Gennaio", "Febbraio", "Marzo", "Aprile", "Maggio", "Giugno", "Luglio", "Agosto", "Settembre", "Ottobre", "Novembre", "Dicembre"],
          optional: "opzionale",
          confirm: "Conferma",
          cancel: "Annulla",
          close: "Chiudi",
          edit: "Modifica",
          delete: "Elimina"
      },
      assetModal: {
          current_balance: "Saldo Attuale",
          tab_history: "Storico",
          tab_deposit: "Entrata",
          tab_withdraw: "Uscita",
          tab_set: "Imposta",
          tab_rate: "Tasso",
          amount: "Importo",
          description: "Descrizione",
          description_placeholder: "es. Stipendio Dicembre",
          preview: "Anteprima",
          current_rate: "Tasso Attuale",
          new_rate_placeholder: "Nuovo tasso annuo",
          deposit_default: "Deposito",
          withdraw_default: "Prelievo",
          set_default: "Rettifica saldo",
          transaction_recorded: "Transazione Registrata",
          rate_updated: "Tasso Aggiornato",
          info_deposit: "Registra un'entrata su questo asset. Il saldo verrà incrementato.",
          info_withdraw: "Registra un'uscita da questo asset. Il saldo verrà decrementato.",
          info_set: "Imposta direttamente il nuovo saldo dell'asset.",
          info_rate: "Modifica il tasso di interesse annuo per questo asset.",
          info_history: "Visualizza le ultime transazioni registrate su questo asset.",
          no_transactions: "Nessuna transazione registrata per questo asset."
      },
      fundModal: {
          configure_template: "Configura template fondo",
          info_text: "Inserisci gli importi per ogni voce. Seleziona la frequenza di pagamento per un calcolo corretto dell'accantonamento mensile.",
          amount: "Importo",
          frequency: "Frequenza",
          annual_total: "Costo Annuale",
          monthly_allocation: "Accantonamento Mensile",
          add_fund: "Aggiungi Fondo"
      },
      vehicleModal: {
          add_title: "Aggiungi Veicolo",
          edit_title: "Modifica Veicolo",
          subtitle: "Configura i costi del veicolo",
          name: "Nome Veicolo",
          name_placeholder: "es. Mercedes W168",
          annual: "Annuale",
          biennial: "Biennale",
          annual_cost: "Costo Annuale",
          monthly_impact: "Impatto Mensile",
          save: "Salva Modifiche",
          add: "Aggiungi Veicolo",
          confirm_delete: "Sei sicuro di voler eliminare questo veicolo?"
      },
      fundEditModal: {
          add_title: "Nuovo Fondo",
          edit_title: "Modifica Fondo",
          subtitle: "Configura obiettivo e voci di allocazione",
          name: "Nome Fondo",
          name_placeholder: "es. Fondo Emergenza",
          target: "Importo Obiettivo",
          items: "Voci di Allocazione",
          add_item: "Aggiungi Voce",
          no_items: "Nessuna voce configurata.",
          amount: "Importo",
          frequency: "Frequenza",
          annual_total: "Costo Annuale",
          monthly_total: "Accantonamento Mensile",
          save: "Salva Modifiche",
          add: "Crea Fondo",
          confirm_delete: "Sei sicuro di voler eliminare questo fondo?"
      }
    }
  },
  en: {
    translation: {
      landing: {
        title: "VaultFlow",
        subtitle: "The digital vault designing your future.\nStateless platform. No database. Your data, your file.",
        upload_title: "Load Vault",
        upload_desc: "Pick up where you left off by loading your personal .json file.",
        upload_btn: "Select File",
        new_title: "Start Fresh",
        new_desc: "Configure a new structure for the current year. Includes profiling wizard.",
        new_btn: "Create New",
        error_json: "Unable to read file. Ensure it is a valid VaultFlow JSON.",
        error_meta: "Invalid file format. Missing metadata or yearsData."
      },
      sidebar: {
        temporal_panel: "Temporal Panel",
        annual_progress: "Annual Completion",
        monthly_progress: "Monthly Completion",
        net_worth: "Net Worth",
        
        group_analysis: "Analysis",
        group_management: "Management",
        group_specialist: "Specialist",
        group_system: "System",

        active_statement: "Active Statement",
        strategy: "Monthly Strategy",
        assets_accounts: "Assets & Accounts",
        funds_goals: "Funds & Goals",
        lifestyle: "Lifestyle & Fixed",
        garage_vault: "Garage Vault",
        configuration: "Configuration",
        
        search_placeholder: "Search assets...",
        logout: {
            title: "Unsaved Changes!",
            message: "You have pending changes. If you exit now without downloading, data will be lost forever.",
            save_exit: "Save & Exit",
            exit_nosave: "Exit without saving",
            cancel: "Cancel"
        }
      },
      nav: {
        dash: "Dash",
        asset: "Asset",
        funds: "Funds",
        garage: "Garage"
      },
      header: {
        new_year: "New Year {{year}}",
        finalize_year: "Finalize Year",
        delete_statement: "Delete Statement",
        end_session: "End Session",
        exit: "Exit",
        save: "Save"
      },
      dashboard: {
          liquidity: "Total Liquidity",
          investments: "Investments",
          strategy_title: "Reverse ATM Strategy",
          funds_title: "Funds & Goals",
          no_funds: "No funds configured."
      },
      assets: {
          title: "Assets & Accounts",
          subtitle: "Dynamic asset management",
          liquidity: "Liquidity",
          investments: "Investments",
          physical: "Physical",
          rate: "Rate",
          balance: "Balance",
          projected: "Projected (1y)",
          monthly_yield: "Monthly Yield",
          weekly_target: "Weekly Target"
      },
      funds: {
          title: "Funds & Goals",
          subtitle: "Sinking Funds & Savings",
          target: "Target",
          monthly: "Monthly",
          current: "Current",
          allocation: "Allocation",
          add_fund: "Add Fund",
          allocate_monthly: "Allocate Monthly",
          up_to_date: "Up to date",
          future_date_warning: "Cannot allocate in advance"
      },
      garage: {
          title: "Garage Vault",
          subtitle: "Fleet & Cost Management",
          add_vehicle: "Add Vehicle",
          sync_fund: "Sync Fund",
          sync_done: "Synced",
          sync_completed: "Sync complete! The fund has been updated with the vehicle costs.",
          new_vehicle: "New Vehicle",
          save_vehicle: "Save Vehicle",
          vehicle_name_placeholder: "Vehicle Name (e.g. Mercedes W168)",
          costs: {
              tax: "Tax",
              insurance: "Insurance",
              inspection: "Inspection",
              maintenance: "Maintenance"
          },
          total_annual: "Annual Cost",
          monthly_impact: "Monthly Impact",
          no_vehicles: "No vehicles in the Garage."
      },
      notifications: {
          title: "Operations Center",
          tab_strategy: "Strategy",
          tab_alerts: "Alerts",
          protocol: {
              title: "Monthly Protocol",
              desc: "Execute these steps sequentially on the 1st of the month.",
              transfer: "Transfer",
              all_done: "All operations completed!",
              aligned: "System is perfectly aligned."
          },
          alerts: {
              attention: "Attention Required",
              history: "History",
              clear: "Clear All",
              empty: "No recent notifications.",
              security_title: "Security Alert",
              security_msg: "Unsaved changes. Data will be lost if you close the browser.",
              save_exit: "Save & Exit",
              secure: "Vault Secure",
              logout: "End Session"
          }
      },
      strategy: {
          step_1: "Income Verification",
          step_1_setup: "Configure Income Sources",
          step_1_desc: "Verify income arrival.",
          step_1_action: "Verify",
          
          step_2: "Sinking Funds Allocation",
          step_2_setup: "Configure Funds/Goals",
          step_2_desc: "Allocate quotas to funds.",
          step_2_action: "Execute Transfers",

          step_3: "Lifestyle & Fixed Costs Segregation",
          step_3_desc: "Cover subscriptions and daily budget.",

          step_4: "Physical Cash Reintegration",
          step_4_desc: "Verify wallet consistency.",

          step_5: "Surplus Transfer (Investments)",
          step_5_desc: "Excess to Investments/PAC.",
          step_5_action: "Transfer Surplus",
          step_5_empty: "No surplus available.",
          incomplete_config: "Incomplete Configuration",
          configure_to_generate: "Configure income and funds to generate the strategy.",
          checklist_desc: "Monthly operational checklist for perfect capital allocation.",
          progress_status: "Progress Status",
          requires_transfer: "Requires Transfer"
      },
      defaults: {
          new_asset: "New Asset",
          new_income: "New Income",
          new_fund: "New Fund",
          new_item: "New Item",
          new_service: "New Service",
          welcome_title: "Welcome to VaultFlow",
          welcome_msg: "Configure your assets and income to get started."
      },
      config: {
        title: "Configurator",
        steps: { assets: "Assets", income: "Income", lifestyle: "Lifestyle", funds: "Funds" },
        assets: {
          title: "Assets & Accounts",
          add: "Add Asset",
          info: "Define your accounts. This is the first step for Net Worth calculation.",
          empty: "No assets configured. Add one to start.",
          name_label: "Asset Name",
          type_label: "Type",
          balance_label: "Current Balance"
        },
        income: {
            title: "Income Sources",
            add: "Add Source",
            info: "Use the selector to enter Annual or Monthly income. The system will auto-calculate the monthly average.",
            empty: "No income sources. Add one to enable the strategy.",
            desc_label: "Description",
            amount_label: "Amount",
            from: "From",
            to: "To"
        },
        lifestyle: {
            title: "Lifestyle & Fixed Costs",
            subs_title: "Subscriptions & Fixed Costs",
            add_sub: "Add Service",
            daily_budget: "Daily Variable Budget",
            variable_monthly_est: "Variable Monthly Total"
        },
        funds: {
            title: "Funds (Detailed)",
            add_fund: "New Fund",
            car_template: "Car Template",
            funds_title: "Funds & Goals",
            current_balance: "Current Fund Balance",
            add_item: "Add Item",
            month_total: "Month Total"
        },
        actions: {
            reset: "Reset App",
            back: "Back",
            next: "Next",
            save: "Save & Download",
            import: "Import",
            export: "Export"
        }
      },
      common: {
          year: "Year",
          month_names: ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"],
          optional: "optional",
          confirm: "Confirm",
          cancel: "Cancel",
          close: "Close",
          edit: "Edit",
          delete: "Delete"
      },
      assetModal: {
          current_balance: "Current Balance",
          tab_history: "History",
          tab_deposit: "Deposit",
          tab_withdraw: "Withdraw",
          tab_set: "Set",
          tab_rate: "Rate",
          amount: "Amount",
          description: "Description",
          description_placeholder: "e.g. December Salary",
          preview: "Preview",
          current_rate: "Current Rate",
          new_rate_placeholder: "New annual rate",
          deposit_default: "Deposit",
          withdraw_default: "Withdrawal",
          set_default: "Balance adjustment",
          transaction_recorded: "Transaction Recorded",
          rate_updated: "Rate Updated",
          info_deposit: "Record an income on this asset. The balance will be increased.",
          info_withdraw: "Record an expense from this asset. The balance will be decreased.",
          info_set: "Set the new asset balance directly.",
          info_rate: "Change the annual interest rate for this asset.",
          info_history: "View the latest transactions recorded on this asset.",
          no_transactions: "No transactions recorded for this asset."
      },
      fundModal: {
          configure_template: "Configure fund template",
          info_text: "Enter the amounts for each item. Select the payment frequency to correctly calculate the monthly allocation.",
          amount: "Amount",
          frequency: "Frequency",
          annual_total: "Annual Cost",
          monthly_allocation: "Monthly Allocation",
          add_fund: "Add Fund"
      },
      vehicleModal: {
          add_title: "Add Vehicle",
          edit_title: "Edit Vehicle",
          subtitle: "Configure vehicle costs",
          name: "Vehicle Name",
          name_placeholder: "e.g. Mercedes W168",
          annual: "Annual",
          biennial: "Biennial",
          annual_cost: "Annual Cost",
          monthly_impact: "Monthly Impact",
          save: "Save Changes",
          add: "Add Vehicle",
          confirm_delete: "Are you sure you want to delete this vehicle?"
      },
      fundEditModal: {
          add_title: "New Fund",
          edit_title: "Edit Fund",
          subtitle: "Configure target and allocation items",
          name: "Fund Name",
          name_placeholder: "e.g. Emergency Fund",
          target: "Target Amount",
          items: "Allocation Items",
          add_item: "Add Item",
          no_items: "No items configured.",
          amount: "Amount",
          frequency: "Frequency",
          annual_total: "Annual Cost",
          monthly_total: "Monthly Allocation",
          save: "Save Changes",
          add: "Create Fund",
          confirm_delete: "Are you sure you want to delete this fund?"
      }
    }
  }
};