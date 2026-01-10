// ignore: unused_import
import 'package:intl/intl.dart' as intl;
import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Italian (`it`).
class AppLocalizationsIt extends AppLocalizations {
  AppLocalizationsIt([String locale = 'it']) : super(locale);

  @override
  String get activities_activityType => 'Tipo Attività';

  @override
  String get activities_apply => 'Applica';

  @override
  String get activities_applyFilters => 'Applica Filtri';

  @override
  String get activities_assignedEmployees => 'Dipendenti Assegnati';

  @override
  String get activities_assignedVehicles => 'Veicoli Assegnati';

  @override
  String get activities_back => 'Indietro';

  @override
  String get activities_birthDate => 'Data di Nascita';

  @override
  String get activities_birthPlace => 'Luogo di Nascita';

  @override
  String get activities_client => 'Cliente';

  @override
  String activities_collaboratorsCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count Collaboratori',
      one: '1 Collaboratore',
    );
    return '$_temp0';
  }

  @override
  String get activities_company => 'Azienda';

  @override
  String get activities_contacts => 'Contatti';

  @override
  String get activities_contract => 'Contratto';

  @override
  String get activities_contractExpiry => 'Scadenza Contratto';

  @override
  String get activities_createNew => 'Crea nuova attività';

  @override
  String get activities_date => 'Data';

  @override
  String get activities_dateNotAvailable => 'Data N/D';

  @override
  String get activities_dateRangeLabel => 'Intervallo Date';

  @override
  String get activities_detailPlaceholder => 'Dettaglio Attività Placeholder';

  @override
  String get activities_detailTitle => 'Dettaglio Attività';

  @override
  String get activities_details => 'Dettagli';

  @override
  String get activities_detailsTitle => 'Dettaglio Attività';

  @override
  String get activities_education => 'Titolo di Studio';

  @override
  String get activities_email => 'Email';

  @override
  String get activities_employee => 'Dipendente';

  @override
  String get activities_employeeHours => 'Orario Dipendente';

  @override
  String get activities_emptyFilterMessage =>
      'Prova a modificare i filtri di ricerca';

  @override
  String get activities_endDate => 'Al';

  @override
  String get activities_endDateLabel => 'Al';

  @override
  String get activities_endTime => 'Ora Fine';

  @override
  String get activities_errorLoading =>
      'Errore durante il caricamento delle attività';

  @override
  String get activities_errorTitle => 'Errore';

  @override
  String get activities_externalCompanies => 'Aziende Esterne';

  @override
  String get activities_filter => 'Filtra';

  @override
  String get activities_filterTitle => 'Filtra Attività';

  @override
  String get activities_filterTooltip => 'Filtra';

  @override
  String get activities_fromTime => 'Dalle';

  @override
  String get activities_generalInfo => 'Info Generali';

  @override
  String get activities_goToDate => 'Vai alla data';

  @override
  String get activities_hiringDate => 'Data Assunzione';

  @override
  String get activities_hoursDetails => 'Dettaglio Orari';

  @override
  String get activities_idLabel => 'ID';

  @override
  String get activities_internalCompanies => 'Aziende Interne';

  @override
  String get activities_job => 'Commessa';

  @override
  String get activities_jobLabel => 'Commessa';

  @override
  String get activities_logistics => 'Logistica';

  @override
  String get activities_managerLabel => 'Responsabile';

  @override
  String activities_membersCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count membri',
      one: '1 membro',
    );
    return '$_temp0';
  }

  @override
  String get activities_model => 'Modello';

  @override
  String get activities_myHours => 'I Miei Orari';

  @override
  String get activities_name => 'Nome';

  @override
  String get activities_nameLabel => 'Nome';

  @override
  String get activities_noActivitiesFound => 'Nessuna attività trovata';

  @override
  String get activities_noActivitiesMessage =>
      'Non ci sono attività per questa data.';

  @override
  String get activities_noActivitiesTitle => 'Nessuna attività';

  @override
  String get activities_notAvailable => 'N/D';

  @override
  String get activities_notes => 'Note';

  @override
  String get activities_numberLabel => 'Numero';

  @override
  String get activities_personalInfo => 'Info Personali';

  @override
  String get activities_phone => 'Telefono';

  @override
  String get activities_planningTypeLabel => 'Tipo Pianificazione';

  @override
  String get activities_plate => 'Targa';

  @override
  String get activities_reset => 'Reimposta';

  @override
  String get activities_resetFilters => 'Rimuovi Filtri';

  @override
  String get activities_responsible => 'Responsabile';

  @override
  String get activities_retry => 'Riprova';

  @override
  String get activities_searchLabel => 'Cerca';

  @override
  String get activities_searchPlaceholder => 'Cerca attività...';

  @override
  String get activities_selected => 'Selezionati';

  @override
  String get activities_sortBy => 'Ordina per';

  @override
  String get activities_sortNewest => 'Più recenti';

  @override
  String get activities_sortOldest => 'Meno recenti';

  @override
  String get activities_specialization => 'Specializzazione';

  @override
  String get activities_startDate => 'Dal';

  @override
  String get activities_startDateLabel => 'Dal';

  @override
  String get activities_startTime => 'Ora Inizio';

  @override
  String get activities_statsCompleted => 'Completate';

  @override
  String get activities_statsTotal => 'Totale';

  @override
  String get activities_status => 'Stato';

  @override
  String get activities_statusCancelled => 'Annullata';

  @override
  String get activities_statusCompleted => 'Completata';

  @override
  String get activities_statusInProgress => 'In Corso';

  @override
  String get activities_statusLabel => 'Stato';

  @override
  String get activities_statusRegistered => 'Registrata';

  @override
  String get activities_statusScheduled => 'Pianificata';

  @override
  String get activities_supervisor => 'Preposto';

  @override
  String get activities_team => 'Squadra';

  @override
  String get activities_ticket => 'Ticket Assistenza';

  @override
  String get activities_time => 'Orario';

  @override
  String get activities_title => 'Attività';

  @override
  String get activities_titleLabel => 'Titolo';

  @override
  String get activities_toTime => 'Alle';

  @override
  String get activities_today => 'Oggi';

  @override
  String get activities_type => 'Tipo';

  @override
  String get activities_typeLabel => 'Tipo Attività';

  @override
  String get activities_vehicle => 'Veicolo';

  @override
  String get activities_vehicleNumber => 'Numero Veicolo';

  @override
  String get activities_vehicles => 'Veicoli';

  @override
  String activities_vehiclesAndOthers(int count) {
    return '+$count altri';
  }

  @override
  String activities_vehiclesCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count Veicoli',
      one: '1 Veicolo',
    );
    return '$_temp0';
  }

  @override
  String get activities_viewAll => 'Tutte le Attività';

  @override
  String get activities_viewDaily => 'Vista Giornaliera';

  @override
  String get activities_viewHours => 'Visualizza Orari';

  @override
  String get activities_viewList => 'Vista Elenco';

  @override
  String get activities_viewMine => 'Le Mie Attività';

  @override
  String get activities_workDetails => 'Dettagli Lavoro';

  @override
  String get activities_workLocation => 'Sede di Lavoro';

  @override
  String get allow => 'Consenti l’uso';

  @override
  String get auth_backToLogin => 'Torna al login';

  @override
  String get auth_emailLabel => 'E-mail';

  @override
  String get auth_emailPlaceholder => 'Inserisci e-mail';

  @override
  String get auth_forgotPassword_backButton => 'Torna indietro';

  @override
  String get auth_forgotPassword_newPasswordLabel => 'Nuova Password';

  @override
  String get auth_forgotPassword_newPasswordSubtitle =>
      'Inserisci la tua nuova password.';

  @override
  String get auth_forgotPassword_newPasswordTitle => 'Nuova Password';

  @override
  String get auth_forgotPassword_pageTitle => 'Recupera Password';

  @override
  String get auth_forgotPassword_recoverSubtitle =>
      'Inserisci la tua e-mail per ricevere il codice di reset.';

  @override
  String get auth_forgotPassword_recoverTitle => 'Recupera password';

  @override
  String get auth_forgotPassword_resendButton => 'Invia di nuovo';

  @override
  String auth_forgotPassword_resendTimer(int seconds) {
    return 'Invia ($seconds s)';
  }

  @override
  String get auth_forgotPassword_resetButton => 'Reimposta Password';

  @override
  String get auth_forgotPassword_sendCodeButton => 'Invia codice';

  @override
  String get auth_forgotPassword_successMessage =>
      'Password reimpostata con successo';

  @override
  String get auth_forgotPassword_successSubtitle =>
      'La tua password è stata aggiornata con successo. Ora puoi effettuare il login.';

  @override
  String get auth_forgotPassword_successTitle => 'Password reimpostata!';

  @override
  String get auth_forgotPassword_verifyButton => 'Verifica Codice';

  @override
  String get auth_forgotPassword_verifyCodeLabel => 'Codice di verifica';

  @override
  String get auth_forgotPassword_verifyCodeSubtitle =>
      'Inserisci il codice inviato alla tua email.';

  @override
  String get auth_forgotPassword_verifyCodeTitle => 'Verifica codice';

  @override
  String get auth_loginTitle => 'Accedi';

  @override
  String get auth_password => 'Password';

  @override
  String get auth_twoFactor_codeLabel => 'Codice 2FA';

  @override
  String get auth_twoFactor_errorMissingToken => 'Errore: Token 2FA mancante';

  @override
  String get auth_twoFactor_resendButton => 'Invia di nuovo';

  @override
  String auth_twoFactor_resendTimer(int seconds) {
    return 'Invia di nuovo ($seconds s)';
  }

  @override
  String get auth_twoFactor_subtitle =>
      'Inserisci il codice a 6 cifre che ti è stato inviato via email';

  @override
  String get auth_twoFactor_title => 'Autenticazione a due fattori';

  @override
  String get auth_twoFactor_verifyButton => 'Verifica';

  @override
  String get auth_username => 'Nome utente';

  @override
  String get common_accessDenied => 'Accesso Negato';

  @override
  String get common_accessDeniedMessage =>
      'You do not have the necessary permissions to view this page.';

  @override
  String get common_back => 'Indietro';

  @override
  String get common_cancel => 'Annulla';

  @override
  String get common_close => 'Chiudi';

  @override
  String get common_confirm => 'Conferma';

  @override
  String get common_error => 'Errore';

  @override
  String get common_home => 'Home';

  @override
  String get common_insufficientPermissions => 'Permessi insufficienti';

  @override
  String get common_loading => 'Caricamento...';

  @override
  String get common_ok => 'OK';

  @override
  String get common_password => 'Password';

  @override
  String get common_preparing => 'Preparing…';

  @override
  String get common_profile => 'Profilo';

  @override
  String get common_update_available_message =>
      'È disponibile una nuova versione dell\'applicazione. Aggiornala per ottenere le ultime funzionalità e correzioni.';

  @override
  String get common_update_available_title => 'Aggiornamento Disponibile';

  @override
  String get common_update_later => 'Più tardi';

  @override
  String get common_update_now => 'Aggiorna Ora';

  @override
  String common_version(String version) {
    return 'Version $version';
  }

  @override
  String get company_deadlines_body => 'Calendario scadenze';

  @override
  String get company_deadlines_title => 'Scadenze';

  @override
  String get company_employees_permissions_label => 'Permessi dipendenti';

  @override
  String get company_employees_permissions_subtitle =>
      'Gestisci richieste e approvazioni dei permessi';

  @override
  String get company_employees_title => 'Dipendenti';

  @override
  String get company_menu_activities_label => 'Attività';

  @override
  String get company_menu_activities_subtitle =>
      'Pianificazione e gestione attività';

  @override
  String get company_menu_deadlines_label => 'Scadenze';

  @override
  String get company_menu_deadlines_subtitle => 'Calendario e promemoria';

  @override
  String get company_menu_employees_label => 'Dipendenti';

  @override
  String get company_menu_employees_subtitle => 'Organigramma e gestione staff';

  @override
  String get company_menu_notes_label => 'Appunti';

  @override
  String get company_menu_notes_subtitle => 'Note interne e memo';

  @override
  String get company_menu_payments_label => 'Pagamenti';

  @override
  String get company_menu_payments_subtitle => 'Fatture, note spese, incassi';

  @override
  String get company_notes_body => 'Note aziendali';

  @override
  String get company_notes_title => 'Appunti';

  @override
  String get company_payments_body => 'Gestione pagamenti';

  @override
  String get company_payments_title => 'Pagamenti';

  @override
  String get company_title => 'Azienda';

  @override
  String get core_unexpected_error =>
      'Si è verificato un errore imprevisto. Riprova più tardi o contatta l\'assistenza.';

  @override
  String get dashboard_afternoon => 'Pomeriggio';

  @override
  String dashboard_anomaly(int percentage) {
    return 'Anomalia $percentage%';
  }

  @override
  String get dashboard_comingSoon => 'Funzionalità in arrivo...';

  @override
  String get dashboard_defaultUser => 'Utente';

  @override
  String dashboard_earlyExitMessage(String now, String scheduled) {
    return 'Stai uscendo alle $now prima delle $scheduled. Confermi?';
  }

  @override
  String get dashboard_earlyExitTitle => 'Uscita anticipata';

  @override
  String get dashboard_enterReasonHint => 'Inserisci il motivo';

  @override
  String get dashboard_enterReasonMessage =>
      'Inserisci il motivo della giustificazione';

  @override
  String get dashboard_greeting => 'Ciao';

  @override
  String dashboard_hours(int hours) {
    return '${hours}h';
  }

  @override
  String dashboard_hoursMinutes(int hours, int minutes) {
    return '${hours}h ${minutes}m';
  }

  @override
  String get dashboard_justificationRequiredMessage =>
      'Il sistema richiede una giustificazione per l\'uscita (es. Straordinario).';

  @override
  String get dashboard_justificationRequiredTitle =>
      'Giustificazione richiesta';

  @override
  String get dashboard_justificationSaved => 'Giustificazione salvata';

  @override
  String get dashboard_justifyDelayTitle => 'Giustifica Ritardo';

  @override
  String get dashboard_justifyExitTitle => 'Giustifica Uscita';

  @override
  String get dashboard_menuDesktopAccess => 'Accedi da Desktop';

  @override
  String get dashboard_menuDesktopAccessSub =>
      'Inquadra il QR Code per accedere';

  @override
  String get dashboard_menuUpdateApp => 'Aggiorna App';

  @override
  String get dashboard_menuUpdateAppSub => 'Scarica la versione più recente';

  @override
  String get dashboard_morning => 'Mattina';

  @override
  String get dashboard_noSchedule => 'Configurazione non disponibile';

  @override
  String get dashboard_reasonRequired => 'Il motivo è obbligatorio';

  @override
  String get dashboard_reasonTooShort =>
      'Motivo troppo corto (min 3 caratteri)';

  @override
  String dashboard_scheduleSummaryMultiple(int count) {
    return '$count fasce orarie';
  }

  @override
  String dashboard_scheduleSummaryOne(
      String start, String end, String duration) {
    return '$start - $end • $duration';
  }

  @override
  String dashboard_scheduleSummaryTwo(String morningStart, String morningEnd,
      String afternoonStart, String afternoonEnd) {
    return 'Orari: $morningStart-$morningEnd e $afternoonStart-$afternoonEnd';
  }

  @override
  String get dashboard_scheduleTitle => 'Orari di lavoro';

  @override
  String dashboard_shift(int number) {
    return 'Turno $number';
  }

  @override
  String get dashboard_shifts => 'Turni';

  @override
  String get dashboard_timeSlots => 'Fasce orarie';

  @override
  String get dashboard_title => 'Dashboard';

  @override
  String get dashboard_totalHours => 'Ore totali';

  @override
  String get debug_access_cancel => 'Annulla';

  @override
  String get debug_access_denied => 'Accesso Negato ❌';

  @override
  String get debug_access_success => 'Modalità Debug Sbloccata 🔓';

  @override
  String get debug_access_title => 'Accesso Debug';

  @override
  String get debug_access_unlock => 'Sblocca';

  @override
  String get debug_activeWorkers => 'ATTIVI';

  @override
  String get debug_addressUnavailable => 'Indirizzo non disponibile';

  @override
  String get debug_cancelAction => 'Cancella';

  @override
  String get debug_cancelWorkerAction => 'la cancellazione';

  @override
  String get debug_cancelWorkerTitle => 'Cancella Worker';

  @override
  String get debug_clearLogs => 'Pulisci Log';

  @override
  String get debug_clearLogsConfirmation =>
      'Sei sicuro di voler cancellare tutti i log?';

  @override
  String get debug_clearLogsTooltip => 'Cancella Log';

  @override
  String debug_confirmWorkerAction(Object action) {
    return 'Confermi $action del worker?\n\n';
  }

  @override
  String get debug_copyLogs => 'Copia Log';

  @override
  String get debug_copyToClipboard => 'Copia';

  @override
  String get debug_currentPosition => 'Posizione Corrente';

  @override
  String get debug_database_noData => 'Nessun dato';

  @override
  String debug_database_noDataMessage(String tableName) {
    return 'La tabella \"$tableName\" non contiene dati';
  }

  @override
  String get debug_database_openFilters => 'Apri Filtri';

  @override
  String get debug_database_records => 'Records';

  @override
  String debug_database_recordsCount(int count) {
    return '$count caricati';
  }

  @override
  String get debug_database_selectTable => 'Seleziona una tabella';

  @override
  String get debug_database_selectTableMessage =>
      'Apri i filtri per selezionare una tabella da visualizzare';

  @override
  String get debug_database_title => 'Database Inspector';

  @override
  String get debug_dateToday => 'Oggi';

  @override
  String get debug_dateYesterday => 'Ieri';

  @override
  String get debug_datetime_labelBirthDate => 'Data di Nascita';

  @override
  String get debug_datetime_labelDate => 'Data';

  @override
  String get debug_datetime_labelDeadline => 'Data Scadenza';

  @override
  String get debug_datetime_labelStartTime => 'Orario Inizio';

  @override
  String get debug_datetime_labelTime => 'Ora';

  @override
  String get debug_datetime_sectionCombinations => 'COMBINAZIONI';

  @override
  String get debug_datetime_sectionDate => 'SELEZIONE DATA';

  @override
  String get debug_datetime_sectionTime => 'SELEZIONE ORA';

  @override
  String get debug_datetime_subtitleSelectDate => 'Seleziona una data';

  @override
  String get debug_datetime_subtitleSelectTime => 'Seleziona orario';

  @override
  String get debug_datetime_subtitleWithin30Days => 'Entro 30 giorni';

  @override
  String get debug_datetime_title => 'Data e Ora';

  @override
  String get debug_deleteAllWorkers => 'Cancella Tutti i Worker';

  @override
  String get debug_display_actionDelete => 'Cancella';

  @override
  String get debug_display_actionExport => 'Esporta';

  @override
  String get debug_display_actionFilledDesc => 'Variante filled';

  @override
  String get debug_display_actionFilledLabel => 'Action Chips Filled';

  @override
  String get debug_display_actionFilter => 'Filtra';

  @override
  String get debug_display_actionOutlineDesc => 'Per azioni toolbar';

  @override
  String get debug_display_actionOutlineLabel => 'Action Chips Outline';

  @override
  String get debug_display_actionSave => 'Salva';

  @override
  String get debug_display_actionShare => 'Condividi';

  @override
  String get debug_display_actionSort => 'Ordina';

  @override
  String get debug_display_avatarOverflow => 'Gruppo con overflow';

  @override
  String get debug_display_avatarOverflowDesc => '6 membri, mostra 4 + counter';

  @override
  String get debug_display_avatarSizes => 'Dimensioni diverse';

  @override
  String get debug_display_avatarSizesDesc => 'Avatar piccoli, medi e grandi';

  @override
  String get debug_display_avatarSmall => 'Gruppo piccolo';

  @override
  String get debug_display_avatarSmallDesc => 'Tre membri del team';

  @override
  String get debug_display_badgeDot => 'Badge con Dot';

  @override
  String get debug_display_badgeDotDesc => 'Variante con pallino colorato';

  @override
  String get debug_display_badgeFilled => 'Badge Filled';

  @override
  String get debug_display_badgeFilledDesc =>
      'Background colorato con testo contrastato';

  @override
  String get debug_display_badgeOutline => 'Badge Outline';

  @override
  String get debug_display_badgeOutlineDesc => 'Border colorato con testo';

  @override
  String get debug_display_chipDisabledDesc => 'isEnabled: false';

  @override
  String get debug_display_chipDisabledLabel => 'Chip disabilitato';

  @override
  String get debug_display_chipFilterDesc =>
      'Nuovo componente con FilterOption';

  @override
  String get debug_display_chipFilterLabel =>
      'Filter Chips con scroll orizzontale';

  @override
  String get debug_display_chipNoIconDesc => 'Solo testo, scroll orizzontale';

  @override
  String get debug_display_chipNoIconLabel => 'Chips senza icone';

  @override
  String get debug_display_emptyFolderMessage =>
      'Non ci sono file in questa cartella';

  @override
  String get debug_display_emptyFolderTitle => 'Cartella vuota';

  @override
  String get debug_display_emptySearchMessage =>
      'Prova a modificare i filtri di ricerca';

  @override
  String get debug_display_emptySearchTitle => 'Nessun risultato';

  @override
  String get debug_display_emptyTaskAction => 'Crea Task';

  @override
  String get debug_display_emptyTaskMessage =>
      'Crea il tuo primo task per iniziare a organizzare il lavoro';

  @override
  String get debug_display_emptyTaskTitle => 'Nessun task disponibile';

  @override
  String get debug_display_filterActive => 'Attivi';

  @override
  String get debug_display_filterAllTasks => 'Tutti i Tasks';

  @override
  String get debug_display_filterArchived => 'Archiviati';

  @override
  String get debug_display_filterMonth => 'Questo Mese';

  @override
  String get debug_display_filterTasks => 'Filtra tasks';

  @override
  String get debug_display_filterToday => 'Oggi';

  @override
  String get debug_display_filterWeek => 'Questa Settimana';

  @override
  String get debug_display_projectAdd => 'Add';

  @override
  String get debug_display_projectAllTask => 'All Task';

  @override
  String get debug_display_projectName => 'Pizza & Pints App';

  @override
  String get debug_display_projectOngoing => 'On-going';

  @override
  String get debug_display_projectProgress => 'Progress';

  @override
  String get debug_display_projectTasks => '14 of 22 tasks';

  @override
  String get debug_display_sectionActionChips => 'ACTION CHIPS';

  @override
  String get debug_display_sectionAvatars => 'AVATAR GROUPS';

  @override
  String get debug_display_sectionBadges => 'STATUS BADGES';

  @override
  String get debug_display_sectionCombined => 'ESEMPI COMBINATI';

  @override
  String get debug_display_sectionEmpty => 'EMPTY STATES';

  @override
  String get debug_display_sectionFilterChips => 'FILTER CHIPS';

  @override
  String get debug_display_sectionTimeline => 'TIMELINE SECTIONS';

  @override
  String get debug_display_statusCompleted => 'Completata';

  @override
  String get debug_display_statusHigh => 'Alta';

  @override
  String get debug_display_statusInProgress => 'In Corso';

  @override
  String get debug_display_statusInWork => 'in lavorazione';

  @override
  String get debug_display_statusLow => 'Bassa';

  @override
  String get debug_display_statusMedium => 'Media';

  @override
  String get debug_display_statusTodo => 'Da Fare';

  @override
  String get debug_display_teamDesign => 'Design Team';

  @override
  String get debug_display_teamDevelopment => 'Development Team (6 membri)';

  @override
  String get debug_display_timelineMeeting => 'Client Meeting';

  @override
  String get debug_display_timelineReview => 'Design Review';

  @override
  String get debug_display_timelineStandup => 'Team Standup';

  @override
  String get debug_display_title => 'Display e Tag';

  @override
  String debug_errorPrefix(Object message) {
    return 'Errore: $message';
  }

  @override
  String debug_everyHours(int hours) {
    String _temp0 = intl.Intl.pluralLogic(
      hours,
      locale: localeName,
      other: 'ore',
      one: 'ora',
    );
    return 'Ogni $hours $_temp0';
  }

  @override
  String debug_everyMinutes(int minutes) {
    return 'Ogni $minutes minuti';
  }

  @override
  String get debug_filter_fromDateLabel => 'Da';

  @override
  String debug_filter_limitLabel(Object count) {
    return 'Limite: $count';
  }

  @override
  String get debug_filter_logLevelLabel => 'Livello Log';

  @override
  String get debug_filter_searchLabel => 'Cerca';

  @override
  String get debug_filter_searchPlaceholder => 'Cerca nei log...';

  @override
  String debug_filter_selectedCount(Object count) {
    return '$count selezionati';
  }

  @override
  String get debug_filter_sortNewest => 'Più recenti';

  @override
  String get debug_filter_sortOldest => 'Più vecchi';

  @override
  String get debug_filter_toDateLabel => 'A';

  @override
  String get debug_forceRunAction => 'l\'esecuzione forzata';

  @override
  String get debug_forceRunTitle => 'Forza Esecuzione';

  @override
  String debug_foreground_daysAgo(int days) {
    return '${days}g fa';
  }

  @override
  String get debug_foreground_forceGps => 'Forza Invio GPS';

  @override
  String get debug_foreground_gpsInterval => 'Intervallo GPS';

  @override
  String get debug_foreground_gpsSent => 'Posizioni Inviate';

  @override
  String debug_foreground_hoursAgo(int hours) {
    return '${hours}h fa';
  }

  @override
  String debug_foreground_intervalHours(int hours) {
    return 'Ogni $hours ora';
  }

  @override
  String debug_foreground_intervalMinutes(int minutes) {
    return 'Ogni $minutes min';
  }

  @override
  String get debug_foreground_lastGps => 'Ultimo Invio GPS';

  @override
  String get debug_foreground_lastStatus => 'Ultimo Stato';

  @override
  String debug_foreground_minutesAgo(int minutes) {
    return '${minutes}m fa';
  }

  @override
  String get debug_foreground_never => 'Mai';

  @override
  String debug_foreground_secondsAgo(int seconds) {
    return '${seconds}s fa';
  }

  @override
  String get debug_foreground_sendingGps => 'Invio GPS...';

  @override
  String get debug_foreground_startService => 'Avvia Servizio';

  @override
  String get debug_foreground_statusRunning => 'ATTIVO';

  @override
  String get debug_foreground_statusStopped => 'FERMO';

  @override
  String get debug_foreground_stopService => 'Ferma Servizio';

  @override
  String get debug_foreground_subtitle => 'GPS Tracking in Background';

  @override
  String get debug_foreground_title => 'Foreground Service';

  @override
  String get debug_httpLog_body => 'Body';

  @override
  String get debug_httpLog_errorCode => 'Codice Errore';

  @override
  String get debug_httpLog_headers => 'Headers';

  @override
  String get debug_httpLog_method => 'Metodo';

  @override
  String get debug_httpLog_request => 'Richiesta';

  @override
  String get debug_httpLog_response => 'Risposta';

  @override
  String get debug_httpLog_serverMessage => 'Messaggio Server';

  @override
  String get debug_httpLog_statusCode => 'Codice Stato';

  @override
  String get debug_inactiveWorkers => 'NON SCHEDULATI';

  @override
  String debug_inactiveWorkersSubtitle(int count) {
    return '$count worker non attivi';
  }

  @override
  String get debug_inputs_initialText => 'Testo iniziale';

  @override
  String get debug_inputs_labelAttachments => 'Allegati';

  @override
  String get debug_inputs_labelDisabled => 'Campo Disabilitato';

  @override
  String get debug_inputs_labelPassword => 'Password';

  @override
  String get debug_inputs_labelTextarea => 'Textarea';

  @override
  String get debug_inputs_labelUsername => 'Nome Utente';

  @override
  String get debug_inputs_notEditable => 'Non editabile';

  @override
  String get debug_inputs_placeholderTextarea => 'Scrivi qui le tue note...';

  @override
  String get debug_inputs_placeholderUsername => 'e.g., Mario Rossi';

  @override
  String get debug_inputs_sectionAttachments => 'ALLEGATI';

  @override
  String get debug_inputs_sectionBase => 'CAMPI BASE';

  @override
  String get debug_inputs_sectionTextarea => 'TEXTAREA';

  @override
  String get debug_inputs_textareaExample =>
      'Questo è un esempio di textarea.\\nPuoi andare a capo liberamente.';

  @override
  String get debug_inputs_title => 'Input e File';

  @override
  String get debug_irreversibleAction =>
      'Questa azione non può essere annullata.';

  @override
  String get debug_layout_buttonCancel => 'Annulla';

  @override
  String get debug_layout_buttonDelete => 'Elimina Account';

  @override
  String get debug_layout_buttonDisabled => 'Azione Disabilitata';

  @override
  String get debug_layout_buttonHelp => 'Hai bisogno di aiuto?';

  @override
  String get debug_layout_buttonSave => 'Salva Modifiche';

  @override
  String get debug_layout_canvasLeft => 'Canvas SX';

  @override
  String get debug_layout_canvasRight => 'Canvas DX';

  @override
  String get debug_layout_customAdvanced => 'Mostra Dettagli Avanzati';

  @override
  String get debug_layout_customAdvancedContent =>
      'Questi sono i dettagli avanzati che erano nascosti. Puoi inserire qualsiasi widget qui dentro.';

  @override
  String get debug_layout_customFile => 'Sezione Allegati';

  @override
  String get debug_layout_customFileLabel => 'Allega file';

  @override
  String get debug_layout_customLabel => 'Dettagli con Etichetta';

  @override
  String get debug_layout_customLabelContent =>
      'Esempio di contenuto con etichetta \\\"Pillow\\\".';

  @override
  String get debug_layout_customTextarea => 'Mostra Textarea';

  @override
  String get debug_layout_customTextareaLabel => 'Textarea annidata';

  @override
  String get debug_layout_navSettings => 'Impostazioni Profilo';

  @override
  String get debug_layout_navSettingsSub => 'Modifica i tuoi dati personali';

  @override
  String get debug_layout_offcanvasContent =>
      'Questo è un contenuto di esempio centrato verticalmente e orizzontalmente.';

  @override
  String get debug_layout_offcanvasTitle => 'Pannello Offcanvas';

  @override
  String get debug_layout_pillowLabel => 'Pillow';

  @override
  String get debug_layout_pillowOptional => 'Opzionale';

  @override
  String get debug_layout_sectionBase => 'LAYOUT DI BASE';

  @override
  String get debug_layout_sectionButtons => 'PULSANTI';

  @override
  String get debug_layout_sectionCustom => 'CONTROLLI CUSTOM';

  @override
  String get debug_layout_swipeApprove => 'Approva';

  @override
  String get debug_layout_swipeLabel => 'Elemento swipe';

  @override
  String get debug_layout_swipeReject => 'Rifiuta';

  @override
  String get debug_layout_swipeSubtitle =>
      'Trascina a sinistra/destra, long-press per selezione';

  @override
  String get debug_layout_title => 'Layout e Azioni';

  @override
  String get debug_loaders_backgroundSync =>
      'Sincronizzazione in background...';

  @override
  String get debug_loaders_completed => 'completato';

  @override
  String get debug_loaders_labelAnimated => 'Caricamento animato';

  @override
  String get debug_loaders_labelDataUpdate => 'Aggiornamento dati';

  @override
  String get debug_loaders_labelDownload => 'Download in corso';

  @override
  String get debug_loaders_labelLoading => 'Caricamento';

  @override
  String get debug_loaders_labelProcessing => 'Elaborazione';

  @override
  String get debug_loaders_labelQuickLoading => 'Caricamento rapido';

  @override
  String get debug_loaders_labelSaving => 'Salvataggio in corso...';

  @override
  String get debug_loaders_labelSync => 'Sincronizzazione';

  @override
  String get debug_loaders_labelUpload => 'Upload file';

  @override
  String get debug_loaders_sectionCircular => 'CIRCULAR PROGRESS';

  @override
  String get debug_loaders_sectionCustom => 'CUSTOM LOADERS';

  @override
  String get debug_loaders_sectionInline => 'INLINE LOADERS';

  @override
  String get debug_loaders_sectionLinear => 'LINEAR PROGRESS';

  @override
  String get debug_loaders_title => 'Caricamento e Progresso';

  @override
  String debug_location_error(String message) {
    return 'Errore: $message';
  }

  @override
  String get debug_location_retry => 'Riprova';

  @override
  String get debug_location_title => 'Stato Posizione';

  @override
  String get debug_logDetails_data => 'Dati';

  @override
  String get debug_logDetails_error => 'Errore';

  @override
  String get debug_logDetails_stackTrace => 'Stack Trace';

  @override
  String get debug_logsCopied => 'Log copiati negli appunti';

  @override
  String debug_logs_count_summary(int displayed, int total) {
    return '$displayed visualizzati / $total totali';
  }

  @override
  String get debug_logs_filter => 'Filtra';

  @override
  String debug_logs_listSummary(Object displayed, Object total) {
    return '$displayed visualizzati / $total totali';
  }

  @override
  String get debug_logs_title => 'Log Applicazione';

  @override
  String get debug_mapTitle => 'Mappa Visiva';

  @override
  String get debug_menuTooltip => 'Menu';

  @override
  String get debug_menu_databaseStatus => 'Stato Database';

  @override
  String get debug_menu_databaseSubtitle =>
      'Ispeziona i dati pendenti e sincronizzati';

  @override
  String get debug_menu_datetimeLabel => 'Data e Ora';

  @override
  String get debug_menu_datetimeSubtitle => 'Selettori di date e orari';

  @override
  String get debug_menu_displayLabel => 'Componenti Visuali';

  @override
  String get debug_menu_displaySubtitle => 'Badge, avatar e stati vuoti';

  @override
  String get debug_menu_inputsLabel => 'Input e File';

  @override
  String get debug_menu_inputsSubtitle => 'Campi testo, password e allegati';

  @override
  String get debug_menu_layoutLabel => 'Layout e Azioni';

  @override
  String get debug_menu_layoutSubtitle => 'Bottoni, card, navigazione e swipe';

  @override
  String get debug_menu_loadersLabel => 'Caricamento';

  @override
  String get debug_menu_loadersSubtitle => 'Indicatori di stato e progresso';

  @override
  String get debug_menu_locationStatus => 'Stato Posizione';

  @override
  String get debug_menu_locationSubtitle =>
      'Visualizza coordinate e precisione GPS';

  @override
  String get debug_menu_logViewer => 'Visualizzatore Log';

  @override
  String get debug_menu_logViewerSubtitle => 'Mostra i log di debug dell\'app';

  @override
  String get debug_menu_notifications => 'Debug Notifiche';

  @override
  String get debug_menu_notificationsSubtitle =>
      'Testa notifiche immediate e schedulate';

  @override
  String get debug_menu_selectionLabel => 'Selezione';

  @override
  String get debug_menu_selectionSubtitle => 'Toggle, switch e menu a tendina';

  @override
  String get debug_menu_systemBridge => 'Debug System';

  @override
  String get debug_menu_systemBridgeSubtitle => 'Stato integrazione sistema';

  @override
  String get debug_menu_timeTravel => 'Viaggio nel Tempo';

  @override
  String get debug_menu_timeTravelSubtitle => 'Mock data e ora del dispositivo';

  @override
  String get debug_menu_title => 'Catalogo UI';

  @override
  String get debug_menu_uiCatalog => 'Catalogo UI';

  @override
  String get debug_menu_uiCatalogSubtitle => 'Esplora componenti UI';

  @override
  String get debug_menu_workerStatus => 'Stato Worker';

  @override
  String get debug_menu_workerSubtitle =>
      'Mostra lo stato dei background worker';

  @override
  String get debug_notification_body => 'Questa è una notifica di test';

  @override
  String get debug_notification_cancelAllTooltip => 'Cancella Tutte';

  @override
  String get debug_notification_customScheduleSection =>
      'Programma Personalizzato';

  @override
  String get debug_notification_custom_button => 'Programma Personalizzata';

  @override
  String get debug_notification_date => 'Data';

  @override
  String get debug_notification_diagnosticsSection => 'Diagnostica';

  @override
  String get debug_notification_empty => 'Nessuna notifica in attesa';

  @override
  String get debug_notification_force => 'Forza';

  @override
  String get debug_notification_immediateSection => 'Test Notifiche Immediate';

  @override
  String get debug_notification_immediateWithActions => 'Immediata con Azioni';

  @override
  String get debug_notification_no_pending => 'Nessuna notifica in attesa.';

  @override
  String get debug_notification_pastDateError =>
      'La data/ora selezionata è nel passato';

  @override
  String get debug_notification_past_date_error =>
      'La data selezionata è nel passato.';

  @override
  String debug_notification_pendingTitle(int count) {
    return 'Notifiche In Attesa ($count)';
  }

  @override
  String get debug_notification_pendingTooltip => 'Notifiche In Attesa';

  @override
  String get debug_notification_pending_title => 'Notifiche in Attesa';

  @override
  String get debug_notification_requestExactAlarm =>
      'Richiedi Permesso Allarme Esatto';

  @override
  String get debug_notification_schedule1Min => 'Schedula tra 1 Minuto';

  @override
  String get debug_notification_schedule5Min => 'Schedula tra 5 Minuti';

  @override
  String get debug_notification_scheduleCustom => 'Schedula Custom';

  @override
  String get debug_notification_schedule_1m => 'Tra 1 minuto';

  @override
  String get debug_notification_schedule_5s => 'Tra 5 secondi';

  @override
  String get debug_notification_scheduledSection => 'Test Notifiche Schedulate';

  @override
  String get debug_notification_shiftSection => 'Test Shift Reminders';

  @override
  String get debug_notification_shiftTest =>
      'Test Reminder Turno (Domani 9:00)';

  @override
  String get debug_notification_showNow => 'Mostra Notifica Ora';

  @override
  String get debug_notification_time => 'Ora';

  @override
  String get debug_notification_timezoneDetection => 'Rilevamento Timezone';

  @override
  String get debug_notification_title => 'Debug Notifiche';

  @override
  String get debug_notification_withActions => 'Con Azioni';

  @override
  String get debug_positionUnavailable =>
      'Posizione non ancora disponibile per visualizzare la mappa.';

  @override
  String get debug_refreshAll => 'Aggiorna Tutto';

  @override
  String get debug_refreshTooltip => 'Aggiorna';

  @override
  String get debug_runAction => 'Esegui';

  @override
  String debug_scheduledWorkersSubtitle(int count) {
    return '$count worker schedulati';
  }

  @override
  String get debug_selection_headerCategories => 'Categorie disponibili';

  @override
  String get debug_selection_hintCategory => 'Seleziona una categoria';

  @override
  String get debug_selection_labelCategory => 'Categoria';

  @override
  String get debug_selection_labelNotifications => 'Notifiche Push';

  @override
  String get debug_selection_option1 => 'Opzione 1';

  @override
  String get debug_selection_option2 => 'Opzione 2';

  @override
  String get debug_selection_option3 => 'Opzione 3';

  @override
  String get debug_selection_sheetReset => 'Reset';

  @override
  String get debug_selection_sheetTitle => 'Seleziona categoria';

  @override
  String get debug_selection_subtitleNotifications =>
      'Ricevi aggiornamenti importanti';

  @override
  String get debug_selection_title => 'Selezione';

  @override
  String get debug_system_settings_app => 'Impostazioni App';

  @override
  String get debug_system_settings_appSubtitle => 'Apre impostazioni dell\'app';

  @override
  String get debug_system_settings_appSubtitleIos =>
      'Apre le impostazioni dell\'app (fallback iOS)';

  @override
  String get debug_system_settings_appSubtitleSystem =>
      'Apre impostazioni applicazioni di sistema';

  @override
  String get debug_system_settings_datetime => 'Data/Ora';

  @override
  String get debug_system_settings_datetimeSubtitle =>
      'Apre le impostazioni di data e ora';

  @override
  String get debug_system_settings_location => 'Localizzazione';

  @override
  String get debug_system_settings_locationSubtitle =>
      'Apre le impostazioni GPS del sistema';

  @override
  String get debug_system_settings_network => 'Rete';

  @override
  String get debug_system_settings_networkSubtitle =>
      'Apre le impostazioni Wi-Fi/Rete';

  @override
  String get debug_system_title => 'Debug System';

  @override
  String get debug_timeTravel_adjustOffset => 'Regola Offset';

  @override
  String get debug_timeTravel_appTime => 'Ora App';

  @override
  String get debug_timeTravel_customTime => 'Ora Personalizzata';

  @override
  String get debug_timeTravel_date => 'Data';

  @override
  String get debug_timeTravel_debugger => 'Debugger Viaggio nel Tempo';

  @override
  String get debug_timeTravel_deviceTime => 'Ora Dispositivo';

  @override
  String get debug_timeTravel_mocked => 'SIMULATO';

  @override
  String get debug_timeTravel_offset => 'Offset';

  @override
  String get debug_timeTravel_reset => 'Ripristina Ora Reale';

  @override
  String get debug_timeTravel_time => 'Ora';

  @override
  String get debug_timeTravel_title => 'Viaggio nel Tempo';

  @override
  String get debug_title => 'Debug';

  @override
  String get debug_workerLabel => 'Worker: ';

  @override
  String debug_workerLogsCount(int count) {
    return '$count log';
  }

  @override
  String get debug_workerLogsEmptyMessage => 'I log del worker appariranno qui';

  @override
  String get debug_workerLogsEmptyTitle => 'Nessun log disponibile';

  @override
  String get debug_workerLogsMenuTitle => 'Opzioni Log';

  @override
  String get debug_workerLogsTitle => 'Log Worker';

  @override
  String debug_workerLogsTitleDynamic(Object workerKey) {
    return 'Log Worker: $workerKey';
  }

  @override
  String get debug_workerMenuTitle => 'Menu Worker';

  @override
  String get debug_workerPosition => 'Posizione Worker';

  @override
  String get debug_workerStatusTitle => 'Stato Worker';

  @override
  String desktopAuthorization_error(String error) {
    return 'Autorizzazione fallita: $error';
  }

  @override
  String get desktopAuthorization_success => 'Autorizzazione riuscita';

  @override
  String get desktopLogin_loggingIn => 'Accesso in corso...';

  @override
  String get desktopLogin_scanInstruction =>
      'Scansiona il codice QR mostrato sul desktop';

  @override
  String get desktopLogin_title => 'Login Desktop';

  @override
  String errorMessage(String message) {
    return 'Errore: $message';
  }

  @override
  String get error_title => 'Errore';

  @override
  String get instructionsTitle => 'Istruzioni:';

  @override
  String get invalidSystemTimeMessage =>
      'Data/ora del dispositivo non sincronizzate. Abilita sincronizzazione automatica da rete o Internet e riprova.';

  @override
  String get invalidSystemTimeSubtitle => 'Sincronizza Data e Ora Automatiche';

  @override
  String get invalidSystemTimeTips =>
      '  •  Imposta data e ora automatiche.\n  •  Verifica fuso orario corretto.\n  •  Riavvia dispositivo se il problema persiste.';

  @override
  String get invalidSystemTimeTitle => 'Orario di Sistema Non Valido';

  @override
  String get locationDisabledMessage =>
      'Per continuare è richiesta la posizione. Abilita il GPS e concedi i permessi all\'app.';

  @override
  String get locationDisabledSubtitle => 'Consenti Accesso Posizione';

  @override
  String get locationDisabledTips =>
      '  •  Abilita GPS (alta precisione se disponibile).\n  •  Concedi permesso posizione all\'app.\n  •  Assicurati che i servizi Google siano aggiornati.';

  @override
  String get locationDisabledTitle => 'Posizione Disabilitata';

  @override
  String get locationPermissionDeniedMessageAndroid =>
      'I servizi di localizzazione sono attivi, ma l\'app non ha i permessi necessari. Concedi l\'accesso alla posizione dalle impostazioni per abilitare il tracciamento.';

  @override
  String get locationPermissionDeniedMessageIos =>
      'I servizi di localizzazione sono attivi, ma l\'app non ha i permessi necessari. Concedi l\'accesso alla posizione \"Mentre l\'app è in uso\" dalle impostazioni per abilitare il tracciamento.';

  @override
  String get locationPermissionDeniedSubtitleAndroid =>
      'Consenti l\'uso della posizione';

  @override
  String get locationPermissionDeniedSubtitleIos =>
      'Consenti l’uso della posizione per continuare';

  @override
  String get locationPermissionDeniedTipsAndroid =>
      '  •  Concedi l\'accesso alla posizione nelle impostazioni Android.\n  •  Imposta alta precisione o usa servizi Google.\n  •  Controlla restrizioni risparmio batteria sull\'app.';

  @override
  String get locationPermissionDeniedTipsIos =>
      '  •  Concedi l\'accesso alla posizione nelle impostazioni iOS.\n  •  Assicurati che i servizi di localizzazione siano abilitati per l\'app.\n  •  Controlla restrizioni privacy o risparmio batteria.';

  @override
  String get locationPermissionDeniedTitle => 'Permesso Posizione Negato';

  @override
  String get noConnectionMessage =>
      'Sembra che il dispositivo non sia connesso a Internet.\nControlla Wi-Fi/Dati Mobili e riprova.';

  @override
  String get noConnectionSubtitle => 'Controlla Rete o Modalità Aereo';

  @override
  String get noConnectionTips =>
      '  •  Abilita Wi-Fi o dati mobili.\n  •  Disattiva modalità aereo.\n  •  Riavvia il router o usa un\'altra rete.';

  @override
  String get noConnectionTitle => 'Nessuna Connessione';

  @override
  String get offlineTimesheet => 'Marcatempo Offline';

  @override
  String get openDateTimeSettings => 'Apri Impostazioni Data/Ora';

  @override
  String get openGpsSettings => 'Apri Impostazioni GPS';

  @override
  String get openNetworkSettings => 'Apri Impostazioni Rete';

  @override
  String get permissions_applicantLabel => 'Richiedente: ';

  @override
  String get permissions_approvalActionName => 'l\'approvazione';

  @override
  String get permissions_approveAction => 'Approva';

  @override
  String get permissions_approveMessage =>
      'Sei sicuro di voler approvare questo permesso?';

  @override
  String get permissions_approveSuccess => 'Richiesta approvata con successo';

  @override
  String get permissions_approveTitle => 'Approva Permesso';

  @override
  String get permissions_cancelAction => 'Annulla';

  @override
  String get permissions_cardApproved => 'APPROVATO';

  @override
  String get permissions_cardAttachFile => 'Allega file';

  @override
  String get permissions_cardCertificateSent => 'Certificato inviato.';

  @override
  String get permissions_cardJustification => 'Giustificazione';

  @override
  String get permissions_cardNoJustification => 'Nessuna giustificazione';

  @override
  String get permissions_cardSend => 'Invia';

  @override
  String get permissions_cardSendError => 'Errore durante l\'invio.';

  @override
  String permissions_cardSendErrorDetail(String error) {
    return 'Errore durante l\'invio: $error';
  }

  @override
  String get permissions_cardTimeExpired => 'Tempo scaduto';

  @override
  String permissions_cardUploadWithinHours(int hours, int minutes) {
    return 'Carica il certificato entro: ${hours}h ${minutes}m';
  }

  @override
  String permissions_cardUploadWithinMinutes(int minutes) {
    return 'Carica il certificato entro: ${minutes}m';
  }

  @override
  String permissions_confirmTitle(Object action) {
    return 'Confermi $action del permesso?\n\n';
  }

  @override
  String get permissions_dateFrom => 'Dal:';

  @override
  String get permissions_dateOn => 'Il';

  @override
  String get permissions_dateTo => 'al:';

  @override
  String get permissions_detailTitle => 'Dettagli';

  @override
  String permissions_directCollaboratorWarning(Object user) {
    return 'non risulti responsabile diretto di $user.';
  }

  @override
  String get permissions_directCollaboratorsOnly =>
      'Solo collaboratori diretti';

  @override
  String permissions_employeeNameFallback(String id) {
    return 'Dipendente $id';
  }

  @override
  String get permissions_employeesTitle => 'Permessi Dipendenti';

  @override
  String get permissions_employees_directCollaboratorsOnlyAlert =>
      'Visualizzazione solo delle richieste dei collaboratori diretti';

  @override
  String get permissions_employees_emptyMessage =>
      'Nessuna richiesta di permesso trovata per questo periodo.';

  @override
  String get permissions_employees_emptyTitle => 'Nessuna richiesta';

  @override
  String get permissions_employees_viewDaily => 'Giornaliero';

  @override
  String get permissions_emptyStateFiltered =>
      'Nessuna richiesta trovata con i filtri attuali. Prova a modificare i filtri.';

  @override
  String get permissions_emptyStateInstrStep1 => 'Tocca il pulsante + in alto';

  @override
  String get permissions_emptyStateInstrStep2 => 'Seleziona il tipo e le date';

  @override
  String get permissions_emptyStateInstrStep3 =>
      'Invia la richiesta al tuo responsabile';

  @override
  String get permissions_emptyStateInstructions =>
      'Come richiedere un permesso:';

  @override
  String get permissions_emptyStateSubtitle =>
      'Per iniziare, segui le istruzioni qui sotto.';

  @override
  String get permissions_emptyStateTitle => 'Nessuna richiesta di permesso';

  @override
  String get permissions_endDate => 'Al';

  @override
  String get permissions_endTime => 'Alle';

  @override
  String get permissions_filterAll => 'Tutti';

  @override
  String get permissions_filterApproved => 'Approvati';

  @override
  String get permissions_filterByDate => 'Filtra per data';

  @override
  String get permissions_filterByStatus => 'Stato';

  @override
  String get permissions_filterDateFrom => 'Dal';

  @override
  String get permissions_filterDateReset => 'Reset';

  @override
  String get permissions_filterDateTo => 'A';

  @override
  String get permissions_filterPastRequests => 'Richieste passate';

  @override
  String get permissions_filterPastRequestsSub =>
      'Mostra anche le richieste scadute';

  @override
  String get permissions_filterPending => 'In Attesa';

  @override
  String get permissions_filterRejected => 'Rifiutati';

  @override
  String get permissions_filterReset => 'Reset';

  @override
  String get permissions_filterSheetTitle => 'Filtra permessi';

  @override
  String get permissions_filterTooltip => 'Filtri';

  @override
  String get permissions_filterViewOptions => 'Opzioni visualizzazione';

  @override
  String get permissions_infoSection => 'Informazioni';

  @override
  String get permissions_justification => 'Giustificazione';

  @override
  String get permissions_justificationPlaceholder =>
      'Inserisci la motivazione...';

  @override
  String get permissions_missingToday => 'Chi manca oggi?';

  @override
  String get permissions_myTitle => 'I Miei Permessi';

  @override
  String get permissions_newRequestTooltip => 'Nuova richiesta';

  @override
  String get permissions_noteLabel => 'Note';

  @override
  String get permissions_periodLabel => 'Periodo: ';

  @override
  String get permissions_permissionDate => 'Data del permesso';

  @override
  String get permissions_rejectAction => 'Rifiuta';

  @override
  String get permissions_rejectMessage =>
      'Sei sicuro di voler rifiutare questa richiesta?';

  @override
  String get permissions_rejectSuccess => 'Permesso rifiutato';

  @override
  String get permissions_rejectTitle => 'Rifiuta Permesso';

  @override
  String get permissions_rejectionActionName => 'il rifiuto';

  @override
  String get permissions_requestNew => 'Richiedi Permesso';

  @override
  String get permissions_requestSent => 'Richiesta inviata correttamente';

  @override
  String get permissions_requestTitle => 'Richiedi un permesso';

  @override
  String get permissions_required => 'Obbligatorio';

  @override
  String get permissions_searchEmployee => 'Cerca dipendente';

  @override
  String get permissions_searchEmployeePlaceholder => 'Nome dipendente...';

  @override
  String permissions_selectActionMessage(String user) {
    return 'Cosa desideri fare con la richiesta di $user?';
  }

  @override
  String get permissions_selectActionTitle => 'Gestione Permesso';

  @override
  String get permissions_selectDate => 'Seleziona data';

  @override
  String get permissions_sortBy => 'Ordina per';

  @override
  String get permissions_sortNewest => 'Più recenti';

  @override
  String get permissions_sortNotImplemented =>
      'Ordinamento non ancora implementato';

  @override
  String get permissions_sortOldest => 'Meno recenti';

  @override
  String get permissions_sortTooltip => 'Ordina';

  @override
  String get permissions_startDate => 'Dal';

  @override
  String get permissions_startTime => 'Dalle';

  @override
  String get permissions_statusApproved => 'APPROVATO';

  @override
  String get permissions_statusPending => 'IN ATTESA';

  @override
  String get permissions_statusRejected => 'RIFIUTATO';

  @override
  String get permissions_submitRequest => 'Invia richiesta';

  @override
  String get permissions_submitting => 'Invio in corso...';

  @override
  String get permissions_swipeApprove => 'Approva';

  @override
  String get permissions_swipeReject => 'Rifiuta';

  @override
  String get permissions_thisUser => 'questo utente';

  @override
  String get permissions_timeFrom => 'dalle:';

  @override
  String get permissions_timeTo => 'alle:';

  @override
  String get permissions_title => 'Permessi';

  @override
  String get permissions_typeHint => 'Seleziona un tipo';

  @override
  String get permissions_typeIllness => 'Malattia';

  @override
  String get permissions_typeIllnessDisplay => 'MALATTIA';

  @override
  String get permissions_typeLabel => 'Tipo di permesso';

  @override
  String get permissions_typeLabelRich => 'Type: ';

  @override
  String get permissions_typeLeaveDisplay => 'PERMESSO';

  @override
  String get permissions_typeOther => 'Altro';

  @override
  String get permissions_typeOtherDisplay => 'ALTRO';

  @override
  String get permissions_typePermesso => 'Permesso';

  @override
  String get permissions_typeSheetTitle => 'Seleziona tipo';

  @override
  String get permissions_typeVacation => 'Ferie';

  @override
  String get permissions_typeVacationDisplay => 'FERIE';

  @override
  String permissions_userFallback(Object userId) {
    return 'Utente $userId';
  }

  @override
  String get permissions_viewAll => 'Tutti';

  @override
  String get permissions_viewPending => 'In Attesa';

  @override
  String get permissions_warningLabel => 'ATTENZIONE: ';

  @override
  String get profile_buttons_stamp => 'Pulsante di timbratura';

  @override
  String get profile_buttons_stamp_sub =>
      'Personalizza l\'aspetto del pulsante di timbratura';

  @override
  String get profile_buttons_title => 'Pulsanti di azione';

  @override
  String get profile_customizations_buttons => 'Pulsanti di azione';

  @override
  String get profile_customizations_buttons_sub =>
      'Modifica stile e interazione dei pulsanti';

  @override
  String get profile_customizations_language => 'Lingua';

  @override
  String get profile_customizations_navbar => 'Barra di navigazione';

  @override
  String get profile_customizations_navbar_sub =>
      'Personalizza l\'aspetto della barra di navigazione';

  @override
  String get profile_customizations_theme => 'Tema';

  @override
  String get profile_customizations_theme_sub =>
      'Scegli tra chiaro, scuro o tema di sistema';

  @override
  String get profile_customizations_title => 'Personalizzazioni';

  @override
  String get profile_email_fallback => 'email@example.com';

  @override
  String get profile_language_en => 'Inglese';

  @override
  String get profile_language_it => 'Italiano';

  @override
  String get profile_logout_dialog_cancel => 'Annulla';

  @override
  String get profile_logout_dialog_confirm => 'Esci';

  @override
  String get profile_logout_dialog_message =>
      'Sei sicuro di voler disconnetterti dal tuo account?';

  @override
  String get profile_logout_dialog_title => 'Conferma disconnessione';

  @override
  String get profile_logout_dialog_warning_active_timestamp =>
      'Attenzione: hai un marcatempo attivo. Procedendo con il logout, il marcatempo verrà fermato.';

  @override
  String get profile_menu_customizations => 'Personalizzazioni';

  @override
  String get profile_menu_customizations_sub =>
      'Personalizza la tua esperienza';

  @override
  String get profile_menu_logout => 'Esci';

  @override
  String get profile_menu_logout_sub => 'Disconnetti il tuo account';

  @override
  String get profile_menu_notifications => 'Notifiche';

  @override
  String get profile_menu_notifications_sub => 'Personalizza le tue notifiche';

  @override
  String get profile_menu_payslips => 'Buste Paga';

  @override
  String get profile_menu_payslips_sub => 'Consulta i tuoi cedolini';

  @override
  String get profile_menu_permissions => 'Permessi';

  @override
  String get profile_menu_permissions_sub => 'Gestisci le tue richieste';

  @override
  String get profile_menu_support => 'Supporto';

  @override
  String get profile_menu_support_sub => 'Ottieni aiuto e assistenza';

  @override
  String get profile_navbar_description =>
      'Personalizza l\'aspetto della barra di navigazione principale. Scegli lo stile che trovi più comodo e intuitivo.';

  @override
  String get profile_navbar_error => 'Errore nel caricamento dello stile';

  @override
  String get profile_navbar_preview_home => 'Home';

  @override
  String get profile_navbar_preview_profile => 'Profilo';

  @override
  String get profile_navbar_style_attached => 'Attaccato';

  @override
  String get profile_navbar_style_dot => 'Punto';

  @override
  String get profile_navbar_style_rounded => 'Rotondo';

  @override
  String get profile_navbar_style_standard => 'Standard';

  @override
  String get profile_navbar_title => 'Barra di navigazione';

  @override
  String get profile_notifications_enable => 'Abilita Notifiche';

  @override
  String get profile_notifications_enable_sub =>
      'Ricevi notifiche push e locali';

  @override
  String profile_notifications_error(String message) {
    return 'Errore: $message';
  }

  @override
  String get profile_notifications_shifts => 'Turni di Lavoro';

  @override
  String get profile_notifications_shifts_sub =>
      'Promemoria inizio e fine turno';

  @override
  String get profile_notifications_sound => 'Suoni';

  @override
  String get profile_notifications_sound_sub =>
      'Riproduci suoni alla ricezione';

  @override
  String get profile_notifications_title => 'Notifiche';

  @override
  String get profile_notifications_vibration => 'Vibrazione';

  @override
  String get profile_notifications_vibration_sub => 'Vibra alla ricezione';

  @override
  String get profile_stamp_button_title => 'Pulsante di timbratura';

  @override
  String get profile_stamp_interaction => 'Interazione del pulsante';

  @override
  String get profile_stamp_interaction_sub =>
      'Scegli il tipo di interazione preferito';

  @override
  String get profile_theme_colors => 'Tema e Colori';

  @override
  String get profile_theme_colors_sub => 'Modalità chiara, scura o automatica';

  @override
  String get profile_theme_customization => 'Personalizzazione Effetti';

  @override
  String get profile_theme_customization_sub =>
      'Modifica intensità e stili degli effetti';

  @override
  String get profile_theme_dark => 'Scuro';

  @override
  String get profile_theme_effects => 'Effetti Grafici';

  @override
  String get profile_theme_effects_sub => 'Stile visivo di card e componenti';

  @override
  String get profile_theme_font => 'Font';

  @override
  String get profile_theme_font_sub => 'Scegli la tipografia dell\'app';

  @override
  String get profile_theme_light => 'Chiaro';

  @override
  String get profile_theme_system => 'Segui il sistema';

  @override
  String get profile_theme_system_sub =>
      'Cambia automaticamente con il dispositivo';

  @override
  String get profile_theme_title => 'Tema e Stile';

  @override
  String get profile_userName_fallback => 'Nome Utente';

  @override
  String get retry => 'Riprova';

  @override
  String get serverUnreachableMessage =>
      'Impossibile raggiungere il server. Potrebbe trattarsi di un problema di rete, blocco DNS o disservizio temporaneo.';

  @override
  String get serverUnreachableSubtitle =>
      'Controlla Connessione Internet o DNS';

  @override
  String get serverUnreachableTips =>
      '  •  Se usi VPN o proxy, prova a disabilitarli.\n  •  Prova a cambiare rete o usa un hotspot.';

  @override
  String get serverUnreachableTitle => 'Server Non Raggiungibile';

  @override
  String get support_categoryBug => 'Bug';

  @override
  String get support_categoryOther => 'Altro';

  @override
  String get support_categorySuggestion => 'Suggerimento';

  @override
  String get support_categoryTimestamp => 'Problema con il Marcatempo';

  @override
  String get support_detailCategory => 'Categoria';

  @override
  String get support_detailDate => 'Data';

  @override
  String get support_detailDescription => 'Descrizione';

  @override
  String get support_detailDeviceInfo => 'Info Dispositivo';

  @override
  String get support_detailStatus => 'Stato';

  @override
  String get support_detailTitle => 'Dettaglio Segnalazione';

  @override
  String get support_detailUser => 'Utente';

  @override
  String support_detailUserFallback(int userId) {
    return 'Utente #$userId';
  }

  @override
  String get support_deviceAppVersion => 'Versione App';

  @override
  String get support_deviceBuildNumber => 'Build';

  @override
  String get support_deviceManufacturer => 'Produttore';

  @override
  String get support_deviceModel => 'Modello';

  @override
  String get support_devicePlatform => 'Piattaforma';

  @override
  String get support_deviceSdk => 'SDK';

  @override
  String get support_deviceVersion => 'Versione';

  @override
  String get support_filterByCategory => 'Filtra per categoria';

  @override
  String get support_filterByStatus => 'Filtra per stato';

  @override
  String get support_issuesEmpty => 'Nessuna segnalazione presente';

  @override
  String get support_issuesNewTooltip => 'Nuova segnalazione';

  @override
  String get support_issuesTitle => 'Segnalazioni';

  @override
  String get support_issuesTitleManage => 'Gestisci segnalazioni';

  @override
  String get support_issuesTitleMy => 'Le mie segnalazioni';

  @override
  String get support_menuManageIssues => 'Gestisci segnalazioni';

  @override
  String get support_menuManageIssuesSub => 'Tutte le segnalazioni';

  @override
  String get support_menuMyIssues => 'Le mie segnalazioni';

  @override
  String get support_menuMyIssuesSub => 'Le tue segnalazioni inviate';

  @override
  String get support_menuTitle => 'Supporto';

  @override
  String get support_reportCategoryLabel => 'Categoria';

  @override
  String get support_reportDescriptionHint =>
      'Descrivi il problema in dettaglio...';

  @override
  String get support_reportDescriptionLabel => 'Descrizione';

  @override
  String get support_reportSubmit => 'Invia Segnalazione';

  @override
  String get support_reportSubmitting => 'Invio in corso...';

  @override
  String get support_reportSuccessMessage =>
      'Grazie! La tua segnalazione è stata inviata. Il nostro team la esaminerà a breve.';

  @override
  String get support_reportSuccessTitle => 'Segnalazione Inviata';

  @override
  String get support_reportTitle => 'Segnala Problema';

  @override
  String get support_reportTitleHint => 'Breve descrizione del problema';

  @override
  String get support_reportTitleLabel => 'Titolo';

  @override
  String get support_searchPlaceholder => 'Cerca segnalazioni...';

  @override
  String get support_sortNewest => 'Più recenti';

  @override
  String get support_sortOldest => 'Più vecchi';

  @override
  String get support_statusClosed => 'Chiusa';

  @override
  String get support_statusInProgress => 'In Lavorazione';

  @override
  String get support_statusOpen => 'Aperta';

  @override
  String get support_statusResolved => 'Risolta';

  @override
  String get support_viewDetails => 'Visualizza dettagli';

  @override
  String get systemHealth_title => 'Stato Sistema';

  @override
  String get timestamp_afternoon => 'Pomeriggio';

  @override
  String timestamp_completedAt(int percent) {
    return 'Completato al $percent%';
  }

  @override
  String timestamp_dayCompletedMultiple(int count) {
    return '$count Turni registrati';
  }

  @override
  String get timestamp_dayCompletedOne => '1 Turno registrato';

  @override
  String get timestamp_entry => 'Entrata';

  @override
  String get timestamp_error_connectionError =>
      'Errore di connessione. Verifica la rete e riprova.';

  @override
  String get timestamp_error_employee_not_active =>
      'Dipendente non attivo o non associato all\'utente.';

  @override
  String get timestamp_error_generic =>
      'Si è verificato un errore. Riprova più tardi.';

  @override
  String get timestamp_error_invalid_employee_config =>
      'Dipendente non valido o senza orari configurati.';

  @override
  String get timestamp_error_justification_not_required =>
      'Non è necessario salvare una giustificazione.';

  @override
  String get timestamp_error_missing_justification_delay =>
      'Inserire la giustificazione per l\'ingresso in ritardo.';

  @override
  String get timestamp_error_noConnection =>
      'Nessuna connessione disponibile. Riprova più tardi.';

  @override
  String get timestamp_error_no_active_timestamp =>
      'Nessun marcatempo attivo trovato.';

  @override
  String get timestamp_error_no_working_hours =>
      'Oggi non hai orario lavorativo disponibile per timbrare.';

  @override
  String get timestamp_error_offlineFallback =>
      'Operazione salvata localmente. Verrà sincronizzata quando online.';

  @override
  String get timestamp_error_offline_fallback_failed =>
      'Fallback offline non riuscito.';

  @override
  String get timestamp_error_offline_save_failed =>
      'Impossibile salvare il marcatempo offline.';

  @override
  String get timestamp_error_offline_stop_failed =>
      'Impossibile fermare il marcatempo offline. Riprova.';

  @override
  String get timestamp_error_permission_active_wait =>
      'Hai un permesso attivo, attendi la finestra di tolleranza.';

  @override
  String get timestamp_error_permission_in_progress =>
      'Permesso in corso, non puoi timbrare ora.';

  @override
  String get timestamp_error_permission_too_close =>
      'Hai un permesso approvato entro 30 minuti.';

  @override
  String get timestamp_error_position_date_mismatch =>
      'La posizione deve essere registrata oggi.';

  @override
  String get timestamp_error_position_interval_too_short =>
      'Troppo presto per salvare un\'altra posizione.';

  @override
  String get timestamp_error_timestamp_already_active =>
      'Hai già un marcatempo attivo. Ferma prima quello attuale.';

  @override
  String get timestamp_error_timestamp_already_justified =>
      'Il marcatempo è già giustificato.';

  @override
  String get timestamp_exit => 'Uscita';

  @override
  String get timestamp_inProgress => 'IN CORSO';

  @override
  String get timestamp_interaction_press => 'Premi';

  @override
  String get timestamp_interaction_slide => 'Scorri';

  @override
  String get timestamp_localDataNotSynced => 'Dati locali non sincronizzati';

  @override
  String get timestamp_localDataWaitingSync =>
      'Dati locali - In attesa di sincronizzazione';

  @override
  String get timestamp_morning => 'Mattina';

  @override
  String get timestamp_noActivity => 'Nessuna attività';

  @override
  String get timestamp_noWorkScheduled => 'Oggi non è previsto lavoro';

  @override
  String get timestamp_nonWorkingDay => 'Giorno non lavorativo';

  @override
  String get timestamp_notification_missedStartBody =>
      'Il tuo turno è iniziato da 10 minuti. Ricordati di timbrare START!';

  @override
  String get timestamp_notification_missedStartTitle => 'Avviso Mancato Start';

  @override
  String get timestamp_notification_reminderEndBody =>
      'Il tuo turno è terminato 5 minuti fa. Ricordati di timbrare STOP!';

  @override
  String get timestamp_notification_reminderEndTitle => 'Promemoria Fine Turno';

  @override
  String timestamp_notification_reminderStartBody(String time) {
    return 'Il tuo turno inizia tra 5 minuti (ore $time)';
  }

  @override
  String get timestamp_notification_reminderStartTitle =>
      'Promemoria Inizio Turno';

  @override
  String get timestamp_notification_shiftStartedBody =>
      'Il tuo turno di lavoro è appena iniziato. Ricordati di terminare la timbratura quando avrai finito.';

  @override
  String get timestamp_notification_shiftStartedTitle =>
      'Il tuo turno è iniziato';

  @override
  String get timestamp_notification_shiftStoppedBody =>
      'Ti auguriamo un buon proseguimento e ti ricordiamo di avviare nuovamente la timbratura quando riprenderai a lavorare, se previsto.';

  @override
  String get timestamp_notification_shiftStoppedTitle =>
      'Il tuo turno è terminato';

  @override
  String get timestamp_offline => 'OFFLINE';

  @override
  String get timestamp_overtime => 'Straordinario';

  @override
  String get timestamp_permission_hourlyLeave => 'Permesso Orario';

  @override
  String get timestamp_permission_illness => 'Malattia';

  @override
  String get timestamp_permission_leave => 'Congedo';

  @override
  String get timestamp_permission_other => 'Altro';

  @override
  String get timestamp_permission_vacation => 'Ferie';

  @override
  String get timestamp_plannedActivity => 'Attività Pianificata';

  @override
  String get timestamp_press_justify => 'Giustifica';

  @override
  String get timestamp_press_start => 'Inizio';

  @override
  String get timestamp_press_stop => 'Stop';

  @override
  String timestamp_scheduledMultiple(int count) {
    return 'Programmati • $count turni da completare';
  }

  @override
  String get timestamp_scheduledOne => 'Programmato • 1 turno da completare';

  @override
  String timestamp_shift(int number) {
    return 'Turno $number';
  }

  @override
  String get timestamp_shiftProgress => 'Progresso turno';

  @override
  String get timestamp_slide_delay => 'Scorri per giustificare';

  @override
  String get timestamp_slide_entry => 'Scorri per timbrare l\'entrata';

  @override
  String get timestamp_slide_exit => 'Scorri per timbrare l\'uscita';

  @override
  String get timestamp_title => 'Timestamp';

  @override
  String get timestamp_travel => 'Trasferta';

  @override
  String get timestamp_type_onCall => 'REPERIBILITÁ';

  @override
  String get timestamp_type_other => 'ALTRO';

  @override
  String get timestamp_type_overtime => 'STRAORDINARIO';

  @override
  String get timestamp_type_travel => 'TRASFERTA';

  @override
  String get timestamp_type_work => 'LAVORATIVO';

  @override
  String get timestamp_waitingSync => 'In attesa di sincronizzazione';

  @override
  String get timestamp_warning_duration_too_short =>
      'Il marcatempo è durato meno di 15 minuti ed è stato cancellato.';

  @override
  String get timestamp_yourDay => 'La tua giornata';
}
