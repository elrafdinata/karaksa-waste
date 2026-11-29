List<Map<String, dynamic>> _maps(dynamic v) => v is List
    ? v.whereType<Map>().map((m) => Map<String, dynamic>.from(m)).toList()
    : <Map<String, dynamic>>[];

double _num(dynamic v) => v is num ? v.toDouble() : (double.tryParse(v?.toString() ?? '') ?? 0);

class StatItem {
  const StatItem({required this.label, required this.value, this.hint});

  final String label;
  final String value;
  final String? hint;
}

class TaskItem {
  const TaskItem({required this.label, required this.count});

  final String label;
  final int count;
}

class ChartSeries {
  const ChartSeries({required this.name, required this.values, required this.tone});

  final String name;
  final List<double> values;
  final String tone;
}

class ChartData {
  const ChartData({required this.title, required this.labels, required this.series, required this.unit});

  final String title;
  final List<String> labels;
  final List<ChartSeries> series;
  final String unit;

  double get maxValue {
    var m = 0.0;
    for (final s in series) {
      for (final v in s.values) {
        if (v > m) {
          m = v;
        }
      }
    }
    return m;
  }
}

class LowStockItem {
  const LowStockItem({required this.name, required this.stock, required this.min, required this.unit});

  final String name;
  final String stock;
  final String min;
  final String unit;
}

class RecentItem {
  const RecentItem({required this.action, required this.module, this.createdAt});

  final String action;
  final String module;
  final DateTime? createdAt;
}

class DashboardData {
  const DashboardData({
    required this.userName,
    required this.roleName,
    required this.generatedAt,
    required this.stats,
    required this.tasks,
    required this.charts,
    required this.lowStock,
    required this.recent,
    required this.unread,
  });

  factory DashboardData.fromJson(Map<String, dynamic> j) {
    final user = j['user'] is Map ? Map<String, dynamic>.from(j['user'] as Map) : <String, dynamic>{};
    return DashboardData(
      userName: (user['name'] ?? '').toString(),
      roleName: (user['primary_role'] ?? '').toString(),
      generatedAt: DateTime.tryParse((j['generated_at'] ?? '').toString()),
      stats: _maps(j['stats'])
          .map((s) => StatItem(
                label: (s['label'] ?? '').toString(),
                value: (s['value'] ?? '').toString(),
                hint: (s['hint'] == null || s['hint'].toString().isEmpty) ? null : s['hint'].toString(),
              ))
          .toList(),
      tasks: _maps(j['tasks'])
          .map((t) => TaskItem(label: (t['label'] ?? '').toString(), count: _num(t['count']).toInt()))
          .toList(),
      charts: _maps(j['charts'])
          .map((c) => ChartData(
                title: (c['title'] ?? '').toString(),
                labels: c['labels'] is List ? (c['labels'] as List).map((e) => e.toString()).toList() : <String>[],
                unit: (c['unit'] ?? '').toString(),
                series: _maps(c['series'])
                    .map((s) => ChartSeries(
                          name: (s['name'] ?? '').toString(),
                          tone: (s['tone'] ?? 'brand').toString(),
                          values: s['values'] is List ? (s['values'] as List).map(_num).toList() : <double>[],
                        ))
                    .toList(),
              ))
          .toList(),
      lowStock: _maps(j['low_stock'])
          .map((r) => LowStockItem(
                name: (r['name'] ?? '').toString(),
                stock: (r['stock'] ?? '').toString(),
                min: (r['min'] ?? '').toString(),
                unit: (r['unit'] ?? '').toString(),
              ))
          .toList(),
      recent: _maps(j['recent'])
          .map((r) => RecentItem(
                action: (r['action'] ?? '').toString(),
                module: (r['module'] ?? '').toString(),
                createdAt: DateTime.tryParse((r['created_at'] ?? '').toString()),
              ))
          .toList(),
      unread: _num(j['unread_notifications']).toInt(),
    );
  }

  final String userName;
  final String roleName;
  final DateTime? generatedAt;
  final List<StatItem> stats;
  final List<TaskItem> tasks;
  final List<ChartData> charts;
  final List<LowStockItem> lowStock;
  final List<RecentItem> recent;
  final int unread;
}
