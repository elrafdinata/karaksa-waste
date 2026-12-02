import 'package:flutter/material.dart';

import 'core/api/api_exception.dart';
import 'core/config/app_config.dart';
import 'core/state/app_state.dart';
import 'core/ui/kw_art.dart';
import 'core/update/update_checker.dart';
import 'core/ui/theme.dart';
import 'features/auth/change_password_screen.dart';
import 'features/auth/login_screen.dart';
import 'features/home/home_shell.dart';

class KarakasaApp extends StatefulWidget {
  const KarakasaApp({super.key, required this.state});

  final AppState state;

  @override
  State<KarakasaApp> createState() => _KarakasaAppState();
}

class _KarakasaAppState extends State<KarakasaApp> {
  final _navigatorKey = GlobalKey<NavigatorState>();
  late SessionStatus _last;

  @override
  void initState() {
    super.initState();
    _last = widget.state.status;
    widget.state.addListener(_onChanged);
  }

  @override
  void dispose() {
    widget.state.removeListener(_onChanged);
    super.dispose();
  }

  /// Saat sesi berakhir/keluar, tutup semua layar yang menumpuk agar layar masuk tampil.
  void _onChanged() {
    final now = widget.state.status;
    if (now != _last) {
      if (now == SessionStatus.signedOut) {
        _navigatorKey.currentState?.popUntil((r) => r.isFirst);
      }
      _last = now;
    }
  }

  @override
  Widget build(BuildContext context) {
    final state = widget.state;
    return AppScope(
      state: state,
      child: ListenableBuilder(
        listenable: state,
        builder: (context, _) => MaterialApp(
          navigatorKey: _navigatorKey,
          title: AppConfig.appName,
          debugShowCheckedModeBanner: false,
          theme: buildTheme(Brightness.light),
          darkTheme: buildTheme(Brightness.dark),
          themeMode: state.themeMode,
          builder: (context, child) => UpdateChecker(
            navigatorKey: _navigatorKey,
            child: child ?? const SizedBox.shrink(),
          ),
          home: AnimatedSwitcher(
            duration: const Duration(milliseconds: 450),
            child: KeyedSubtree(
              key: ValueKey<SessionStatus>(state.status),
              child: switch (state.status) {
                SessionStatus.loading => const KwSplash(),
                SessionStatus.signedOut => const LoginScreen(),
                SessionStatus.signedIn => SignedInGate(app: state),
              },
            ),
          ),
        ),
      ),
    );
  }
}

/// Setelah masuk: muat profil, wajibkan ganti password bila diminta server, lalu tampilkan beranda.
class SignedInGate extends StatefulWidget {
  const SignedInGate({super.key, required this.app});

  final AppState app;

  @override
  State<SignedInGate> createState() => _SignedInGateState();
}

class _SignedInGateState extends State<SignedInGate> {
  ApiException? _error;
  bool _loading = false;

  @override
  void initState() {
    super.initState();
    if (widget.app.profile == null && !widget.app.mustChangePassword) {
      _load();
    }
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      await widget.app.refreshProfile();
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

  @override
  Widget build(BuildContext context) {
    final app = widget.app;
    if (app.mustChangePassword) {
      return const ChangePasswordScreen(forced: true);
    }
    if (app.profile != null) {
      return const HomeShell();
    }
    if (_error != null) {
      return KwErrorView(
        message: _error!.firstMessage,
        onRetry: _load,
        actions: [
          const SizedBox(height: 6),
          TextButton(
            onPressed: app.logout,
            child: Text(context.t('Keluar'), style: const TextStyle(color: kwMuted)),
          ),
        ],
      );
    }
    return KwSplash(message: _loading ? 'Memuat profil…' : 'Menyiapkan KARAKSA WASTE…');
  }
}
