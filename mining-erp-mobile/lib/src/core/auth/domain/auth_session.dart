final class AuthSession {
  const AuthSession({
    required this.userName,
    required this.email,
    required this.token,
    required this.roles,
    required this.permissions,
    this.preferredLocale = 'es',
    this.preferredTheme = 'system',
  });

  final String userName;
  final String email;
  final String token;
  final List<String> roles;
  final List<String> permissions;
  final String preferredLocale;
  final String preferredTheme;

  AuthSession copyWith({
    String? preferredLocale,
    String? preferredTheme,
  }) {
    return AuthSession(
      userName: userName,
      email: email,
      token: token,
      roles: roles,
      permissions: permissions,
      preferredLocale: preferredLocale ?? this.preferredLocale,
      preferredTheme: preferredTheme ?? this.preferredTheme,
    );
  }
}
