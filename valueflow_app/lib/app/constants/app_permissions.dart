class AppPermissions {
  static const debug = _Debug();
  static const utenti = _Utenti();
  static const ruoli = _Ruoli();
  static const commesse = _Commesse();
  static const primaNota = _PrimaNota();
  static const assistenzeKernelShop = _AssistenzeKernelShop();
  static const cassaGenerale = _CassaGenerale();
  static const contratti = _Contratti();
  static const affidamenti = _Affidamenti();
  static const clienti = _Clienti();
  static const fornitori = _Fornitori();
  static const dipendenti = _Dipendenti();
  static const contrattiDipendenti = _ContrattiDipendenti();
  static const distacchiDipendenti = _DistacchiDipendenti();
  static const permessiDipendenti = _PermessiDipendenti();
  static const certificatiDipendenti = _CertificatiDipendenti();
  static const assegnazioneDipendenti = _AssegnazioneDipendenti();
  static const automezzi = _Automezzi();
  static const bolli = _Bolli();
  static const assicurazioni = _Assicurazioni();
  static const revisioni = _Revisioni();
  static const rifornimenti = _Rifornimenti();
  static const cisterna = _Cisterna();
  static const aziende = _Aziende();
  static const pagamenti = _Pagamenti();
  static const pianificazioneAttivita = _PianificazioneAttivita();
  static const configurazioni = _Configurazioni();
  static const attrezzature = _Attrezzature();
  static const appunti = _Appunti();
  static const visiteMediche = _VisiteMediche();
  static const comuni = _Comuni();
  static const menu = _Menu();
  static const fatture = _Fatture();
  static const schedeCarburante = _SchedeCarburante();
  static const licenzeContoProprio = _LicenzeContoProprio();
  static const verificheInail = _VerificheInail();
  static const officine = _Officine();
  static const noleggi = _Noleggi();
  static const rinnoviPolizza = _RinnoviPolizza();
  static const polizzeFidejussorie = _PolizzeFidejussorie();
  static const altreScadenze = _AltreScadenze();
  static const ticket = _Ticket();
  static const zoneTicket = _ZoneTicket();
  static const areaTicket = _AreaTicket();
  static const ticketAssistenzaInformatica = _TicketAssistenzaInformatica();
  static const merciConsegnate = _MerciConsegnate();
  static const ricerca = _Ricerca();
  static const sommario = _Sommario();
  static const marcatempo = _Marcatempo();
  static const cedolini = _Cedolini();
  static const affidamentiCommessa = _AffidamentiCommessa();
}

class _Utenti {
  const _Utenti();
  final create = 'create-users';
  final update = 'update-users';
  final delete = 'delete-users';
  final read = 'read-users';
  final assignDipendente = 'assign-dipendente';
  final lock = 'lock-users';
  final search = 'search-users';
  final assignCommessaTicket = 'assign-commessa-ticket';
}

class _Ruoli {
  const _Ruoli();
  final assign = 'assign-roles';
  final read = 'read-roles';
  final create = 'create-roles';
}

class _Commesse {
  const _Commesse();
  final read = 'read-commesse';
  final readSpeciali = 'read-commesse-speciali';
  final createGara = 'create-gara';
  final createPreventivo = 'create-preventivo';
  final readSettore = 'read-commesse-settore';
  final readOrdini = 'read-commesse-ordini';
  final updateGara = 'update-gara';
  final updatePreventivo = 'update-preventivo';
  final deleteGara = 'delete-gara';
  final deletePreventivo = 'delete-preventivo';
  final createOrdine = 'create-ordine-commessa';
  final updateOrdine = 'update-ordine-commessa';
  final deleteOrdine = 'delete-ordine-commessa';
  final readOrdiniAssociati = 'read-ordini-associati';
  final readPagamentiAssociati = 'read-pagamenti-associati';
  final createPagamentoAssociato = 'create-pagamento-associato';
  final manageKs = 'manage-commesse-ks';
  final assignContratto = 'assign-contratto-commessa';
  final createPrincipaleConsorzio = 'create-commessa-principale-consorzio';
  final updatePrincipaleConsorzio = 'update-commessa-principale-consorzio';
  final deletePrincipaleConsorzio = 'delete-commessa-principale-consorzio';
  final export = 'export-commesse';
  final updateVinta = 'update-commessa-vinta';
  final updateVintaConsorzio = 'update-commessa-vinta-consorzio';
  final createSenzaOfferta = 'create-commessa-senza-offerta';
  final delete = 'delete-commessa';
  final searchAll = 'search-all-commesse';
  final confermareOfferta = 'confermare-offerta';
  final readCostiConsuntivo = 'read-costi-consuntivo';
}

