import 'package:flutter/material.dart';

import '../../core/api/api_exception.dart';
import '../../core/state/app_state.dart';
import '../../core/ui/error_banner.dart';
import '../../core/util/format.dart';
import 'bar_chart_card.dart';
import 'dashboard_data.dart';

/// Dashboard sesuai izin pengguna (isi dari /api/v1/dashboard).
class DashboardScreen extends StatefulWidget {
  const DashboardScreen({super.key});

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  DashboardData? _data;
  ApiException? _error;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        _load();
      }
    });
  }

  Future<void> _load() async {
    final app = context.app;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await app.api.get('/dashboard');
      final d = res.data;
      if (d is! Map) {
        throw ApiException(ApiErrorKind.badResponse, 'Respons server tidak dikenali.');
      }
      final data = DashboardData.fromJson(Map<String, dynamic>.from(d));
      if (!mounted) {
        return;
      }
      app.setUnread(data.unread);
      setState(() => _data = data);
    } on ApiException catch (e) {
      if (!mounted) {
        return;
      }
      if (e.kind == ApiErrorKind.passwordChangeRequired) {
        app.markPasswordChangeRequired();
        return;
      }
      if (e.kind == ApiErrorKind.unauthorized) {
        return; // sesi berakhir: layar masuk akan tampil otomatis
      }
      setState(() => _error = e);
    } finally {
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final data = _data;
    if (data == null) {
      if (_loading) {
        return const Center(child: CircularProgressIndicator());
      }
      return ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (_error != null) ErrorBanner(error: _error!, onRetry: _load),
        ],
      );
    }

    final text = Theme.of(context).textTheme;
    final scheme = Theme.of(context).colorScheme;

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        children: [
          Text(context.t('Selamat datang, {name}', {'name': data.userName}), style: text.titleLarge),
          if (data.roleName.isNotEmpty) Text(data.roleName, style: text.bodyMedium),
          if (data.generatedAt != null)
            Padding(
              padding: const EdgeInsets.only(top: 2),
              child: Text(
                context.t('Diperbarui {time}', {'time': formatTime(data.generatedAt!)}),
                style: text.bodySmall,
              ),
            ),
          if (_error != null) ...[
            const SizedBox(height: 12),
            ErrorBanner(error: _error!, onRetry: _load),
          ],
          if (data.tasks.isNotEmpty) ...[
            const SizedBox(height: 16),
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(context.t('Perlu tindakan'), style: text.titleMedium),
                    const SizedBox(height: 8),
                    for (final t in data.tasks)
                      Padding(
                        padding: const EdgeInsets.symmetric(vertical: 4),
                        child: Row(
                          children: [
                            Expanded(child: Text(t.label)),
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 2),
                              decoration: BoxDecoration(
                                color: scheme.primaryContainer,
                                borderRadius: BorderRadius.circular(12),
                              ),
                              child: Text(
                                '${t.count}',
                                style: TextStyle(color: scheme.onPrimaryContainer, fontWeight: FontWeight.w600),
                              ),
                            ),
                          ],
                        ),
                      ),
                  ],
                ),
              ),
            ),
          ],
          if (data.stats.isNotEmpty) ...[
            const SizedBox(height: 16),
            LayoutBuilder(
              builder: (context, c) {
                final w = (c.maxWidth - 8) / 2;
                return Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    for (final s in data.stats)
                      SizedBox(
                        width: w,
                        child: Card(
                          margin: EdgeInsets.zero,
                          child: Padding(
                            padding: const EdgeInsets.all(12),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(s.label, style: text.bodySmall),
                                const SizedBox(height: 4),
                                Text(s.value, style: text.titleLarge),
                                if (s.hint != null) Text(s.hint!, style: text.bodySmall),
                              ],
                            ),
                          ),
                        ),
                      ),
                  ],
                );
              },
            ),
          ],
          for (final c in data.charts) ...[
            const SizedBox(height: 16),
            BarChartCard(chart: c),
          ],
          if (data.lowStock.isNotEmpty) ...[
            const SizedBox(height: 16),
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(context.t('Stok menipis'), style: text.titleMedium),
                    const SizedBox(height: 8),
                    for (final r in data.lowStock)
                      Padding(
                        padding: const EdgeInsets.symmetric(vertical: 4),
                        child: Row(
                          children: [
                            Expanded(child: Text(r.name)),
                            Text(
                              '${r.stock} / ${r.min} ${r.unit}',
                              style: TextStyle(color: scheme.error, fontWeight: FontWeight.w600),
                            ),
                          ],
                        ),
                      ),
                  ],
                ),
              ),
            ),
          ],
          if (data.recent.isNotEmpty) ...[
            const SizedBox(height: 16),
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(context.t('Aktivitas terbaru'), style: text.titleMedium),
                    const SizedBox(height: 8),
                    for (final r in data.recent)
                      Padding(
                        padding: const EdgeInsets.symmetric(vertical: 4),
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(r.action),
                                  Text(r.module, style: text.bodySmall),
                                ],
                              ),
                            ),
                            if (r.createdAt != null) Text(formatDateTime(r.createdAt!), style: text.bodySmall),
                          ],
                        ),
                      ),
                  ],
                ),
              ),
            ),
          ],
          const SizedBox(height: 24),
        ],
      ),
    );
  }
}
