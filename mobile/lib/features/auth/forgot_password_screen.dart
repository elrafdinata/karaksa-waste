import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../core/api/api_exception.dart';
import '../../core/state/app_state.dart';
import '../../core/ui/error_banner.dart';
import '../../core/ui/kw_art.dart';
import '../../core/ui/theme.dart';
import 'auth_service.dart';

enum _Step { email, code, password }

/// Lupa password: (1) isi email, (2) isi kode 6 digit dari email, (3) buat password baru.
/// Selesai => kembali ke layar masuk dengan hasil true.
class ForgotPasswordScreen extends StatefulWidget {
  const ForgotPasswordScreen({super.key, this.initialEmail = ''});

  final String initialEmail;

  @override
  State<ForgotPasswordScreen> createState() => _ForgotPasswordScreenState();
}

class _ForgotPasswordScreenState extends State<ForgotPasswordScreen> {
  static const _resendSeconds = 60;

  final _emailForm = GlobalKey<FormState>();
  final _passForm = GlobalKey<FormState>();
  late final TextEditingController _email = TextEditingController(
    text: widget.initialEmail.contains('@') ? widget.initialEmail : '',
  );
  final _code = TextEditingController();
  final _pass = TextEditingController();
  final _pass2 = TextEditingController();

  _Step _step = _Step.email;
  bool _busy = false;
  bool _hide = true;
  ApiException? _error;
  String? _info;
  String? _resetToken;
  int _cooldown = 0;
  Timer? _timer;

