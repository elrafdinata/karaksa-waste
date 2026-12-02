import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api/api_exception.dart';
import '../config/app_config.dart';
import '../state/app_state.dart';
import 'update_info.dart';

/// Mengecek versi APK terhadap server saat aplikasi dibuka dan saat kembali dari latar belakang.
/// Versi lebih baru: dialog "Perbarui" (boleh ditunda). Di bawah versi minimum: dialog wajib.
class UpdateChecker extends StatefulWidget {
  const UpdateChecker({super.key, required this.navigatorKey, required this.child});

  final GlobalKey<NavigatorState> navigatorKey;
  final Widget child;

  @override
  State<UpdateChecker> createState() => _UpdateCheckerState();
}

class _UpdateCheckerState extends State<UpdateChecker> with WidgetsBindingObserver {
  static const _minGap = Duration(minutes: 15);

  DateTime? _lastCheck;
  bool _showing = false;
  int _dismissedBuild = 0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    WidgetsBinding.instance.addPostFrameCallback((_) => _check());
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _check();
    }
  }

  Future<void> _check() async {
    if (_showing) {
      return;
    }
    final now = DateTime.now();
    final last = _lastCheck;
    if (last != null && now.difference(last) < _minGap) {
      return;
    }
    final ctx = widget.navigatorKey.currentContext;
    if (ctx == null) {
      return;
    }
    final app = AppScope.of(ctx);
    _lastCheck = now;

    AppUpdateInfo? info;
    try {
      final res = await app.api.get('/app/version', authenticated: false);
      info = AppUpdateInfo.fromJson(res.data, serverUrl: app.serverUrl);
    } on ApiException {
      return;
    } catch (_) {
      return;
    }
    if (!mounted || info == null || !info.isNewerThan(AppConfig.appBuild)) {
      return;
    }
    final required = info.isRequiredFor(AppConfig.appBuild);
    if (!required && info.build <= _dismissedBuild) {
      return;
    }
    await _show(info, required);
  }

  Future<void> _show(AppUpdateInfo info, bool required) async {
    final ctx = widget.navigatorKey.currentContext;
    if (ctx == null || !ctx.mounted) {
      return;
    }
    _showing = true;
    await showDialog<void>(
      context: ctx,
      barrierDismissible: !required,
      builder: (dialogContext) => PopScope(
        canPop: !required,
        child: AlertDialog(
          icon: const Icon(Icons.system_update_alt_rounded, size: 32),
          title: Text(dialogContext.t(required ? 'Pembaruan wajib' : 'Versi baru tersedia')),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                dialogContext.t('Versi {v} sudah tersedia. Versi terpasang: {cur}.', {
                  'v': info.version.isEmpty ? '#${info.build}' : info.version,
                  'cur': AppConfig.appVersion,
                }),
              ),
              if (required) ...[
                const SizedBox(height: 8),
                Text(dialogContext.t('Aplikasi ini harus diperbarui agar tetap bisa dipakai.')),
              ],
              if (info.notes.isNotEmpty) ...[
                const SizedBox(height: 8),
                Text(info.notes, style: Theme.of(dialogContext).textTheme.bodySmall),
              ],
            ],
          ),
          actions: [
            if (!required)
              TextButton(
                onPressed: () {
                  _dismissedBuild = info.build;
                  Navigator.of(dialogContext).pop();
                },
                child: Text(dialogContext.t('Nanti')),
              ),
            FilledButton(
              onPressed: () async {
                final nav = Navigator.of(dialogContext);
                await launchUrl(info.url, mode: LaunchMode.externalApplication);
                if (!required) {
                  nav.pop();
                }
              },
              child: Text(dialogContext.t('Perbarui')),
            ),
          ],
        ),
      ),
    );
    _showing = false;
  }

  @override
  Widget build(BuildContext context) => widget.child;
}
