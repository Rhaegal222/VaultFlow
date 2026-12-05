"use client";

import { useState, useCallback } from 'react';
import { smartCaptureApi } from '../infrastructure/api';
import { SmartCaptureStatus, SmartCaptureExtracted, SmartCaptureResponse } from '../domain/types';

interface UseSmartCaptureReturn {
    status: SmartCaptureStatus;
    error: string | null;
    result: SmartCaptureExtracted | null;
    transactionId: string | null;
    process: (text: string) => Promise<void>;
    reset: () => void;
}

/**
 * Hook for SmartCapture AI processing
 */
export function useSmartCapture(): UseSmartCaptureReturn {
    const [status, setStatus] = useState<SmartCaptureStatus>('idle');
    const [error, setError] = useState<string | null>(null);
    const [result, setResult] = useState<SmartCaptureExtracted | null>(null);
    const [transactionId, setTransactionId] = useState<string | null>(null);

    const process = useCallback(async (text: string) => {
        if (!text.trim()) {
            setError('Inserisci una descrizione della transazione');
            return;
        }

        setStatus('processing');
        setError(null);
        setResult(null);
        setTransactionId(null);

        try {
            const response = await smartCaptureApi.process({ text });

            if (response.success && response.data) {
                setResult(response.data.extracted);
                setTransactionId(response.data.transaction.id);
                setStatus('success');
            } else {
                setError(response.error || 'Errore sconosciuto');
                setStatus('error');
            }
        } catch (err) {
            setError(err instanceof Error ? err.message : 'Errore di rete');
            setStatus('error');
        }
    }, []);

    const reset = useCallback(() => {
        setStatus('idle');
        setError(null);
        setResult(null);
        setTransactionId(null);
    }, []);

    return {
        status,
        error,
        result,
        transactionId,
        process,
        reset,
    };
}
