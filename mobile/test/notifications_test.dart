import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:karaksa_waste/core/api/api_client.dart';
import 'package:karaksa_waste/core/api/api_exception.dart';
import 'package:karaksa_waste/features/notifications/notification_models.dart';
import 'package:karaksa_waste/features/notifications/notification_service.dart';

http.Response ok(Object data) => http.Response.bytes(
      utf8.encode(jsonEncode({'success': true, 'message': '', 'data': data})),
      200,
      headers: {'content-type': 'application/json'},
    );

ApiClient clientFor(MockClient mock) => ApiClient(
      baseUrl: () => 'http://test.local',
      token: () => 'abc',
      locale: () => 'id',
      client: mock,
    );

Map<String, dynamic> sample(int id, {bool read = false}) => {
      'id': id,
      'category': 'finance',
      'category_label': 'Keuangan',
      'priority': 'warning',
      'priority_label': 'Peringatan',
      'title': 'Judul $id',
      'body': 'Isi',
      'count': 2,
      'read': read,
      'created_at': '2026-11-24T10:00:00+07:00',
      'source_type': null,
      'source_id': null,
      'web_path': '/keuangan',
    };

void main() {
  test('daftar notifikasi: query filter + paginasi dibaca benar', () async {
    final api = clientFor(MockClient((req) async {
      expect(req.url.path, '/api/v1/notifications');
      expect(req.url.queryParameters['page'], '2');
      expect(req.url.queryParameters['category'], 'finance');
      expect(req.url.queryParameters['state'], 'unread');
      expect(req.url.queryParameters.containsKey('priority'), isFalse);
      return ok({
        'items': [sample(5), sample(4, read: true)],
        'meta': {'page': 2, 'last_page': 3, 'per_page': 20, 'total': 45, 'unread': 7},
      });
    }));
    final p = await NotificationService(api).list(
      page: 2,
      filter: const NotificationFilter(category: 'finance', state: 'unread'),
    );
    expect(p.items.length, 2);
    expect(p.items.first.title, 'Judul 5');
    expect(p.items.first.read, isFalse);
    expect(p.items.last.read, isTrue);
    expect(p.items.first.count, 2);
    expect(p.items.first.webPath, '/keuangan');
    expect(p.page, 2);
    expect(p.lastPage, 3);
    expect(p.unread, 7);
  });

  test('filter menghitung yang aktif', () {
    expect(const NotificationFilter().isActive, isFalse);
    expect(const NotificationFilter(category: 'x', state: 'unread').activeCount, 2);
    expect(const NotificationFilter(priority: 'critical').toQuery(), {'priority': 'critical'});
  });

  test('jumlah belum dibaca dan tandai dibaca', () async {
    final api = clientFor(MockClient((req) async {
      if (req.url.path.endsWith('/unread-count')) {
        return ok({'unread': 4});
      }
      expect(req.method, 'POST');
      expect(req.url.path, '/api/v1/notifications/9/read');
      return ok({'unread': 3});
    }));
    final svc = NotificationService(api);
    expect(await svc.unreadCount(), 4);
    expect(await svc.markRead(9), 3);
  });

  test('tandai semua dibaca mengirim kategori bila ada', () async {
    final api = clientFor(MockClient((req) async {
      expect(req.url.path, '/api/v1/notifications/read-all');
      expect(jsonDecode(req.body), {'category': 'tickets'});
      return ok({'marked': 5, 'unread': 0});
    }));
    final r = await NotificationService(api).markAllRead(category: 'tickets');
    expect(r.marked, 5);
    expect(r.unread, 0);
  });

  test('preferensi: ambil dan simpan daftar kategori aktif', () async {
    final api = clientFor(MockClient((req) async {
      if (req.method == 'PUT') {
        expect(jsonDecode(req.body), {
          'categories': ['tickets'],
        });
        return ok([
          {'category': 'tickets', 'label': 'Pengaduan', 'enabled': true},
          {'category': 'finance', 'label': 'Keuangan', 'enabled': false},
        ]);
      }
      return ok([
        {'category': 'tickets', 'label': 'Pengaduan', 'enabled': true},
        {'category': 'finance', 'label': 'Keuangan', 'enabled': true},
      ]);
    }));
    final svc = NotificationService(api);
    final before = await svc.preferences();
    expect(before.length, 2);
    final after = await svc.savePreferences(['tickets']);
    expect(after.last.enabled, isFalse);
    expect(after.first.copyWith(enabled: false).enabled, isFalse);
  });

  test('403 tanpa izin notifikasi dikenali', () async {
    final api = clientFor(MockClient((req) async => http.Response.bytes(
          utf8.encode(jsonEncode({'success': false, 'message': 'Tidak ada izin', 'code': 'forbidden'})),
          403,
          headers: {'content-type': 'application/json'},
        )));
    await expectLater(
      NotificationService(api).unreadCount(),
      throwsA(isA<ApiException>().having((e) => e.kind, 'kind', ApiErrorKind.forbidden)),
    );
  });
}
