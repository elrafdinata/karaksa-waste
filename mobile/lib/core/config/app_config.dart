class AppConfig {
  static const appName = 'KARAKSA WASTE';

  /// Alamat bawaan untuk emulator Android (10.0.2.2 = PC tempat emulator berjalan).
  /// Di HP asli, ubah lewat layar Pengaturan server.
  static const defaultServerUrl = 'http://10.0.2.2:8000';

  static const requestTimeout = Duration(seconds: 20);
}

/// Merapikan alamat server yang diketik pengguna.
/// Mengembalikan null bila bukan alamat http/https yang sah.
String? normalizeServerUrl(String input) {
  var v = input.trim();
  while (v.endsWith('/')) {
    v = v.substring(0, v.length - 1);
  }
  if (v.endsWith('/api/v1')) {
    v = v.substring(0, v.length - 7);
  }
  while (v.endsWith('/')) {
    v = v.substring(0, v.length - 1);
  }
  final uri = Uri.tryParse(v);
  if (uri == null) {
    return null;
  }
  if (uri.scheme != 'http' && uri.scheme != 'https') {
    return null;
  }
  if (uri.host.isEmpty) {
    return null;
  }
  return v;
}
