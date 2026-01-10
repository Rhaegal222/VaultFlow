// lib/features/timestamp/data/timestamp_stato_enum.dart

import 'package:vaultflow_app/common/models/lookups.dart';

/// Enum helper per gli stati di approvazione marcatempo
/// Corrisponde alla tabella `users_timestamp_stato` nel database
enum TimestampStatus {
  inAttesa(1, 'IN ATTESA'),
  approvatoDaResponsabile(2, 'APPROVATO DA RESPONSABILE'),
  approvatoDaAmministratore(3, 'APPROVATO DA AMMINISTRATORE'),
  rifiutatoDaResponsabile(4, 'RIFIUTATO DA RESPONSABILE'),
  rifiutatoDaAmministratore(5, 'RIFIUTATO DA AMMINISTRATORE');

  const TimestampStatus(this.id, this.descrizione);

  final int id;
  final String descrizione;

  /// Converte dall'ID del database all'enum
  static TimestampStatus? fromId(int id) {
    try {
      return values.firstWhere((e) => e.id == id);
    } catch (_) {
      return null;
    }
  }

  /// Converte dalla descrizione all'enum
  static TimestampStatus? fromDescrizione(String descrizione) {
    try {
      return values.firstWhere(
        (e) => e.descrizione == descrizione.toUpperCase(),
      );
    } catch (_) {
      return null;
    }
  }

  TimestampStatusLookup get toTimestampStatusLookup {
    return TimestampStatusLookup(id: id, description: descrizione);
  }

  /// Converte un TimestampStatusLookup (freezed) in enum
  static TimestampStatus? fromTimestampStatusLookup(
      TimestampStatusLookup stato) {
    return fromId(stato.id);
  }

  /// Verifica se lo stato è approvato
  bool get isApprovato {
    return this == approvatoDaResponsabile || this == approvatoDaAmministratore;
  }

  /// Verifica se lo stato è rifiutato
  bool get isRifiutato {
    return this == rifiutatoDaResponsabile || this == rifiutatoDaAmministratore;
  }

  /// Verifica se lo stato è in attesa
  bool get isInAttesa => this == inAttesa;
}

