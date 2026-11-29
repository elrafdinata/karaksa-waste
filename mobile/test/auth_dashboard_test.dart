import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:karaksa_waste/core/api/api_client.dart';
import 'package:karaksa_waste/core/api/api_exception.dart';
import 'package:karaksa_waste/core/models/user_profile.dart';
import 'package:karaksa_waste/features/auth/auth_service.dart';
import 'package:karaksa_waste/features/dashboard/dashboard_data.dart';

http.Response jsonResponse(int status, Map<String, dynamic> body) => http.Response.bytes(
      utf8.encode(jsonEncode(body)),
      status,
      headers: {'content-type': 'application/json'},
    );

ApiClient clientFor(MockClient mock, {String? token, void Function()? onUnauthorized}) => ApiClient(
      baseUrl: () => 'http://test.local',
      token: () => token,
      locale: () => 'id',
      onUnauthorized: onUnauthorized,
      client: mock,
    );

void main() {
  test('login akun 2FA mengembalikan token sementara', () async {
    final api = clientFor(MockClient((req) async {
      expect(req.url.path, '/api/v1/auth/login');
      final body = jsonDecode(req.body) as Map<String, dynamic>;
      expect(body['login'], 'a@b.c');
      expect(body['device_name'], isNotEmpty);
      expect(req.headers.containsKey('Authorization'), isFalse);
      return jsonResponse(200, {
        'success': true,
        'message': 'ok',
        'data': {'two_factor_required': true, 'token': 'temp', 'email': 'a*@b.c'},
      });
    }));
    final r = await AuthService(api).login('a@b.c', 'rahasia');
    expect(r.twoFactor, isTrue);
    expect(r.token, 'temp');
    expect(r.email, 'a*@b.c');
  });

  test('login tanpa 2FA mengembalikan token penuh', () async {
    final api = clientFor(MockClient((req) async => jsonResponse(200, {
          'success': true,
          'message': 'ok',
          'data': {'two_factor_required': false, 'token': 'full', 'must_change_password': false},
        })));
    final r = await AuthService(api).login('u', 'p');
    expect(r.twoFactor, isFalse);
    expect(r.token, 'full');
  });

  test('verifikasi 2FA memakai token sementara dan 401 tidak mengakhiri sesi', () async {
    var expired = false;
    final api = clientFor(
      MockClient((req) async {
        expect(req.headers['Authorization'], 'Bearer temp');
        return jsonResponse(401, {'success': false, 'message': 'x', 'code': 'unauthenticated'});
      }),
      token: 'lain',
      onUnauthorized: () => expired = true,
    );
    await expectLater(
      AuthService(api).verifyTwoFactor('temp', '123456'),
      throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.unauthorized)),
    );
    expect(expired, isFalse);
  });

  test('verifikasi 2FA sukses mengembalikan token penuh', () async {
    final api = clientFor(MockClient((req) async => jsonResponse(200, {
          'success': true,
          'message': 'ok',
          'data': {'two_factor_required': false, 'token': 'full'},
        })));
    expect(await AuthService(api).verifyTwoFactor('temp', '123456'), 'full');
  });

  test('kode 2FA salah menghasilkan galat validasi', () async {
    final api = clientFor(MockClient((req) async => jsonResponse(422, {
          'success': false,
          'message': 'Kode verifikasi salah.',
          'code': 'two_factor_invalid',
        })));
    await expectLater(
      AuthService(api).verifyTwoFactor('temp', '000000'),
      throwsA(isA<ApiException>().having((e) => e.code, 'code', 'two_factor_invalid')),
    );
  });

  test('UserProfile membaca /me dan menyusun label peran', () {
    final p = UserProfile.fromJson({
      'id': 1,
      'name': 'Rahel',
      'username': 'racl',
      'email': 'r@x.id',
      'must_change_password': false,
      'primary_role': 'super_admin',
      'roles': ['super_admin'],
      'permissions': ['dashboard.view', 'notifications.view'],
    });
    expect(p.roleLabel, 'Super Admin');
    expect(p.can('notifications.view'), isTrue);
    expect(p.can('finance.view'), isFalse);
  });

  test('DashboardData membaca bentuk respons API', () {
    final d = DashboardData.fromJson({
      'user': {'name': 'Rahel', 'primary_role': 'Super Admin'},
      'generated_at': '2026-11-24T19:36:00+07:00',
      'stats': [
        {'label': 'Saldo kas', 'value': 'Rp 555.000', 'hint': null},
        {'label': 'Tiket terbuka', 'value': 0, 'hint': 'hari ini'},
      ],
      'tasks': [
        {'label': 'Setoran menunggu konfirmasi', 'count': 1},
      ],
      'charts': [
        {
          'title': 'Kas',
          'labels': ['Jun', 'Jul'],
          'unit': 'rb',
          'series': [
            {'name': 'Masuk', 'values': [1, 2.5], 'tone': 'brand'},
            {'name': 'Keluar', 'values': ['3', 0], 'tone': 'warn'},
          ],
        },
      ],
      'low_stock': [],
      'recent_scope': 'all',
      'recent': [
        {'action': 'auth login', 'module': 'identity_access', 'created_at': '2026-11-24T19:00:00+07:00'},
      ],
      'unread_notifications': 3,
    });
    expect(d.userName, 'Rahel');
    expect(d.stats.length, 2);
    expect(d.stats[0].hint, isNull);
    expect(d.stats[1].value, '0');
    expect(d.tasks.single.count, 1);
    expect(d.charts.single.maxValue, 3);
    expect(d.charts.single.series[1].values, [3.0, 0.0]);
    expect(d.lowStock, isEmpty);
    expect(d.recent.single.createdAt, isNotNull);
    expect(d.unread, 3);
  });

  test('DashboardData tahan terhadap data kosong', () {
    final d = DashboardData.fromJson({});
    expect(d.stats, isEmpty);
    expect(d.charts, isEmpty);
    expect(d.unread, 0);
  });
}
