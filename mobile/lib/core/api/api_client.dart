import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;

import '../config/app_config.dart';
import 'api_exception.dart';

class ApiResponse {
  const ApiResponse(this.data, this.message);

  final dynamic data;
  final String message;
}

/// Klien tunggal untuk API KARAKSA WASTE v1.
/// Amplop sukses: {success:true, message, data}. Amplop gagal: {success:false, message, code, errors}.
class ApiClient {
  ApiClient({
    required this.baseUrl,
    required this.token,
    required this.locale,
    this.onUnauthorized,
    http.Client? client,
    this.timeout = AppConfig.requestTimeout,
  }) : _client = client ?? http.Client();

  final String Function() baseUrl;
  final String? Function() token;
  final String Function() locale;

  /// Dipanggil saat server menolak token yang sedang dipakai (sesi berakhir).
  final void Function()? onUnauthorized;

  final Duration timeout;
  final http.Client _client;

  Future<ApiResponse> get(
    String path, {
    Map<String, String>? query,
    String? token,
    bool authenticated = true,
    bool expireSession = true,
  }) =>
      _send('GET', path,
          query: query, token: token, authenticated: authenticated, expireSession: expireSession);

  Future<ApiResponse> post(
    String path, {
    Object? body,
    String? token,
    bool authenticated = true,
    bool expireSession = true,
  }) =>
      _send('POST', path,
          body: body ?? const <String, dynamic>{}, token: token, authenticated: authenticated, expireSession: expireSession);

  Future<ApiResponse> put(
    String path, {
    Object? body,
    String? token,
    bool authenticated = true,
    bool expireSession = true,
  }) =>
      _send('PUT', path,
          body: body ?? const <String, dynamic>{}, token: token, authenticated: authenticated, expireSession: expireSession);

  Future<ApiResponse> _send(
    String method,
    String path, {
    Map<String, String>? query,
    Object? body,
    String? token,
    required bool authenticated,
    required bool expireSession,
  }) async {
    final bearer = token ?? (authenticated ? this.token() : null);

    http.Response res;
    try {
      var uri = Uri.parse('${baseUrl()}/api/v1$path');
      if (query != null && query.isNotEmpty) {
        uri = uri.replace(queryParameters: query);
      }
      final req = http.Request(method, uri);
      req.headers['Accept'] = 'application/json';
      req.headers['Accept-Language'] = locale();
      if (bearer != null) {
        req.headers['Authorization'] = 'Bearer $bearer';
      }
      if (body != null) {
        req.headers['Content-Type'] = 'application/json';
        req.body = jsonEncode(body);
      }
      final streamed = await _client.send(req).timeout(timeout);
      res = await http.Response.fromStream(streamed).timeout(timeout);
    } on TimeoutException {
      throw ApiException(ApiErrorKind.timeout, 'Server tidak merespons. Coba lagi.');
    } on FormatException catch (e) {
      throw ApiException(ApiErrorKind.network, 'Alamat server tidak valid.', detail: e.message);
    } on IOException catch (e) {
      throw ApiException(ApiErrorKind.network, 'Tidak dapat terhubung ke server.', detail: e.toString());
    } on http.ClientException catch (e) {
      throw ApiException(ApiErrorKind.network, 'Tidak dapat terhubung ke server.', detail: e.message);
    }

    return _handle(res, hadToken: bearer != null, expireSession: expireSession);
  }

  ApiResponse _handle(http.Response res, {required bool hadToken, required bool expireSession}) {
    Map<String, dynamic>? json;
    try {
      final decoded = jsonDecode(utf8.decode(res.bodyBytes));
      if (decoded is Map<String, dynamic>) {
        json = decoded;
      }
    } catch (_) {
      json = null;
    }

    final status = res.statusCode;
    if (status >= 200 && status < 300) {
      if (json == null) {
        throw ApiException(ApiErrorKind.badResponse, 'Respons server tidak dikenali.', status: status);
      }
      return ApiResponse(json['data'], (json['message'] ?? '').toString());
    }

    final serverMessage = json?['message']?.toString();
    final code = json?['code']?.toString();
    final errors = _parseErrors(json?['errors']);

    ApiException make(ApiErrorKind kind, String fallback, {int? retryAfter}) => ApiException(
          kind,
          (serverMessage != null && serverMessage.isNotEmpty) ? serverMessage : fallback,
          status: status,
          code: code,
          errors: errors,
          retryAfter: retryAfter,
        );

    if (status == 401) {
      if (hadToken && expireSession) {
        onUnauthorized?.call();
      }
      throw make(ApiErrorKind.unauthorized, 'Sesi tidak valid. Silakan masuk kembali.');
    }
    if (status == 403) {
      if (code == 'two_factor_required') {
        throw make(ApiErrorKind.twoFactorRequired, 'Verifikasi dua langkah diperlukan.');
      }
      if (code == 'password_change_required') {
        throw make(ApiErrorKind.passwordChangeRequired, 'Anda harus mengganti password terlebih dahulu.');
      }
      throw make(ApiErrorKind.forbidden, 'Anda tidak memiliki izin untuk ini.');
    }
    if (status == 404) {
      throw make(ApiErrorKind.notFound, 'Data tidak ditemukan.');
    }
    if (status == 422) {
      throw make(ApiErrorKind.validation, 'Isian belum benar.');
    }
    if (status == 429) {
      final retry = int.tryParse(res.headers['retry-after'] ?? '');
      throw make(ApiErrorKind.rateLimited, 'Terlalu banyak percobaan. Coba lagi sebentar lagi.', retryAfter: retry);
    }
    if (status >= 500) {
      throw make(ApiErrorKind.server, 'Terjadi kesalahan di server. Coba lagi nanti.');
    }
    throw make(ApiErrorKind.unknown, 'Terjadi kesalahan. Coba lagi.');
  }

  Map<String, List<String>>? _parseErrors(dynamic raw) {
    if (raw is! Map) {
      return null;
    }
    final out = <String, List<String>>{};
    raw.forEach((key, value) {
      if (value is List) {
        out[key.toString()] = value.map((e) => e.toString()).toList();
      } else if (value != null) {
        out[key.toString()] = [value.toString()];
      }
    });
    return out;
  }
}
