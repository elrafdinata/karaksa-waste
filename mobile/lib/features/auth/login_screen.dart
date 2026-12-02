import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../core/api/api_exception.dart';
import '../../core/config/app_config.dart';
import '../../core/state/app_state.dart';
import '../../core/ui/error_banner.dart';
import '../../core/ui/kw_art.dart';
import '../../core/ui/theme.dart';
import '../settings/server_settings_screen.dart';
import '../../core/contact/app_contact.dart';
import 'auth_service.dart';
import 'forgot_password_screen.dart';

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

  Future<void> _openForgot() async {
    final done = await Navigator.of(context).push<bool>(
      MaterialPageRoute<bool>(builder: (_) => ForgotPasswordScreen(initialEmail: _login.text.trim())),
    );
    if (done == true && mounted) {
      setState(() {
        _error = null;
        _password.clear();
        _info = 'Password berhasil diubah. Silakan masuk dengan password baru.';
      });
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

    // Layar masuk selalu tampil gelap-hijau (merek), apa pun tema sistem.
    return Theme(
      data: buildTheme(Brightness.dark),
      child: Scaffold(
        backgroundColor: kwBg1,
        body: KwBackdrop(
          child: SafeArea(
            child: Column(
              children: [
                Padding(
                  padding: const EdgeInsets.fromLTRB(12, 4, 12, 0),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.end,
                    children: [
                      _TopChip(
                        label: app.languageCode == 'id' ? 'EN' : 'ID',
                        onTap: () => app.setLanguage(app.languageCode == 'id' ? 'en' : 'id'),
                      ),
                      const SizedBox(width: 6),
                      IconButton(
                        tooltip: context.t('Pengaturan server'),
                        icon: const Icon(Icons.dns_outlined, color: kwInk),
                        onPressed: () => Navigator.of(context).push(
                          MaterialPageRoute<void>(builder: (_) => const ServerSettingsScreen()),
                        ),
                      ),
                    ],
                  ),
                ),
                Expanded(
                  child: Center(
                    child: SingleChildScrollView(
                      keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
                      padding: const EdgeInsets.symmetric(horizontal: 22, vertical: 8),
                      child: ConstrainedBox(
                        constraints: const BoxConstraints(maxWidth: 430),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            Center(child: KwEarth(size: _inCodeStage ? 120 : 168)),
                            const SizedBox(height: 6),
                            KwReveal(
                              delay: const Duration(milliseconds: 450),
                              child: const Text(
                                AppConfig.appName,
                                textAlign: TextAlign.center,
                                style: TextStyle(
                                  fontFamily: kwSerif,
                                  fontSize: 26,
                                  fontWeight: FontWeight.w700,
                                  color: kwInk,
                                  letterSpacing: 1.4,
                                ),
                              ),
                            ),
                            const SizedBox(height: 4),
                            KwReveal(
                              delay: const Duration(milliseconds: 700),
                              child: Text(
                                'KKN UNTARA \u00b7 ${context.t('Kelompok 30')} \u00b7 2026',
                                textAlign: TextAlign.center,
                                style: const TextStyle(color: kwMuted, fontSize: 12.5, letterSpacing: 0.4),
                              ),
                            ),
                            const SizedBox(height: 18),
                            if (app.sessionNotice != null && !_inCodeStage) ...[
                              _Notice(icon: Icons.info_outline, message: context.t(app.sessionNotice!)),
                              const SizedBox(height: 14),
                            ],
                            KwReveal(
                              delay: const Duration(milliseconds: 950),
                              child: KwGlass(
                                child: AnimatedSize(
                                  duration: const Duration(milliseconds: 350),
                                  curve: Curves.easeOutCubic,
                                  alignment: Alignment.topCenter,
                                  child: AnimatedSwitcher(
                                    duration: const Duration(milliseconds: 380),
                                    switchInCurve: Curves.easeOutCubic,
                                    transitionBuilder: (child, animation) => FadeTransition(
                                      opacity: animation,
                                      child: SlideTransition(
                                        position: Tween<Offset>(begin: const Offset(0.08, 0), end: Offset.zero).animate(animation),
                                        child: child,
                                      ),
                                    ),
                                    child: Column(
                                      key: ValueKey<bool>(_inCodeStage),
                                      crossAxisAlignment: CrossAxisAlignment.stretch,
                                      children: _inCodeStage ? _codeStage(context) : _credentialStage(context),
                                    ),
                                  ),
                                ),
                              ),
                            ),
                            if (_error != null) ...[
                              const SizedBox(height: 14),
                              ErrorBanner(error: _error!),
                            ],
                            if (_info != null) ...[
                              const SizedBox(height: 14),
                              _Notice(icon: Icons.mark_email_read_outlined, message: context.t(_info!)),
                            ],
                            if (kContactPhone.isNotEmpty) ...[
                              const SizedBox(height: 8),
                              TextButton.icon(
                                onPressed: () => callOffice(context),
                                icon: const Icon(Icons.call_outlined, size: 18, color: kwMuted),
                                label: Text(context.t('Hubungi pengurus'), style: const TextStyle(color: kwMuted)),
                              ),
                            ],
                            const SizedBox(height: 16),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  List<Widget> _credentialStage(BuildContext context) {
    return [
      Text(
        context.t('Selamat datang'),
        style: const TextStyle(fontFamily: kwSerif, fontSize: 24, fontWeight: FontWeight.w700, color: kwInk),
      ),
      const SizedBox(height: 4),
      Text(
        context.t('Masuk untuk mengelola operasional Bank Sampah, Maggot, dan Lele Kelurahan Kadu Agung.'),
        style: const TextStyle(color: kwMuted, height: 1.4, fontSize: 13.5),
      ),
      const SizedBox(height: 18),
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
      KwPrimaryButton(
        label: context.t('Masuk'),
        busy: _busy,
        onPressed: _busy ? null : _submitCredentials,
      ),
      const SizedBox(height: 4),
      TextButton(
        onPressed: _busy ? null : _openForgot,
        child: Text(context.t('Lupa password?'), style: const TextStyle(color: kwAccent, fontWeight: FontWeight.w600)),
      ),
    ];
  }

  List<Widget> _codeStage(BuildContext context) {
    return [
      Center(
        child: Container(
          width: 52,
          height: 52,
          decoration: BoxDecoration(
            shape: BoxShape.circle,
            color: Colors.white.withValues(alpha: 0.08),
            border: Border.all(color: Colors.white.withValues(alpha: 0.18)),
          ),
          child: const Icon(Icons.shield_outlined, color: kwAccent),
        ),
      ),
      const SizedBox(height: 12),
      Text(
        context.t('Verifikasi dua langkah'),
        textAlign: TextAlign.center,
        style: const TextStyle(fontFamily: kwSerif, fontSize: 22, fontWeight: FontWeight.w700, color: kwInk),
      ),
      const SizedBox(height: 6),
      Text(
        context.t('Kode 6 digit dikirim ke {email}. Kode berlaku 10 menit.', {'email': _maskedEmail ?? '-'}),
        textAlign: TextAlign.center,
        style: const TextStyle(color: kwMuted, height: 1.4, fontSize: 13.5),
      ),
      const SizedBox(height: 18),
      _CodeBoxes(controller: _code, enabled: !_busy, onComplete: _verify),
      const SizedBox(height: 18),
      KwPrimaryButton(
        label: context.t('Verifikasi'),
        busy: _busy,
        onPressed: _busy ? null : _verify,
      ),
      const SizedBox(height: 6),
      TextButton(
        onPressed: (_busy || _cooldown > 0) ? null : _resend,
        child: Text(
          _cooldown > 0
              ? context.t('Kirim ulang kode dalam {n} detik', {'n': _cooldown})
              : context.t('Kirim ulang kode'),
          style: TextStyle(color: (_busy || _cooldown > 0) ? kwMuted : kwAccent),
        ),
      ),
      TextButton(
        onPressed: _busy ? null : () => _backToCredentials(),
        child: Text(context.t('Kembali'), style: const TextStyle(color: kwMuted)),
      ),
    ];
  }
}

class _TopChip extends StatelessWidget {
  const _TopChip({required this.label, required this.onTap});

  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: Colors.white.withValues(alpha: 0.08),
      shape: StadiumBorder(side: BorderSide(color: Colors.white.withValues(alpha: 0.18))),
      child: InkWell(
        customBorder: const StadiumBorder(),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
          child: Text(label, style: const TextStyle(color: kwInk, fontWeight: FontWeight.w600, letterSpacing: 0.6)),
        ),
      ),
    );
  }
}

/// Enam kotak kode: satu isian tak terlihat menampung ketikan, kotak hanya menampilkannya.
class _CodeBoxes extends StatefulWidget {
  const _CodeBoxes({required this.controller, required this.enabled, required this.onComplete});

  final TextEditingController controller;
  final bool enabled;
  final VoidCallback onComplete;

  @override
  State<_CodeBoxes> createState() => _CodeBoxesState();
}

class _CodeBoxesState extends State<_CodeBoxes> {
  final _focus = FocusNode();

  @override
  void initState() {
    super.initState();
    widget.controller.addListener(_changed);
    _focus.addListener(_changed);
  }

  @override
  void dispose() {
    widget.controller.removeListener(_changed);
    _focus.dispose();
    super.dispose();
  }

  void _changed() {
    if (mounted) {
      setState(() {});
    }
  }

  @override
  Widget build(BuildContext context) {
    final value = widget.controller.text;
    return GestureDetector(
      behavior: HitTestBehavior.opaque,
      onTap: () => _focus.requestFocus(),
      child: Stack(
        alignment: Alignment.center,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: List.generate(6, (i) {
              final filled = i < value.length;
              final active = widget.enabled && _focus.hasFocus && i == value.length.clamp(0, 5);
              return AnimatedContainer(
                duration: const Duration(milliseconds: 160),
                width: 44,
                height: 56,
                alignment: Alignment.center,
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(14),
                  color: Colors.white.withValues(alpha: filled ? 0.14 : 0.07),
                  border: Border.all(
                    color: active ? kwAccent : Colors.white.withValues(alpha: filled ? 0.3 : 0.16),
                    width: active ? 2 : 1.2,
                  ),
                ),
                child: Text(
                  filled ? value[i] : '',
                  style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w700, color: kwInk),
                ),
              );
            }),
          ),
          Positioned.fill(
            child: Opacity(
              opacity: 0,
              child: TextField(
                controller: widget.controller,
                focusNode: _focus,
                enabled: widget.enabled,
                autofocus: true,
                keyboardType: TextInputType.number,
                maxLength: 6,
                showCursor: false,
                enableInteractiveSelection: false,
                inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                onChanged: (v) {
                  if (v.length == 6) {
                    widget.onComplete();
                  }
                },
                decoration: const InputDecoration(counterText: '', border: InputBorder.none, filled: false),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _Notice extends StatelessWidget {
  const _Notice({required this.icon, required this.message});

  final IconData icon;
  final String message;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.10),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.white.withValues(alpha: 0.16)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 20, color: kwAccent),
          const SizedBox(width: 10),
          Expanded(child: Text(message, style: const TextStyle(color: kwInk, height: 1.35))),
        ],
      ),
    );
  }
}
