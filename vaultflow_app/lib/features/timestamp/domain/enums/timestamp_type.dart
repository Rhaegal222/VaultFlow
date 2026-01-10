// lib/features/timestamp/data/timestamp_tipo_enum.dart

import 'package:vaultflow_app/common/models/lookups.dart';

enum TimestampType {
  lavorativo(1, 'LAVORATIVO'),
  straordinario(2, 'STRAORDINARIO'),
  reperibilita(3, 'REPERIBILITA\''),
  trasferta(4, 'TRASFERTA');

  const TimestampType(this.id, this.descrizione);

  final int id;
  final String descrizione;

  TimestampTypeLookup get toTimestampTypeLookup {
    return TimestampTypeLookup(
      id: id,
      description: descrizione,
    );
  }

  static TimestampType fromId(int id) {
    return values.firstWhere(
      (e) => e.id == id,
      orElse: () => TimestampType.lavorativo,
    );
  }

  static TimestampType fromTimestampTypeLookup(TimestampTypeLookup tipo) {
    return fromId(tipo.id);
  }

  static TimestampType fromString(String description) {
    return values.firstWhere(
      (e) => e.descrizione.toUpperCase() == description.toUpperCase(),
      orElse: () => TimestampType.lavorativo,
    );
  }

  bool get richiedeApprovazioneSpeciale {
    return this == straordinario || this == reperibilita;
  }
}

/// Extension per conversione domain -> enum
extension TimestampTypeLookupExtension on TimestampTypeLookup {
  TimestampType get toEnum => TimestampType.fromId(id);
}

