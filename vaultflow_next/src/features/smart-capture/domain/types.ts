/**
 * SmartCapture Types
 * AI-powered natural language transaction capture
 */

export interface SmartCaptureInput {
    text: string;
    language?: 'it' | 'en';
}

export interface SmartCaptureExtracted {
    amount: number;
    category: string;
    paymentMethod?: string;
    date?: string;
    description?: string;
    type: 'expense' | 'income';
    confidence: number;
}

export interface SmartCaptureResponse {
    success: boolean;
    message: string;
    data?: {
        transaction: {
            id: string;
            amount: number;
            category: string;
            date: string;
            description?: string;
        };
        extracted: SmartCaptureExtracted;
        confidence: number;
    };
    error?: string;
}

export type SmartCaptureStatus = 'idle' | 'typing' | 'processing' | 'success' | 'error';
