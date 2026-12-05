export const payslipsEN = {
    payslips: {
        title: 'Payslips',
        subtitle: 'Monthly history and anomaly detection (flat net, deviations, target)',
        upload_title: 'Upload Payslip',
        upload_hint:
            "Select the PDF (to keep track of the filename) and paste the text extracted from the payslip below. Automatic PDF text extraction is not yet available server-side.",
        paste_placeholder: 'Paste the payslip text here...',
        process: 'Process with AI',
        processing: 'Processing...',
        upload_success: 'Payslip processed!',
        upload_error: 'Error while processing',
        timeline_title: 'Monthly Timeline',
        anomalies_title: 'Detected Anomalies',
        no_anomalies: 'No anomalies detected in the payslip history.',
        empty: 'No payslips uploaded yet. Upload one to start tracking history.',
        target_net_title: 'Target Net',
        target_net_hint:
            'Set the agreed net salary. You will be warned if a payslip deviates beyond threshold.',
        target_net_label: 'Target Monthly Net (€)',
        table: {
            month: 'Month',
            employer: 'Employer',
            gross: 'Gross',
            net: 'Net',
            hours: 'Hours',
            anomalies: 'Anomalies',
        },
        anomaly_type: {
            flat_net: 'Flat Net',
            net_deviation: 'Net Deviation',
            target_shortfall: 'Below Target',
        },
        severity: {
            low: 'Low',
            medium: 'Medium',
            high: 'High',
        },
    },
};