class _PrimaNota {
  const _PrimaNota();
  final readVendite = 'read-vendite';
  final createVendita = 'create-vendita';
  final closeCassa = 'close-cassa';
  final updateVendita = 'update-vendita';
  final deleteVendita = 'delete-vendita';
  final readVenditeIncassi = 'read-vendite-incassi';
  final createVenditaAfterClose = 'create-vendita-after-close';
  final updateVenditaAfterClose = 'update-vendita-after-close';
  final deleteVenditaAfterClose = 'delete-vendita-after-close';
  final readAssegniChiusi = 'read-assegni-chiusi';
  final closeCassaAfterClose = 'close-cassa-after-close';
  final totali = 'totali-prima-nota';
}

class _AssistenzeKernelShop {
  const _AssistenzeKernelShop();
  final read = 'read-assistenze-ks';
  final create = 'create-assistenza-ks';
  final update = 'update-assistenza-ks';
  final updateNonInCarico = 'update-assistenza-ks-non-in-carico';
  final returnAssistenza = 'return-assistenza-ks';
  final undoReturn = 'undo-return-assistenza-ks';
  final startAttivita = 'start-attivita-ks';
  final endAttivita = 'end-attivita-ks';
  final assignDipendenti = 'assign-dipendenti-assistenza-ks';
  final createAllRapporto = 'create-all-rapporto-ks';
}

class _CassaGenerale {
  const _CassaGenerale();
  final read = 'read-casse';
  final create = 'create-cassa';
  final createVersamento = 'create-versamento';
  final updateVersamento = 'update-versamento';
  final deleteVersamento = 'delete-versamento';
  final ritirareBusta = 'ritirare-busta';
  final updateVersamentoChiuso = 'update-versamento-chiuso';
  final deleteVersamentoChiuso = 'delete-versamento-chiuso';
}

class _Contratti {
  const _Contratti();
  final read = 'read-contratti';
  final readConsorzio = 'read-contratti-consorzio';
  final create = 'create-contratto';
  final createConsorzio = 'create-contratto-consorzio';
  final update = 'update-contratto';
  final updateConsorzio = 'update-contratto-consorzio';
  final delete = 'delete-contratto';
  final deleteConsorzio = 'delete-contratto-consorzio';
  final readOrdiniConsorzio = 'read-ordini-consorzio';
  final close = 'close-contratto';
  final closeConsorzio = 'close-contratto-consorzio';
  final readCommesseSecondarie = 'read-commesse-secondarie';
  final search = 'search-contratti';
  final readOrdiniAffidamenti = 'read-ordini-affidamenti';
  final export = 'export-contratti';
}

class _Affidamenti {
  const _Affidamenti();
  final read = 'read-affidamenti';
  final create = 'create-affidamento';
  final update = 'update-affidamento';
  final delete = 'delete-affidamento';
  final readCommesse = 'read-commesse-affidamento';
}

class _Clienti {
  const _Clienti();
  final read = 'read-clienti';
  final create = 'create-cliente';
  final update = 'update-cliente';
  final delete = 'delete-cliente';
  final lock = 'lock-cliente';
  final search = 'search-clienti';
}

class _Fornitori {
  const _Fornitori();
  final read = 'read-fornitori';
  final create = 'create-fornitore';
  final update = 'update-fornitore';
  final delete = 'delete-fornitore';
  final search = 'search-fornitori';
}

class _Dipendenti {
  const _Dipendenti();
  final read = 'read-dipendenti';
  final create = 'create-dipendente';
  final update = 'update-dipendente';
  final search = 'search-dipendenti';
  final export = 'export-dipendenti';
}

class _ContrattiDipendenti {
  const _ContrattiDipendenti();
  final read = 'read-contratti-dipendenti';
  final create = 'create-contratti-dipendenti';
  final update = 'update-contratti-dipendenti';
  final delete = 'delete-contratti-dipendenti';
}

class _DistacchiDipendenti {
  const _DistacchiDipendenti();
  final read = 'read-distacchi-dipendenti';
  final create = 'create-distacchi-dipendenti';
  final update = 'update-distacchi-dipendenti';
  final delete = 'delete-distacchi-dipendenti';
}

class _PermessiDipendenti {
  const _PermessiDipendenti();
  final read = 'read-permessi-dipendenti';
  final supervisionare = 'super-permessi-dipendenti';
  final createAssegnato = 'create-permesso-dipendente-assegnato';
  final delete = 'delete-permesso-dipendente';
}

class _CertificatiDipendenti {
  const _CertificatiDipendenti();
  final create = 'create-certificato-dipendente';
  final update = 'update-certificato-dipendente';
  final delete = 'delete-certificato-dipendente';
}

