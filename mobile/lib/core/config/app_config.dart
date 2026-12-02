class AppConfig {
  static const appName = 'KARAKSA WASTE';

  /// Alamat bawaan: server produksi. Bisa diubah lewat layar Pengaturan server
  /// (untuk uji lokal: http://10.0.2.2:8000 di emulator).
  static const defaultServerUrl = 'https://app.karaksa30.my.id';

  /// Versi aplikasi ini. Dinaikkan bersama pubspec.yaml oleh scripts/release-android.php.
  static const appVersion = '1.2.7';
  static const appBuild = 10;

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
