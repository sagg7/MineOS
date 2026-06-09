final class AuthSession {
  const AuthSession({
    required this.userName,
    required this.email,
    required this.token,
    required this.roles,
    required this.permissions,
  });

  final String userName;
  final String email;
  final String token;
  final List<String> roles;
  final List<String> permissions;
}
