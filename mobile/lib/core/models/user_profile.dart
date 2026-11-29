List<String> _strings(dynamic v) => v is List ? v.map((e) => e.toString()).toList() : const <String>[];

class UserProfile {
  const UserProfile({
    required this.id,
    required this.name,
    required this.username,
    this.email,
    this.primaryRole,
    this.roles = const [],
    this.permissions = const [],
    this.mustChangePassword = false,
  });

  factory UserProfile.fromJson(Map<String, dynamic> j) => UserProfile(
        id: (j['id'] is num) ? (j['id'] as num).toInt() : 0,
        name: (j['name'] ?? j['username'] ?? '').toString(),
        username: (j['username'] ?? '').toString(),
        email: j['email']?.toString(),
        primaryRole: j['primary_role']?.toString(),
        roles: _strings(j['roles']),
        permissions: _strings(j['permissions']),
        mustChangePassword: j['must_change_password'] == true,
      );

  final int id;
  final String name;
  final String username;
  final String? email;
  final String? primaryRole;
  final List<String> roles;
  final List<String> permissions;
  final bool mustChangePassword;

  bool can(String permission) => permissions.contains(permission);

  /// "super_admin" -> "Super Admin"
  String get roleLabel {
    final code = primaryRole;
    if (code == null || code.isEmpty) {
      return '';
    }
    return code
        .split('_')
        .where((w) => w.isNotEmpty)
        .map((w) => w[0].toUpperCase() + w.substring(1))
        .join(' ');
  }
}
