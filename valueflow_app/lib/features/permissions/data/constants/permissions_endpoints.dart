class PermissionsEndpoints {
  static const String base = 'permesso';
  static const String list = '$base/lista-permessi';
  static const String employeePermissions = '$base/permessi-dipendenti';
  static const String request = '$base/richiedi-permesso';

  // Dynamic endpoints that need ID substitution
  static String uploadCertificate(int permessoId) =>
      '$base/carica-certificato/$permessoId';
  static String approve(int permessoId) => '$base/approva-permesso/$permessoId';
  static String deny(int permessoId) => '$base/nega-permesso/$permessoId';
}
