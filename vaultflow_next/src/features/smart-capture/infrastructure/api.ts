import { SmartCaptureInput, SmartCaptureResponse } from '../domain/types';

const API_BASE = process.env.NEXT_PUBLIC_API_URL || '/api';

/**
 * SmartCapture API Client
 */
export const smartCaptureApi = {
    /**
     * Process natural language input and create transaction
     */
    async process(input: SmartCaptureInput): Promise<SmartCaptureResponse> {
        const token = localStorage.getItem('auth_token');

        const response = await fetch(`${API_BASE}/v1/smart-capture`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                ...(token && { 'Authorization': `Bearer ${token}` }),
            },
            body: JSON.stringify(input),
        });

        const data = await response.json();

        if (!response.ok) {
            return {
                success: false,
                message: data.message || 'Errore durante l\'elaborazione',
                error: data.error || data.message,
            };
        }

        return {
            success: true,
            message: data.message || 'Transazione elaborata',
            data: data.data,
        };
    },
};