class _AssegnazioneDipendenti {
  const _AssegnazioneDipendenti();
  final create = 'create-assegnazione-dipendente';
  final update = 'update-assegnazione-dipendente';
  final delete = 'delete-assegnazione-dipendente';
}

class _Automezzi {
  const _Automezzi();
  final read = 'read-automezzi';
  final create = 'create-automezzo';
  final update = 'update-automezzo';
  final delete = 'delete-automezzo';
  final sospendere = 'sospendere-automezzo';
  final search = 'search-automezzi';
}

class _Bolli {
  const _Bolli();
  final read = 'read-bolli';
  final create = 'create-bollo';
  final update = 'update-bolli';
  final delete = 'delete-bolli';
}

class _Assicurazioni {
  const _Assicurazioni();
  final read = 'read-assicurazioni';
  final create = 'create-assicurazione';
  final update = 'update-assicurazione';
  final delete = 'delete-assicurazione';
}

class _Revisioni {
  const _Revisioni();
  final read = 'read-revisioni';
  final create = 'create-revisione';
  final update = 'update-revisione';
  final delete = 'delete-revisione';
}

class _Rifornimenti {
  const _Rifornimenti();
  final read = 'read-rifornimenti';
  final create = 'create-rifornimento';
  final update = 'update-rifornimento';
  final delete = 'delete-rifornimento';
}

class _Cisterna {
  const _Cisterna();
  final read = 'read-rifornimenti-cisterna';
  final create = 'create-rifornimento-cisterna';
  final update = 'update-rifornimento-cisterna';
  final delete = 'delete-rifornimento-cisterna';
}

class _Aziende {
  const _Aziende();
  final read = 'read-aziende';
  final create = 'create-azienda';
  final update = 'update-azienda';
  final delete = 'delete-azienda';
}

class _Pagamenti {
  const _Pagamenti();
  final read = 'read-pagamenti';
  final create = 'create-pagamento';
  final update = 'update-pagamento';
  final delete = 'delete-pagamento';
  final readNonValidati = 'read-pagamenti-non-validati';
  final autorizzaTutti = 'autorizza-tutti-pagamenti';
  final sospendere = 'sospendere-pagamento';
  final caricareBonifico = 'caricare-bonifico';
  final espletare = 'espletare-pagamento';
  final verificare = 'verificare-pagamento';
  final createConsorziata = 'create-pagamento-consorziata';
  final updateConsorziata = 'update-pagamento-consorziata';
  final updateEspletato = 'update-pagamento-espletato';
}

class _PianificazioneAttivita {
  const _PianificazioneAttivita();
  final read = 'read-pianificazione';
  final create = 'create-attivita';
  final update = 'update-attivita';
  final annullare = 'annullare-attivita';
  final export = 'export-attivita';
  final createRapporto = 'create-rapporto-attivita';
  final delete = 'delete-attivita';
  final manageAllRapporti = 'manage-all-rapporti';
  final updateRapporto = 'update-rapporto-attivita';
  final deleteRapporto = 'delete-rapporto-attivita';
  final readRapporto = 'read-rapporto-attivita';
  final readDipendenti = 'read-pianificazione-dipendenti';
  final readAutomezzi = 'read-pianificazione-automezzi';
  final manageOrariPrecedenti = 'manage-orari-precedenti';
}

class _Configurazioni {
  const _Configurazioni();
  final read = 'read-configurazioni';
  final readGestionePreventivi = 'read-gestione-preventivi';
}

class _Attrezzature {
  const _Attrezzature();
  final read = 'read-attrezzature';
  final create = 'create-attrezzatura';
  final update = 'update-attrezzatura';
  final delete = 'delete-attrezzatura';
}

class _Appunti {
  const _Appunti();
  final read = 'read-appunti';
  final delete = 'delete-appunto';
  final create = 'create-appunto';
  final update = 'update-appunto';
  final readDeleted = 'read-deleted-appunti';
  final readClosed = 'read-closed-appunti';
  final close = 'close-appunto';
  final updateUser = 'update-appunto-user-id';
}

class _VisiteMediche {
  const _VisiteMediche();
  final read = 'read-visite';
  final create = 'create-visita';
  final update = 'update-visita';
}

class _Comuni {
  const _Comuni();
  final search = 'search-comuni';
}

class _Menu {
  const _Menu();
  final readAzienda = 'read-pianificazione';
}

class _Fatture {
  const _Fatture();
  final generare = 'generare-fatture';
  final read = 'read-fatture';
}

class _SchedeCarburante {
  const _SchedeCarburante();
  final create = 'create-scheda-carburante';
  final read = 'read-schede-carburante';
  final update = 'update-scheda-carburante';
  final readPin = 'read-pin-scheda-carburante';
}