  @override
  void dispose() {
    _timer?.cancel();
    _email.dispose();
    _code.dispose();
    _pass.dispose();
    _pass2.dispose();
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
      setState(() => _cooldown--);
      if (_cooldown <= 0) {
        t.cancel();
      }
    });
  }

  Future<void> _run(Future<void> Function() action) async {
    FocusScope.of(context).unfocus();
    setState(() {
      _busy = true;
      _error = null;
      _info = null;
    });
    try {
      await action();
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

  Future<void> _sendCode({bool resend = false}) async {
    if (!resend && !(_emailForm.currentState?.validate() ?? false)) {
      return;
    }
    final api = context.app.api;
    await _run(() async {
      await AuthService(api).forgotPassword(_email.text.trim());
      if (!mounted) {
        return;
      }
      setState(() {
        _step = _Step.code;
        _code.clear();
        if (resend) {
          _info = 'Kode baru sudah dikirim.';
        }
      });
      _startCooldown();
    });
  }

  Future<void> _verify() async {
    final code = _code.text.trim();
    if (code.length != 6) {
      setState(() => _error = ApiException(ApiErrorKind.validation, 'Kode harus 6 digit.'));
      return;
    }
    final api = context.app.api;
    await _run(() async {
      final token = await AuthService(api).verifyResetCode(_email.text.trim(), code);
      if (!mounted) {
        return;
      }
      _timer?.cancel();
      setState(() {
        _resetToken = token;
        _step = _Step.password;
      });
    });
  }

  Future<void> _savePassword() async {
    if (!(_passForm.currentState?.validate() ?? false)) {
      return;
    }
    final api = context.app.api;
    await _run(() async {
      await AuthService(api).resetPassword(_email.text.trim(), _resetToken!, _pass.text, _pass2.text);
      if (mounted) {
        Navigator.of(context).pop(true);
      }
    });
  }

  void _back() {
    if (_step == _Step.email) {
      Navigator.of(context).pop();
      return;
    }
    setState(() {
      _error = null;
      _info = null;
      _step = _step == _Step.password ? _Step.code : _Step.email;
      if (_step == _Step.email) {
        _timer?.cancel();
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    return Theme(
      data: buildTheme(Brightness.dark),
      child: PopScope(
        canPop: _step == _Step.email,
        onPopInvokedWithResult: (didPop, _) {
          if (!didPop) {
            _back();
          }
        },
        child: Scaffold(
          backgroundColor: kwBg1,
          body: KwBackdrop(
            child: SafeArea(
              child: Column(
                children: [
                  Align(
                    alignment: Alignment.centerLeft,
                    child: Padding(
                      padding: const EdgeInsets.fromLTRB(4, 4, 12, 0),
                      child: IconButton(
                        tooltip: context.t('Kembali'),
                        icon: const Icon(Icons.arrow_back, color: kwInk),
                        onPressed: _busy ? null : _back,
                      ),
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
                              KwGlass(
                                child: AnimatedSwitcher(
                                  duration: const Duration(milliseconds: 280),
                                  child: Column(
                                    key: ValueKey<_Step>(_step),
                                    crossAxisAlignment: CrossAxisAlignment.stretch,
                                    children: switch (_step) {
                                      _Step.email => _emailStep(context),
                                      _Step.code => _codeStep(context),
                                      _Step.password => _passwordStep(context),
                                    },
                                  ),
                                ),
                              ),
                              if (_error != null) ...[
                                const SizedBox(height: 14),
                                ErrorBanner(error: _error!),
                              ],
                              if (_info != null) ...[
                                const SizedBox(height: 14),
                                Text(context.t(_info!), textAlign: TextAlign.center, style: const TextStyle(color: kwAccent)),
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
      ),
    );
  }

  Widget _icon(IconData icon) => Center(
        child: Container(
          width: 52,
          height: 52,
          decoration: BoxDecoration(
            shape: BoxShape.circle,
            color: Colors.white.withValues(alpha: 0.08),
            border: Border.all(color: Colors.white.withValues(alpha: 0.18)),
          ),
          child: Icon(icon, color: kwAccent),
        ),
      );

  Widget _title(String t) => Text(
        context.t(t),
        textAlign: TextAlign.center,
        style: const TextStyle(fontFamily: kwSerif, fontSize: 22, fontWeight: FontWeight.w700, color: kwInk),
      );

  Widget _sub(String t) => Text(
        t,
        textAlign: TextAlign.center,
        style: const TextStyle(color: kwMuted, height: 1.4, fontSize: 13.5),
      );

  List<Widget> _emailStep(BuildContext context) {
    return [
      _icon(Icons.lock_reset),
      const SizedBox(height: 12),
      _title('Lupa password'),
      const SizedBox(height: 6),
      _sub(context.t('Masukkan email akun Anda. Kami kirim kode 6 digit untuk membuat password baru.')),
      const SizedBox(height: 18),
      Form(
        key: _emailForm,
        child: TextFormField(
          controller: _email,
          enabled: !_busy,
          keyboardType: TextInputType.emailAddress,
          textInputAction: TextInputAction.done,
          autocorrect: false,
          enableSuggestions: false,
          onFieldSubmitted: (_) => _sendCode(),
          decoration: InputDecoration(labelText: context.t('Email'), prefixIcon: const Icon(Icons.mail_outline)),
          validator: (v) {
            final s = (v ?? '').trim();
            return RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(s) ? null : context.t('Isi email yang valid.');
          },
        ),
      ),
      const SizedBox(height: 18),
      KwPrimaryButton(label: context.t('Kirim kode'), busy: _busy, onPressed: _busy ? null : _sendCode),
    ];
  }

  List<Widget> _codeStep(BuildContext context) {
    return [
      _icon(Icons.mark_email_read_outlined),
      const SizedBox(height: 12),
      _title('Masukkan kode'),
      const SizedBox(height: 6),
      _sub(context.t('Jika email terdaftar, kode 6 digit dikirim ke {email}. Berlaku 10 menit.', {'email': _email.text.trim()})),
      const SizedBox(height: 18),
      TextField(
        controller: _code,
        enabled: !_busy,
        autofocus: true,
        keyboardType: TextInputType.number,
        textAlign: TextAlign.center,
        maxLength: 6,
        inputFormatters: [FilteringTextInputFormatter.digitsOnly],
        style: const TextStyle(fontSize: 28, fontWeight: FontWeight.w700, letterSpacing: 10, color: kwInk),
        decoration: const InputDecoration(counterText: '', hintText: '------'),
        onChanged: (v) {
          if (v.length == 6) {
            _verify();
          }
        },
      ),
      const SizedBox(height: 18),
      KwPrimaryButton(label: context.t('Verifikasi'), busy: _busy, onPressed: _busy ? null : _verify),
      const SizedBox(height: 6),
      TextButton(
        onPressed: (_busy || _cooldown > 0) ? null : () => _sendCode(resend: true),
        child: Text(
          _cooldown > 0 ? context.t('Kirim ulang kode dalam {n} detik', {'n': _cooldown}) : context.t('Kirim ulang kode'),
          style: TextStyle(color: (_busy || _cooldown > 0) ? kwMuted : kwAccent),
        ),
      ),
    ];
  }

  List<Widget> _passwordStep(BuildContext context) {
    return [
      _icon(Icons.password),
      const SizedBox(height: 12),
      _title('Password baru'),
      const SizedBox(height: 6),
      _sub(context.t('Minimal 10 karakter, mengandung huruf dan angka.')),
      const SizedBox(height: 18),
      Form(
        key: _passForm,
        child: Column(
          children: [
            TextFormField(
              controller: _pass,
              enabled: !_busy,
              obscureText: _hide,
              textInputAction: TextInputAction.next,
              decoration: InputDecoration(
                labelText: context.t('Password baru'),
                prefixIcon: const Icon(Icons.lock_outline),
                suffixIcon: IconButton(
                  icon: Icon(_hide ? Icons.visibility_outlined : Icons.visibility_off_outlined),
                  onPressed: () => setState(() => _hide = !_hide),
                ),
              ),
              validator: (v) {
                final s = v ?? '';
                if (s.length < 10) {
                  return context.t('Password minimal 10 karakter.');
                }
                if (!RegExp(r'[A-Za-z]').hasMatch(s) || !RegExp(r'\d').hasMatch(s)) {
                  return context.t('Password harus mengandung huruf dan angka.');
                }
                return null;
              },
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _pass2,
              enabled: !_busy,
              obscureText: _hide,
              textInputAction: TextInputAction.done,
              onFieldSubmitted: (_) => _savePassword(),
              decoration: InputDecoration(
                labelText: context.t('Ulangi password baru'),
                prefixIcon: const Icon(Icons.lock_outline),
              ),
              validator: (v) => v == _pass.text ? null : context.t('Konfirmasi password tidak sama.'),
            ),
          ],
        ),
      ),
      const SizedBox(height: 18),
      KwPrimaryButton(label: context.t('Simpan password'), busy: _busy, onPressed: _busy ? null : _savePassword),
    ];
  }
}
