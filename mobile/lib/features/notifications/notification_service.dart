import '../../core/api/api_client.dart';
import '../../core/api/api_exception.dart';
import 'notification_models.dart';

class MarkAllResult {
  const MarkAllResult({required this.marked, required this.unread});

  final int marked;
  final int unread;
}

/// Pemanggilan endpoint notifikasi API v1.
class NotificationService {
  NotificationService(this._api);

  final ApiClient _api;

  Map<String, dynamic> _map(dynamic d) {
    if (d is Map) {
      return Map<String, dynamic>.from(d);
    }
    throw ApiException(ApiErrorKind.badResponse, 'Respons server tidak dikenali.');
  }

  Future<NotificationPage> list({int page = 1, int perPage = 20, NotificationFilter filter = const NotificationFilter()}) async {
    final res = await _api.get('/notifications', query: {
      'page': '$page',
      'per_page': '$perPage',
      ...filter.toQuery(),
    });
    return NotificationPage.fromJson(_map(res.data));
  }

  Future<int> unreadCount() async {
    final res = await _api.get('/notifications/unread-count');
    final v = _map(res.data)['unread'];
    return v is num ? v.toInt() : 0;
  }

  /// Mengembalikan jumlah belum dibaca terbaru.
  Future<int> markRead(int id) async {
    final res = await _api.post('/notifications/$id/read');
    final v = _map(res.data)['unread'];
    return v is num ? v.toInt() : 0;
  }

  Future<MarkAllResult> markAllRead({String? category}) async {
    final res = await _api.post('/notifications/read-all', body: {'category': ?category});
    final d = _map(res.data);
    return MarkAllResult(
      marked: d['marked'] is num ? (d['marked'] as num).toInt() : 0,
      unread: d['unread'] is num ? (d['unread'] as num).toInt() : 0,
    );
  }

  List<NotificationPref> _prefs(dynamic d) {
    if (d is! List) {
      throw ApiException(ApiErrorKind.badResponse, 'Respons server tidak dikenali.');
    }
    return d.whereType<Map>().map((m) => NotificationPref.fromJson(Map<String, dynamic>.from(m))).toList();
  }

  Future<List<NotificationPref>> preferences() async {
    final res = await _api.get('/notifications/preferences');
    return _prefs(res.data);
  }

  /// [enabled] = kode kategori yang tetap menyala; sisanya dimatikan.
  Future<List<NotificationPref>> savePreferences(List<String> enabled) async {
    final res = await _api.put('/notifications/preferences', body: {'categories': enabled});
    return _prefs(res.data);
  }
}
