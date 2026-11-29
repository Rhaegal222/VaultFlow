// Payslip Tracker Feature Module
// Recurring version of the manual "upload buste paga PDFs, extract
// gross/net/hours, flag anomalies" forensic pass.

// Domain
export * from './domain/types';

// Application
export { usePayslips } from './application/usePayslips';

// Infrastructure
export { payslipsApi } from './infrastructure/api';

// Presentation
export * from './presentation';

// Routes
export * from './routes';

// Locales
export { payslipsIT } from './locales/it';
export { payslipsEN } from './locales/en';
