/// Informasi versi APK terbaru dari server (GET /api/v1/app/version).
class AppUpdateInfo {
  const AppUpdateInfo({
    required this.version,
    required this.build,
    required this.minBuild,
    required this.url,
    required this.notes,
  });

  final String version;
  final int build;
  final int minBuild;
  final Uri url;
  final String notes;

  /// Ada versi yang lebih baru dari [current] (nomor build terpasang).
  bool isNewerThan(int current) => build > current;

  /// Versi terpasang sudah di bawah batas minimum: pembaruan wajib.
  bool isRequiredFor(int current) => minBuild > current;

  /// Mengurai data server. Null bila tidak ada rilis (build 0) atau alamat server tidak sah.
  /// Alamat unduhan hanya dipercaya bila satu host dengan server; selain itu dipakai alamat baku.
  static AppUpdateInfo? fromJson(Object? data, {required String serverUrl}) {
    if (data is! Map) {
      return null;
    }
    final build = _int(data['build']);
    if (build <= 0) {
      return null;
    }
    var min = _int(data['min_build']);
    if (min < 0) {
      min = 0;
    }
    if (min > build) {
      min = build;
    }

    final base = Uri.tryParse(serverUrl.trim());
    if (base == null || base.host.isEmpty || (base.scheme != 'https' && base.scheme != 'http')) {
      return null;
    }
    var url = Uri(
      scheme: base.scheme,
      host: base.host,
      port: base.hasPort ? base.port : null,
      path: '/unduh/karaksa-waste.apk',
    );
    final raw = Uri.tryParse((data['url'] ?? '').toString());
    if (raw != null && raw.host == base.host && (raw.scheme == 'https' || raw.scheme == 'http')) {
      url = raw;
    }

    return AppUpdateInfo(
      version: (data['version'] ?? '').toString(),
      build: build,
      minBuild: min,
      url: url,
      notes: (data['notes'] ?? '').toString(),
    );
  }

  static int _int(Object? v) {
    if (v is int) {
      return v;
    }
    if (v is num) {
      return v.toInt();
    }
    return int.tryParse(v?.toString() ?? '') ?? 0;
  }
}
