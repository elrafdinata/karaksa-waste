enum ApiErrorKind {
  network,
  timeout,
  badResponse,
  server,
  unauthorized,
  forbidden,
  twoFactorRequired,
  passwordChangeRequired,
  notFound,
  validation,
  rateLimited,
  unknown,
}

/// Kesalahan yang sudah diseragamkan dari lapisan API.
/// [message] boleh berupa kalimat Indonesia dari aplikasi (diterjemahkan di layar)
/// atau kalimat dari server (sudah mengikuti bahasa permintaan).
class ApiException implements Exception {
  ApiException(
    this.kind,
    this.message, {
    this.status,
    this.code,
    this.errors,
    this.retryAfter,
    this.detail,
  });

  final ApiErrorKind kind;
  final String message;
  final int? status;
  final String? code;
  final Map<String, List<String>>? errors;
  final int? retryAfter;

  /// Keterangan teknis (mis. pesan dari sistem) untuk bantuan pemecahan masalah.
  final String? detail;

  /// Pesan kesalahan isian pertama bila ada (status 422), selain itu [message].
  String get firstMessage {
    final e = errors;
    if (e != null) {
      for (final list in e.values) {
        if (list.isNotEmpty) {
          return list.first;
        }
      }
    }
    return message;
  }

  @override
  String toString() => 'ApiException($kind, $status, $code): $message';
}
