DateTime? _date(dynamic v) => DateTime.tryParse((v ?? '').toString());

int _int(dynamic v) => v is num ? v.toInt() : (int.tryParse(v?.toString() ?? '') ?? 0);

class NotificationItem {
  NotificationItem({
    required this.id,
    required this.category,
    required this.categoryLabel,
    required this.priority,
    required this.priorityLabel,
    required this.title,
    required this.body,
    required this.count,
    required this.read,
    this.createdAt,
    this.webPath,
  });

  factory NotificationItem.fromJson(Map<String, dynamic> j) => NotificationItem(
        id: _int(j['id']),
        category: (j['category'] ?? '').toString(),
        categoryLabel: (j['category_label'] ?? j['category'] ?? '').toString(),
        priority: (j['priority'] ?? 'info').toString(),
        priorityLabel: (j['priority_label'] ?? j['priority'] ?? '').toString(),
        title: (j['title'] ?? '').toString(),
        body: (j['body'] ?? '').toString(),
        count: _int(j['count']) < 1 ? 1 : _int(j['count']),
        read: j['read'] == true,
        createdAt: _date(j['created_at']),
        webPath: (j['web_path'] == null || j['web_path'].toString().isEmpty) ? null : j['web_path'].toString(),
      );

  final int id;
  final String category;
  final String categoryLabel;
  final String priority;
  final String priorityLabel;
  final String title;
  final String body;
  final int count;
  bool read;
  final DateTime? createdAt;
  final String? webPath;
}

class NotificationPage {
  const NotificationPage({
    required this.items,
    required this.page,
    required this.lastPage,
    required this.total,
    required this.unread,
  });

  factory NotificationPage.fromJson(Map<String, dynamic> j) {
    final meta = j['meta'] is Map ? Map<String, dynamic>.from(j['meta'] as Map) : <String, dynamic>{};
    final raw = j['items'] is List ? j['items'] as List : const [];
    return NotificationPage(
      items: raw.whereType<Map>().map((m) => NotificationItem.fromJson(Map<String, dynamic>.from(m))).toList(),
      page: _int(meta['page']) < 1 ? 1 : _int(meta['page']),
      lastPage: _int(meta['last_page']) < 1 ? 1 : _int(meta['last_page']),
      total: _int(meta['total']),
      unread: _int(meta['unread']),
    );
  }

  final List<NotificationItem> items;
  final int page;
  final int lastPage;
  final int total;
  final int unread;
}

class NotificationFilter {
  const NotificationFilter({this.category, this.priority, this.state});

  /// Kode kategori (tickets, finance, ...). null = semua.
  final String? category;

  /// info | warning | critical. null = semua.
  final String? priority;

  /// unread | read. null = semua.
  final String? state;

  int get activeCount => [category, priority, state].where((e) => e != null).length;
  bool get isActive => activeCount > 0;

  Map<String, String> toQuery() => {
        'category': ?category,
        'priority': ?priority,
        'state': ?state,
      };
}

class NotificationPref {
  const NotificationPref({required this.category, required this.label, required this.enabled});

  factory NotificationPref.fromJson(Map<String, dynamic> j) => NotificationPref(
        category: (j['category'] ?? '').toString(),
        label: (j['label'] ?? j['category'] ?? '').toString(),
        enabled: j['enabled'] != false,
      );

  final String category;
  final String label;
  final bool enabled;

  NotificationPref copyWith({bool? enabled}) =>
      NotificationPref(category: category, label: label, enabled: enabled ?? this.enabled);
}

/// Kategori dan prioritas yang dikenal server; label Indonesia dipakai sebagai kunci terjemahan.
const Map<String, String> notificationCategories = {
  'tickets': 'Pengaduan',
  'announcements': 'Pengumuman',
  'reviews': 'Evaluasi layanan',
  'waste_bank': 'Bank Sampah',
  'finance': 'Keuangan',
  'inventory': 'Inventaris',
  'system': 'Sistem',
};

const Map<String, String> notificationPriorities = {
  'info': 'Informasi',
  'warning': 'Peringatan',
  'critical': 'Kritis',
};
