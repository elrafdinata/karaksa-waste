import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:karaksa_waste/core/api/api_client.dart';
import 'package:karaksa_waste/core/api/api_exception.dart';
import 'package:karaksa_waste/core/config/app_config.dart';
import 'package:karaksa_waste/core/state/app_state.dart';
import 'package:karaksa_waste/core/storage/settings_store.dart';
import 'package:karaksa_waste/core/storage/token_store.dart';

http.Response json(int status, Map<String, dynamic> body, {Map<String, String>? headers}) {
  return http.Response.bytes(
    utf8.encode(jsonEncode(body)),
    status,
    headers: {'content-type': 'application/json', ...?headers},
  );
}

ApiClient clientFor(MockClient mock, {String? token, void Function()? onUnauthorized}) {
  return ApiClient(
    baseUrl: () => 'http://test.local',
    token: () => token,
    locale: () => 'id',
    onUnauthorized: onUnauthorized,
    client: mock,
  );
}

void main() {
  test('normalizeServerUrl merapikan dan menolak alamat salah', () {
    expect(normalizeServerUrl('  http://192.168.1.10:8000/// '), 'http://192.168.1.10:8000');
    expect(normalizeServerUrl('http://a.test/api/v1/'), 'http://a.test');
    expect(normalizeServerUrl('192.168.1.10:8000'), isNull);
    expect(normalizeServerUrl('ftp://a.test'), isNull);
    expect(normalizeServerUrl(''), isNull);
  });

  test('terjemahan jatuh kembali ke teks Indonesia', () {
    final s = AppState(settings: SettingsStore(), tokens: TokenStore());
    expect(s.t('Pengaturan server'), 'Pengaturan server');
    expect(s.t('Teks yang tidak ada'), 'Teks yang tidak ada');
    s.languageCode = 'en';
    expect(s.t('Pengaturan server'), 'Server settings');
    expect(s.t('Coba lagi dalam {n} detik.', {'n': 5}), 'Try again in 5 seconds.');
    expect(s.t('Teks yang tidak ada'), 'Teks yang tidak ada');
  });

  test('respons sukses dibuka dari amplop', () async {
    final api = clientFor(MockClient((req) async {
      expect(req.url.toString(), 'http://test.local/api/v1/ping');
      expect(req.headers['Accept'], 'application/json');
      return json(200, {
        'success': true,
        'message': 'ok',
        'data': {'version': 'v1'},
      });
    }));
    final res = await api.get('/ping', authenticated: false);
    expect(res.data['version'], 'v1');
  });

  test('token dikirim sebagai Bearer', () async {
    final api = clientFor(
      MockClient((req) async {
        expect(req.headers['Authorization'], 'Bearer abc');
        return json(200, {'success': true, 'message': '', 'data': {}});
      }),
      token: 'abc',
    );
    await api.get('/me');
  });

  test('401 dengan token memicu sesi berakhir', () async {
    var expired = false;
    final api = clientFor(
      MockClient((req) async => json(401, {'success': false, 'message': 'x', 'code': 'unauthenticated'})),
      token: 'abc',
      onUnauthorized: () => expired = true,
    );
    await expectLater(
      api.get('/me'),
      throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.unauthorized)),
    );
    expect(expired, isTrue);
  });

  test('401 saat login (tanpa token) tidak memicu sesi berakhir', () async {
    var expired = false;
    final api = clientFor(
      MockClient((req) async => json(401, {'success': false, 'message': 'salah', 'code': 'invalid_credentials'})),
      onUnauthorized: () => expired = true,
    );
    await expectLater(
      api.post('/auth/login', authenticated: false, body: {'login': 'a'}),
      throwsA(isA<ApiException>().having((e) => e.code, 'code', 'invalid_credentials')),
    );
    expect(expired, isFalse);
  });

  test('403 two_factor_required dikenali', () async {
    final api = clientFor(
      MockClient((req) async => json(403, {'success': false, 'message': 'x', 'code': 'two_factor_required'})),
      token: 'abc',
    );
    await expectLater(
      api.get('/dashboard'),
      throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.twoFactorRequired)),
    );
  });

  test('422 membawa kesalahan isian', () async {
    final api = clientFor(
      MockClient((req) async => json(422, {
            'success': false,
            'message': 'Isian salah',
            'code': 'validation_failed',
            'errors': {
              'code': ['Kode salah'],
            },
          })),
    );
    try {
      await api.post('/auth/two-factor', body: {'code': '1'});
      fail('seharusnya melempar');
    } on ApiException catch (e) {
      expect(e.kind, ApiErrorKind.validation);
      expect(e.firstMessage, 'Kode salah');
    }
  });

  test('gangguan jaringan menjadi ApiException network', () async {
    final api = clientFor(MockClient((req) async => throw http.ClientException('putus')));
    await expectLater(
      api.get('/ping', authenticated: false),
      throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.network)),
    );
  });

  test('balasan bukan JSON menjadi badResponse', () async {
    final api = clientFor(MockClient((req) async => http.Response('<html>', 200)));
    await expectLater(
      api.get('/ping', authenticated: false),
      throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.badResponse)),
    );
  });
}
