import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../core/api/api_exception.dart';
import '../../core/config/app_config.dart';
import '../../core/state/app_state.dart';
import '../../core/ui/error_banner.dart';
import '../../core/ui/theme.dart';
import '../settings/server_settings_screen.dart';
import 'auth_service.dart';

/// Masuk dengan username/email + password; bila akun wajib 2FA, lanjut ke kode 6 digit.
class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  static const _resendSeconds = 30;

  final _form = GlobalKey<FormState>();
  final _login = TextEditingController();
  final _password = TextEditingController();
  final _code = TextEditingController();

  bool _busy = false;
  bool _hidePassword = true;
  ApiException? _error;
  String? _info;

  // Tahap 2FA
  String? _tempToken;
  String? _maskedEmail;
  int _cooldown = 0;
  Timer? _timer;

  bool get _inCodeStage => _tempToken != null;

  @override
  void dispose() {
    _timer?.cancel();
    _login.dispose();
    _password.dispose();
    _code.dispose();
    super.dispose();
  }

  void _startCooldown() {
    _timer?.cancel();
    setState(() => _cooldown = _resendSeconds);
    _timer = Timer.periodic(const Duration(seconds: 1), (t) {
      if (!mounted) {
        t.cancel();
        return;
      }
      setState(() => _cooldown = _cooldown - 1);
      if (_cooldown <= 0) {
        t.cancel();
      }
    });
  }

  void _backToCredentials({ApiException? error}) {
    _timer?.cancel();
    setState(() {
      _tempToken = null;
      _maskedEmail = null;
      _cooldown = 0;
      _code.clear();
      _info = null;
      _error = error;
    });
  }

  Future<void> _submitCredentials() async {
    if (!(_form.currentState?.validate() ?? false)) {
      return;
    }
    final app = context.app;
    FocusScope.of(context).unfocus();
    setState(() {
      _busy = true;
      _error = null;
      _info = null;
    });
    try {
      final r = await AuthService(app.api).login(_login.text.trim(), _password.text);
      if (!mounted) {
        return;
      }
      if (r.twoFactor) {
        setState(() {
          _tempToken = r.token;
          _maskedEmail = r.email;
          _password.clear();
          _code.clear();
        });
        _startCooldown();
      } else {
        await app.signIn(r.token);
      }
    } on ApiException catch (e) {
      if (mounted) {
        setState(() => _error = e);
      }
    } finally {
      if (mounted) {
        setState(() => _busy = false);
      }
    }
  }

  Future<void> _verify() async {
    final code = _code.text.trim();
    if (code.length != 6) {
      setState(() => _error = ApiException(ApiErrorKind.validation, 'Kode verifikasi harus 6 digit.'));
      return;
    }
    final app = context.app;
    FocusScope.of(context).unfocus();
    setState(() {
      _busy = true;
      _error = null;
      _info = null;
    });
    try {
      final token = await AuthService(app.api).verifyTwoFactor(_tempToken!, code);
      await app.signIn(token);
    } on ApiException catch (e) {
      if (!mounted) {
        return;
      }
      if (e.kind == ApiErrorKind.unauthorized) {
        _backToCredentials(
          error: ApiException(ApiErrorKind.unauthorized, 'Waktu verifikasi habis. Silakan masuk kembali.'),
        );
      } else {
        setState(() => _error = e);
      }
    } finally {
      if (mounted) {
        setState(() => _busy = false);
      }
    }
  }

  Future<void> _resend() async {
    if (_cooldown > 0 || _busy) {
      return;
    }
    final app = context.app;
    setState(() {
      _busy = true;
      _error = null;
      _info = null;
    });
    try {
      await AuthService(app.api).resendTwoFactor(_tempToken!);
      if (!mounted) {
        return;
      }
      setState(() => _info = 'Kode baru sudah dikirim.');
      _startCooldown();
    } on ApiException catch (e) {
      if (!mounted) {
        return;
      }
      if (e.kind == ApiErrorKind.unauthorized) {
        _backToCredentials(
          error: ApiException(ApiErrorKind.unauthorized, 'Waktu verifikasi habis. Silakan masuk kembali.'),
        );
      } else {
        setState(() => _error = e);
      }
    } finally {
      if (mounted) {
        setState(() => _busy = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final app = context.app;
    final scheme = Theme.of(context).colorScheme;
    final text = Theme.of(context).textTheme;

    return Scaffold(
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        scrolledUnderElevation: 0,
        actions: [
          TextButton(
            onPressed: () => app.setLanguage(app.languageCode == 'id' ? 'en' : 'id'),
            child: Text(app.languageCode == 'id' ? 'EN' : 'ID'),
          ),
          IconButton(
            tooltip: context.t('Pengaturan server'),
            icon: const Icon(Icons.dns_outlined),
            onPressed: () => Navigator.of(context).push(
              MaterialPageRoute<void>(builder: (_) => const ServerSettingsScreen()),
            ),
          ),
        ],
      ),
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 16),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Center(
                    child: CircleAvatar(
                      radius: 32,
                      backgroundColor: brandGreen,
                      child: const Icon(Icons.eco, color: Colors.white, size: 34),
                    ),
                  ),
                  const SizedBox(height: 12),
                  Text(AppConfig.appName, textAlign: TextAlign.center, style: text.headlineSmall),
                  const SizedBox(height: 24),
                  if (app.sessionNotice != null && !_inCodeStage) ...[
                    _Notice(color: scheme.tertiaryContainer, onColor: scheme.onTertiaryContainer, message: context.t(app.sessionNotice!)),
                    const SizedBox(height: 16),
                  ],
                  if (_inCodeStage) ..._codeStage(context) else ..._credentialStage(context),
                  if (_error != null) ...[
                    const SizedBox(height: 16),
                    ErrorBanner(error: _error!),
                  ],
                  if (_info != null) ...[
                    const SizedBox(height: 16),
                    _Notice(color: scheme.primaryContainer, onColor: scheme.onPrimaryContainer, message: context.t(_info!)),
                  ],
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  List<Widget> _credentialStage(BuildContext context) {
    return [
      Form(
        key: _form,
        child: AutofillGroup(
          child: Column(
            children: [
              TextFormField(
                controller: _login,
                enabled: !_busy,
                keyboardType: TextInputType.emailAddress,
                textInputAction: TextInputAction.next,
                autocorrect: false,
                enableSuggestions: false,
                autofillHints: const [AutofillHints.username, AutofillHints.email],
                decoration: InputDecoration(
                  labelText: context.t('Username atau email'),
                  prefixIcon: const Icon(Icons.person_outline),
                  border: const OutlineInputBorder(),
                ),
                validator: (v) => (v ?? '').trim().isEmpty ? context.t('Isi username atau email.') : null,
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _password,
                enabled: !_busy,
                obscureText: _hidePassword,
                textInputAction: TextInputAction.done,
                autofillHints: const [AutofillHints.password],
                onFieldSubmitted: (_) => _submitCredentials(),
                decoration: InputDecoration(
                  labelText: context.t('Password'),
                  prefixIcon: const Icon(Icons.lock_outline),
                  border: const OutlineInputBorder(),
                  suffixIcon: IconButton(
                    tooltip: context.t(_hidePassword ? 'Tampilkan password' : 'Sembunyikan password'),
                    icon: Icon(_hidePassword ? Icons.visibility_outlined : Icons.visibility_off_outlined),
                    onPressed: () => setState(() => _hidePassword = !_hidePassword),
                  ),
                ),
                validator: (v) => (v ?? '').isEmpty ? context.t('Isi password.') : null,
              ),
            ],
          ),
        ),
      ),
      const SizedBox(height: 20),
      FilledButton(
        onPressed: _busy ? null : _submitCredentials,
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 12),
          child: Text(_busy ? context.t('Memproses...') : context.t('Masuk')),
        ),
      ),
    ];
  }

  List<Widget> _codeStage(BuildContext context) {
    final text = Theme.of(context).textTheme;
    return [
      Text(context.t('Verifikasi dua langkah'), style: text.titleMedium, textAlign: TextAlign.center),
      const SizedBox(height: 8),
      Text(
        context.t('Kode 6 digit dikirim ke {email}. Kode berlaku 10 menit.', {'email': _maskedEmail ?? '-'}),
        textAlign: TextAlign.center,
        style: text.bodyMedium,
      ),
      const SizedBox(height: 16),
      TextField(
        controller: _code,
        enabled: !_busy,
        autofocus: true,
        keyboardType: TextInputType.number,
        textAlign: TextAlign.center,
        maxLength: 6,
        style: const TextStyle(fontSize: 24, letterSpacing: 8),
        inputFormatters: [FilteringTextInputFormatter.digitsOnly],
        onSubmitted: (_) => _verify(),
        decoration: InputDecoration(
          labelText: context.t('Kode verifikasi'),
          border: const OutlineInputBorder(),
          counterText: '',
        ),
      ),
      const SizedBox(height: 16),
      FilledButton(
        onPressed: _busy ? null : _verify,
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 12),
          child: Text(_busy ? context.t('Memproses...') : context.t('Verifikasi')),
        ),
      ),
      const SizedBox(height: 8),
      TextButton(
        onPressed: (_busy || _cooldown > 0) ? null : _resend,
        child: Text(
          _cooldown > 0
              ? context.t('Kirim ulang kode dalam {n} detik', {'n': _cooldown})
              : context.t('Kirim ulang kode'),
        ),
      ),
      TextButton(
        onPressed: _busy ? null : () => _backToCredentials(),
        child: Text(context.t('Kembali')),
      ),
    ];
  }
}

class _Notice extends StatelessWidget {
  const _Notice({required this.color, required this.onColor, required this.message});

  final Color color;
  final Color onColor;
  final String message;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(color: color, borderRadius: BorderRadius.circular(12)),
      child: Text(message, style: TextStyle(color: onColor)),
    );
  }
}
