import 'package:flutter/material.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/common/widgets/controls/dialogs/control_dialog.dart';
import 'package:vaultflow_app/features/timestamp/presentation/cubit/timestamp_state.dart';

class TimestampErrorHandler {
  /// Gestisce l'errore mostrando il dialog appropriato.
  /// [onRetry] è la funzione da eseguire se l'errore è ritenuto "recuperabile" (es. errore di rete).
  /// Se l'errore è logico (es. permesso in corso), il pulsante Riprova viene nascosto automaticamente.
  static Future<void> handle(
    BuildContext context, {
    required TimestampError state,
    VoidCallback? onRetry,
  }) async {
    final message = _resolveMessage(context, state);

    // Determiniamo se ha senso mostrare il pulsante Riprova
    // Se l'errore è business (es. "Già timbrato"), riprovare subito non serve.
    final isRetryable = _isRetryableError(state);

    await ControlDialog.showError(
      context,
      message: message,
      onRetry: isRetryable ? onRetry : null,
    );
  }

  /// Risolve il messaggio localizzato basandosi su uiMessageKey (prioritario) o sul messaggio raw.
  static String _resolveMessage(BuildContext context, TimestampError state) {
    // 1. Priorità alla chiave di traduzione (metodo moderno backend)
    if (state.uiMessageKey != null) {
      switch (state.uiMessageKey) {
        // Errori Business
        case 'timestamp_error_timestamp_already_active':
          return context.l10n.timestamp_error_timestamp_already_active;
        case 'timestamp_error_invalid_employee_config':
          return context.l10n.timestamp_error_invalid_employee_config;
        case 'timestamp_error_employee_not_active':
          return context.l10n.timestamp_error_employee_not_active;
        case 'timestamp_error_permission_too_close':
          return context.l10n.timestamp_error_permission_too_close;
        case 'timestamp_error_permission_in_progress':
          return context.l10n.timestamp_error_permission_in_progress;
        case 'timestamp_error_permission_active_wait':
          return context.l10n.timestamp_error_permission_active_wait;
        case 'timestamp_error_no_working_hours':
          return context.l10n.timestamp_error_no_working_hours;

        // Giustificazioni
        case 'timestamp_error_missing_justification_delay':
          return context.l10n.timestamp_error_missing_justification_delay;
        case 'timestamp_error_timestamp_already_justified':
          return context.l10n.timestamp_error_timestamp_already_justified;
        case 'timestamp_error_justification_not_required':
          return context.l10n.timestamp_error_justification_not_required;

        // Stati incoerenti / GPS
        case 'timestamp_error_no_active_timestamp':
          return context.l10n.timestamp_error_no_active_timestamp;
        case 'timestamp_error_position_date_mismatch':
          return context.l10n.timestamp_error_position_date_mismatch;
        case 'timestamp_error_position_interval_too_short':
          return context.l10n.timestamp_error_position_interval_too_short;
        case 'TIME_ENTRY_DURATION_TOO_SHORT': // Codice backend raw che a volte arriva come key
        case 'timestamp_warning_duration_too_short':
          return context.l10n.timestamp_warning_duration_too_short;

        // Offline
        case 'timestamp_error_offline_stop_failed':
          return context.l10n.timestamp_error_offline_stop_failed;
        case 'timestamp_error_offline_save_failed':
          return context.l10n.timestamp_error_offline_save_failed;
        case 'timestamp_error_offline_fallback_failed':
          return context.l10n.timestamp_error_offline_fallback_failed;
      }
    }

    // 2. Fallback su stringhe legacy (per compatibilità con vecchie logiche Dashboard)
    switch (state.message) {
      case 'timestamp_error_noConnection':
        return context.l10n.timestamp_error_noConnection;
      case 'timestamp_error_connectionError':
        return context.l10n.timestamp_error_connectionError;
      case 'timestamp_error_offlineFallback':
        return context.l10n.timestamp_error_offlineFallback;
      case 'timestamp_error_generic':
        return context.l10n.timestamp_error_generic;
      case 'timestamp_error_permission_in_progress':
        return context.l10n.timestamp_error_permission_in_progress;
    }

    // 3. Fallback generico
    // Se il messaggio sembra "umano" (ha spazi), usalo, altrimenti mostra errore generico
    if (state.message.contains(' ')) {
      return state.message;
    }
    return context.l10n.core_unexpected_error;
  }

  /// Decide se mostrare il pulsante "Riprova".
  /// Ritorna false per errori logici/business (dove riprovare la stessa azione è inutile).
  static bool _isRetryableError(TimestampError state) {
    // Lista di chiavi per le quali NON ha senso riprovare immediatamente
    final nonRetryableKeys = [
      'timestamp_error_timestamp_already_active',
      'timestamp_error_permission_in_progress',
      'timestamp_error_permission_too_close',
      'timestamp_error_no_working_hours',
      'timestamp_error_justification_not_required',
      'timestamp_warning_duration_too_short',
      'TIME_ENTRY_DURATION_TOO_SHORT',
      'timestamp_error_invalid_employee_config',
      'timestamp_error_employee_not_active',
    ];

    if (state.uiMessageKey != null &&
        nonRetryableKeys.contains(state.uiMessageKey)) {
      return false;
    }

    // Controllo anche sui messaggi legacy se necessario
    if (state.message == 'timestamp_error_permission_in_progress') {
      return false;
    }

    return true;
  }
}