class _LicenzeContoProprio {
  const _LicenzeContoProprio();
  final read = 'read-licenze-conto-proprio';
  final create = 'create-licenza-conto-proprio';
  final update = 'update-licenza-conto-proprio';
}

class _VerificheInail {
  const _VerificheInail();
  final read = 'read-verifiche-inail';
  final create = 'create-verifica-inail';
  final update = 'update-verifica-inail';
}

class _Officine {
  const _Officine();
  final read = 'read-officine';
  final create = 'create-officina';
  final update = 'update-officina';
}

class _Noleggi {
  const _Noleggi();
  final read = 'read-noleggi';
}

class _RinnoviPolizza {
  const _RinnoviPolizza();
  final create = 'create-rinnovo-polizza';
  final update = 'update-rinnovo-polizza';
  final read = 'read-rinnovi-polizze';
}

class _PolizzeFidejussorie {
  const _PolizzeFidejussorie();
  final read = 'read-polizze';
  final create = 'create-polizza';
  final update = 'update-polizza';
  final delete = 'delete-polizza';
}

class _AltreScadenze {
  const _AltreScadenze();
  final read = 'read-scadenze';
  final create = 'create-scadenza';
  final update = 'update-scadenza';
}

class _Ticket {
  const _Ticket();
  final read = 'read-ticket';
  final create = 'create-ticket';
  final update = 'update-ticket';
  final delete = 'delete-ticket';
  final prendi = 'prendi-ticket';
  final createRapporto = 'create-rapporto-ticket';
  final rifiuta = 'rifiuta-ticket';
  final riaprire = 'riaprire-ticket';
  final readRaccolti = 'read-ticket-raccolti';
  final chiusuraMese = 'chiusura-mese-ticket';
  final chiusuraSempre = 'chiusura-sempre-ticket';
  final chiusuraTrimestre = 'chiusura-trimestre-ticket';
  final annullare = 'annullare-ticket';
  final createPreventivo = 'create-preventivo-ticket';
  final updatePreventivo = 'update-preventivo-ticket';
  final autorizzareChiusuraTrimestrale = 'autorizzare-chiusura-trimestrale';
  final deleteChiusuraTrimestrale = 'delete-chiusura-trimestrale';
  final readMerce = 'read-ticket-merce';
}

class _ZoneTicket {
  const _ZoneTicket();
  final read = 'read-zone-ticket';
  final create = 'create-zona-ticket';
  final update = 'update-zona-ticket';
  final delete = 'delete-zona-ticket';
  final assignDipendenti = 'assign-dipendenti-zona';
  final assignComuni = 'assign-comuni-zona';
}

class _AreaTicket {
  const _AreaTicket();
  final read = 'read-aree-ticket';
  final create = 'create-area-ticket';
  final update = 'update-area-ticket';
  final delete = 'delete-area-ticket';
}

class _TicketAssistenzaInformatica {
  const _TicketAssistenzaInformatica();
  final read = 'read-ticket-assistenza';
  final create = 'create-ticket-assistenza';
  final update = 'update-ticket-assistenza';
  final delete = 'delete-ticket-assistenza';
  final createPianificazione = 'create-pianificazione-ta';
  final updatePianificazione = 'update-pianificazione-ta';
}

class _MerciConsegnate {
  const _MerciConsegnate();
  final create = 'create-consegna-merce';
  final update = 'update-consegna-merce';
  final read = 'read-consegna-merce';
  final delete = 'delete-consegna-merce';
  final createRichiesta = 'create-richiesta-consegna-merce';
  final updateRichiesta = 'update-richiesta-consegna-merce';
  final deleteRichiesta = 'delete-richiesta-consegna-merce';
  final updateRichiestaEvasa = 'update-richiesta-merce-evasa';
  final deleteRichiestaEvasa = 'delete-richiesta-merce-evasa';
}

class _Ricerca {
  const _Ricerca();
  final search = 'search';
}

class _Sommario {
  const _Sommario();
  final seeWelcomeHome = 'see-welcome-home';
}

class _Marcatempo {
  const _Marcatempo();
  final read = 'read-marcatempo';
  final start = 'start-marcatempo';
  final stop = 'stop-marcatempo';
  final readStraordinari = 'read-straordinari';
  final readPosizione = 'read-posizione';
  final confermaAmministratore = 'conferma-marcatempo-amministratore';
}

class _Cedolini {
  const _Cedolini();
  final read = 'read-cedolini';
  final create = 'create-cedolino';
  final update = 'update-cedolino';
  final delete = 'delete-cedolino';
  final readPropri = 'read-propri-cedolini';
}

class _AffidamentiCommessa {
  const _AffidamentiCommessa();
  final read = 'read-affidamenti-commessa';
  final create = 'create-affidamento-commessa';
}

class _Debug {
  const _Debug();
  final read = 'read-debug';
}
