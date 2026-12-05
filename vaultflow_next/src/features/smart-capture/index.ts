// SmartCapture Feature Module
// AI-powered natural language transaction capture

// Domain
export * from './domain/types';

// Application
export { useSmartCapture } from './application/useSmartCapture';

// Infrastructure
export { smartCaptureApi } from './infrastructure/api';

// Presentation
export { SmartCaptureInput } from './presentation/components/SmartCaptureInput';

// Locales
export { smartCaptureIT } from './locales/it';
export { smartCaptureEN } from './locales/en';
