import 'package:flutter/material.dart';

import '../../core/api/api_exception.dart';
import '../../core/config/app_config.dart';
import '../../core/state/app_state.dart';
import '../../core/ui/error_banner.dart';
import '../settings/server_settings_screen.dart';

/// Layar sementara paket A2: menguji koneksi ke server dan pengaturan tampilan.
/// Diganti layar login pada paket A3.
class StartScreen extends StatefulWidget {
  const StartScreen({super.key});

  @override
  State<StartScreen> createState() => _StartScreenState();
}

class _StartScreenState extends State<StartScreen> {
  bool _busy = false;
  String? _okText;
  ApiException? _error;

  Future<void> _check() async {
    final app = context.app;
    setState(() {
      _busy = true;
      _okText = null;
      _error = null;
    });
    try {
      final watch = Stopwatch()..start();
      final res = await app.api.get('/ping', authenticated: false);
      watch.stop();
      final data = res.data;
      final version = data is Map ? data['version']?.toString() : null;
      if (!mounted) {
        return;
      }
      setState(() {
        _okText = '${app.t('Terhubung')} · API ${version ?? '-'} · ${watch.elapsedMilliseconds} ms';
      });
    } on ApiException catch (e) {
      if (!mounted) {
        return;
      }
      setState(() => _error = e);
    } finally {
      if (mounted) {
        setState(() => _busy = false);
      }
    }
  }

  void _openSettings() {
    Navigator.of(context).push(
      MaterialPageRoute<void>(builder: (_) => const ServerSettingsScreen()),
    );
  }

  @override
  Widget build(BuildContext context) {
    final app = context.app;
    final scheme = Theme.of(context).colorScheme;
    final text = Theme.of(context).textTheme;

    return Scaffold(
      appBar: AppBar(
        title: const Text(AppConfig.appName),
        actions: [
          IconButton(
            tooltip: context.t('Pengaturan'),
            icon: const Icon(Icons.settings),
            onPressed: _openSettings,
          ),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (app.sessionNotice != null) ...[
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: scheme.tertiaryContainer,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Text(
                context.t(app.sessionNotice!),
                style: TextStyle(color: scheme.onTertiaryContainer),
              ),
            ),
            const SizedBox(height: 16),
          ],
          Text(context.t('Beranda uji koneksi'), style: text.titleLarge),
          const SizedBox(height: 12),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(context.t('Server'), style: text.titleMedium),
                  const SizedBox(height: 4),
                  SelectableText(app.serverUrl),
                  const SizedBox(height: 12),
                  if (_okText != null)
                    Text(_okText!, style: TextStyle(color: scheme.primary, fontWeight: FontWeight.w600))
                  else if (_error == null)
                    Text(context.t('Belum diuji.'), style: text.bodySmall),
                  if (_error != null) ErrorBanner(error: _error!),
                  const SizedBox(height: 12),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      FilledButton(
                        onPressed: _busy ? null : _check,
                        child: Text(_busy ? context.t('Mengecek...') : context.t('Cek koneksi')),
                      ),
                      OutlinedButton(
                        onPressed: _openSettings,
                        child: Text(context.t('Ubah alamat server')),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 12),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(context.t('Tampilan'), style: text.titleMedium),
                  const SizedBox(height: 12),
                  Text(context.t('Tema'), style: text.bodySmall),
                  const SizedBox(height: 6),
                  SegmentedButton<ThemeMode>(
                    segments: [
                      ButtonSegment<ThemeMode>(value: ThemeMode.system, label: Text(context.t('Sistem'))),
                      ButtonSegment<ThemeMode>(value: ThemeMode.light, label: Text(context.t('Terang'))),
                      ButtonSegment<ThemeMode>(value: ThemeMode.dark, label: Text(context.t('Gelap'))),
                    ],
                    selected: {app.themeMode},
                    onSelectionChanged: (s) => app.setThemeMode(s.first),
                  ),
                  const SizedBox(height: 16),
                  Text(context.t('Bahasa'), style: text.bodySmall),
                  const SizedBox(height: 6),
                  SegmentedButton<String>(
                    segments: const [
                      ButtonSegment<String>(value: 'id', label: Text('Indonesia')),
                      ButtonSegment<String>(value: 'en', label: Text('English')),
                    ],
                    selected: {app.languageCode},
                    onSelectionChanged: (s) => app.setLanguage(s.first),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 16),
          Text(
            context.t(
              'Login, dashboard, dan notifikasi hadir di paket berikutnya. Saat ini aplikasi hanya menguji koneksi ke server.',
            ),
            style: text.bodySmall,
          ),
        ],
      ),
    );
  }
}
