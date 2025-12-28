class TimestampEndpoints {
  static const String base = 'marcatempo';
  static const String getState = '$base/get-state';
  static const String start = '$base/avvia-marcatempo';
  static const String stop = '$base/ferma-marcatempo';
  static const String justification = '$base/giustificazione';
  static const String position = '$base/posizione';
  static const String syncMarcatempi = 'sync/marcatempo';
  static const String syncGiustificazioni = 'sync/giustificazioni';
  static const String syncPosizioni = 'sync/posizioni';
}
