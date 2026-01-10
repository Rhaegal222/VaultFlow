class AuthConfig {
  final bool enableBiometrics;
  final bool enableSocialLogin;
  final bool enableAutoLogout;
  final Duration sessionTimeout;
  final bool enableOfflineAccess;

  const AuthConfig({
    this.enableBiometrics = false,
    this.enableSocialLogin = false,
    this.enableAutoLogout = true,
    this.sessionTimeout = const Duration(minutes: 15),
    this.enableOfflineAccess = true,
  });

  factory AuthConfig.defaultConfig() {
    return const AuthConfig();
  }
}
