import 'dart:async';

import 'package:flutter/material.dart';

import '../../core/api/api_exception.dart';
import '../../core/config/app_config.dart';
import '../../core/state/app_state.dart';
import '../dashboard/dashboard_screen.dart';
import '../notifications/notification_service.dart';
import '../notifications/notifications_screen.dart';
import '../settings/settings_screen.dart';

/// Kerangka layar utama setelah masuk: dashboard, lonceng notifikasi, dan pengaturan.
class HomeShell extends StatefulWidget {
  const HomeShell({super.key});

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> with WidgetsBindingObserver {
  static const _pollEvery = Duration(seconds: 60);

  AppState? _app;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (_app == null) {
      _app = context.app;
      _timer = Timer.periodic(_pollEvery, (_) => _poll());
    }
  }

  @override
  void dispose() {
    _timer?.cancel();
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _poll();
    }
  }

  bool get _canNotify => _app?.profile?.can('notifications.view') ?? false;

  /// Menyegarkan angka di lonceng; kegagalan jaringan diabaikan (angka lama tetap).
  Future<void> _poll() async {
    final app = _app;
    if (app == null || !app.isSignedIn || !_canNotify) {
      return;
    }
    try {
      app.setUnread(await NotificationService(app.api).unreadCount());
    } on ApiException catch (_) {
      // Abaikan; percobaan berikutnya menyusul.
    }
  }

  Future<void> _openNotifications() async {
    await Navigator.of(context).push(
      MaterialPageRoute<void>(builder: (_) => const NotificationsScreen()),
    );
    _poll();
  }

  @override
  Widget build(BuildContext context) {
    final app = context.app;
    final unread = app.unreadNotifications;

    return Scaffold(
      appBar: AppBar(
        title: const Text(AppConfig.appName),
        actions: [
          if (app.profile?.can('notifications.view') ?? false)
            IconButton(
              tooltip: context.t('Notifikasi'),
              icon: Badge(
                label: Text(unread > 99 ? '99+' : '$unread'),
                isLabelVisible: unread > 0,
                child: const Icon(Icons.notifications_outlined),
              ),
              onPressed: _openNotifications,
            ),
          IconButton(
            tooltip: context.t('Pengaturan'),
            icon: const Icon(Icons.settings_outlined),
            onPressed: () => Navigator.of(context).push(
              MaterialPageRoute<void>(builder: (_) => const SettingsScreen()),
            ),
          ),
        ],
      ),
      body: const DashboardScreen(),
    );
  }
}
