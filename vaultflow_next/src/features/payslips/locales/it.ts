export const payslipsIT = {
    payslips: {
        title: 'Buste Paga',
        subtitle: 'Storico mensile e rilevamento anomalie (netto piatto, deviazioni, target)',
        upload_title: 'Carica Busta Paga',
        upload_hint:
            "Seleziona il PDF (per tenere traccia del nome file) e incolla qui sotto il testo estratto dalla busta paga. L'estrazione automatica del testo dal PDF non è ancora disponibile lato server.",
        paste_placeholder: 'Incolla qui il testo della busta paga...',
        process: 'Elabora con AI',
        processing: 'Elaborazione...',
        upload_success: 'Busta paga elaborata!',
        upload_error: "Errore durante l'elaborazione",
        timeline_title: 'Timeline Mensile',
        anomalies_title: 'Anomalie Rilevate',
        no_anomalies: 'Nessuna anomalia rilevata nello storico delle buste paga.',
        empty: 'Nessuna busta paga caricata. Caricane una per iniziare a tracciare lo storico.',
        target_net_title: 'Netto Target',
        target_net_hint:
            'Imposta lo stipendio netto concordato. Verrai avvisato se una busta paga si discosta oltre soglia.',
        target_net_label: 'Netto Mensile Target (€)',
        table: {
            month: 'Mese',
            employer: 'Datore',
            gross: 'Lordo',
            net: 'Netto',
            hours: 'Ore',
            anomalies: 'Anomalie',
        },
        anomaly_type: {
            flat_net: 'Netto Piatto',
            net_deviation: 'Deviazione Netto',
            target_shortfall: 'Sotto Target',
        },
        severity: {
            low: 'Bassa',
            medium: 'Media',
            high: 'Alta',
        },
    },
};
