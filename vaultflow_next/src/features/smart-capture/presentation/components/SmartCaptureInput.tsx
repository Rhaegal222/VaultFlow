"use client";

import React, { useState, useCallback, KeyboardEvent } from 'react';
import { Sparkles, CheckCircle2, AlertCircle, Loader2, Send } from 'lucide-react';
import { useSmartCapture } from '../../application/useSmartCapture';

interface SmartCaptureInputProps {
    onSuccess?: (transactionId: string) => void;
    className?: string;
}

/**
 * SmartCapture Input Component
 * AI-powered natural language transaction entry
 */
export const SmartCaptureInput: React.FC<SmartCaptureInputProps> = ({
    onSuccess,
    className = '',
}) => {
    const [text, setText] = useState('');
    const { status, error, result, transactionId, process, reset } = useSmartCapture();

    const handleSubmit = useCallback(async () => {
        if (text.trim() && status !== 'processing') {
            await process(text);
            if (transactionId && onSuccess) {
                onSuccess(transactionId);
            }
        }
    }, [text, status, process, transactionId, onSuccess]);

    const handleKeyDown = useCallback((e: KeyboardEvent<HTMLInputElement>) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            handleSubmit();
        }
    }, [handleSubmit]);

    const handleReset = useCallback(() => {
        setText('');
        reset();
    }, [reset]);

    const isDisabled = status === 'processing';

    return (
        <div className={`w-full ${className}`}>
            {/* Input Container */}
            <div className="relative">
                <div className={`
                    flex items-center gap-3 p-4 rounded-2xl border transition-all duration-300
                    ${status === 'success'
                        ? 'bg-emerald-50 dark:bg-emerald-900/20 border-emerald-200 dark:border-emerald-800'
                        : status === 'error'
                            ? 'bg-red-50 dark:bg-red-900/20 border-red-200 dark:border-red-800'
                            : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700'}
                    shadow-lg shadow-slate-200/50 dark:shadow-none
                `}>
                    {/* Icon */}
                    <div className={`
                        w-10 h-10 rounded-xl flex items-center justify-center shrink-0
                        ${status === 'success' ? 'bg-emerald-500' :
                            status === 'error' ? 'bg-red-500' :
                                status === 'processing' ? 'bg-amber-500' :
                                    'bg-gradient-to-br from-emerald-500 to-cyan-500'}
                    `}>
                        {status === 'processing' ? (
                            <Loader2 className="w-5 h-5 text-white animate-spin" />
                        ) : status === 'success' ? (
                            <CheckCircle2 className="w-5 h-5 text-white" />
                        ) : status === 'error' ? (
                            <AlertCircle className="w-5 h-5 text-white" />
                        ) : (
                            <Sparkles className="w-5 h-5 text-white" />
                        )}
                    </div>

                    {/* Input */}
                    <input
                        type="text"
                        value={text}
                        onChange={(e) => setText(e.target.value)}
                        onKeyDown={handleKeyDown}
                        placeholder="Es: Ho pagato 45€ di benzina con la Visa"
                        disabled={isDisabled}
                        className={`
                            flex-1 bg-transparent border-none outline-none text-lg
                            text-slate-800 dark:text-slate-200 placeholder:text-slate-400
                            disabled:opacity-50
                        `}
                    />

                    {/* Send Button */}
                    <button
                        onClick={handleSubmit}
                        disabled={isDisabled || !text.trim()}
                        className={`
                            w-10 h-10 rounded-xl flex items-center justify-center shrink-0
                            transition-all duration-200
                            ${text.trim() && !isDisabled
                                ? 'bg-emerald-500 hover:bg-emerald-600 text-white cursor-pointer'
                                : 'bg-slate-100 dark:bg-slate-700 text-slate-400 cursor-not-allowed'}
                        `}
                    >
                        <Send className="w-5 h-5" />
                    </button>
                </div>
            </div>

            {/* Result / Error Display */}
            {(status === 'success' && result) && (
                <div className="mt-4 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 animate-in fade-in slide-in-from-bottom-2">
                    <div className="flex items-center justify-between mb-3">
                        <span className="text-sm font-medium text-emerald-700 dark:text-emerald-300">
                            Transazione registrata
                        </span>
                        <button
                            onClick={handleReset}
                            className="text-sm text-emerald-600 dark:text-emerald-400 hover:underline"
                        >
                            Nuova
                        </button>
                    </div>
                    <div className="grid grid-cols-2 gap-2 text-sm">
                        <div className="text-slate-600 dark:text-slate-400">Importo:</div>
                        <div className="font-semibold text-emerald-600 dark:text-emerald-400">
                            €{result.amount.toFixed(2)}
                        </div>
                        <div className="text-slate-600 dark:text-slate-400">Categoria:</div>
                        <div className="font-medium text-slate-800 dark:text-slate-200">
                            {result.category}
                        </div>
                        {result.paymentMethod && (
                            <>
                                <div className="text-slate-600 dark:text-slate-400">Metodo:</div>
                                <div className="text-slate-800 dark:text-slate-200">
                                    {result.paymentMethod}
                                </div>
                            </>
                        )}
                    </div>
                </div>
            )}

            {status === 'error' && error && (
                <div className="mt-4 p-4 rounded-xl bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 animate-in fade-in">
                    <div className="flex items-center justify-between">
                        <span className="text-sm text-red-700 dark:text-red-300">{error}</span>
                        <button
                            onClick={handleReset}
                            className="text-sm text-red-600 dark:text-red-400 hover:underline"
                        >
                            Riprova
                        </button>
                    </div>
                </div>
            )}
        </div>
    );
};

export default SmartCaptureInput;
