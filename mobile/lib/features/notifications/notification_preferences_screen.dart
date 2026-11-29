import 'package:flutter/material.dart';

import '../../core/api/api_exception.dart';
import '../../core/state/app_state.dart';
import '../../core/ui/error_banner.dart';
import 'notification_models.dart';
import 'notification_service.dart';

/// Pilih kategori notifikasi yang ingin diterima. Prioritas Kritis selalu tetap dikirim.
class NotificationPreferencesScreen extends StatefulWidget {
  const NotificationPreferencesScreen({super.key});

  @override
  State<NotificationPreferencesScreen> createState() => _NotificationPreferencesScreenState();
}

class _NotificationPreferencesScreenState extends State<NotificationPreferencesScreen> {
  List<NotificationPref>? _prefs;
  ApiException? _error;
  bool _loading = true;
  bool _saving = false;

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
      final p = await NotificationService(app.api).preferences();
      if (mounted) {
        setState(() => _prefs = p);
      }
    } on ApiException catch (e) {
      if (mounted && e.kind != ApiErrorKind.unauthorized) {
        setState(() => _error = e);
      }
    } finally {
      if (mounted) {
        setState(() => _loading = false);
      }
    }
  }

  Future<void> _toggle(int index, bool value) async {
    final app = context.app;
    final messenger = ScaffoldMessenger.of(context);
    final before = _prefs!;
    final next = [
      for (var i = 0; i < before.length; i++) i == index ? before[i].copyWith(enabled: value) : before[i],
    ];
    setState(() {
      _prefs = next;
      _saving = true;
    });
    try {
      final saved = await NotificationService(app.api)
          .savePreferences(next.where((p) => p.enabled).map((p) => p.category).toList());
      if (mounted) {
        setState(() => _prefs = saved);
      }
    } on ApiException catch (e) {
      if (mounted) {
        setState(() => _prefs = before);
      }
      messenger.showSnackBar(SnackBar(content: Text(app.t(e.firstMessage))));
    } finally {
      if (mounted) {
        setState(() => _saving = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final prefs = _prefs;
    return Scaffold(
      appBar: AppBar(title: Text(context.t('Preferensi notifikasi'))),
      body: _loading && prefs == null
          ? const Center(child: CircularProgressIndicator())
          : (_error != null && prefs == null)
              ? ListView(padding: const EdgeInsets.all(16), children: [ErrorBanner(error: _error!, onRetry: _load)])
              : ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    Text(
                      context.t('Pilih kategori yang ingin kamu terima di aplikasi. Notifikasi berprioritas Kritis selalu tetap dikirim.'),
                      style: Theme.of(context).textTheme.bodySmall,
                    ),
                    const SizedBox(height: 8),
                    Card(
                      child: Column(
                        children: [
                          for (var i = 0; i < (prefs?.length ?? 0); i++)
                            SwitchListTile(
                              title: Text(context.t(prefs![i].label)),
                              value: prefs[i].enabled,
                              onChanged: _saving ? null : (v) => _toggle(i, v),
                            ),
                        ],
                      ),
                    ),
                  ],
                ),
    );
  }
}
