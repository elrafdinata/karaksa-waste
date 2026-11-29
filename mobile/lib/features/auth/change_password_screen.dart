import 'package:flutter/material.dart';

import '../../core/api/api_exception.dart';
import '../../core/state/app_state.dart';
import '../../core/ui/error_banner.dart';
import 'auth_service.dart';

/// Ganti password. [forced] = wajib (akun diminta server mengganti password) dan tanpa tombol kembali.
class ChangePasswordScreen extends StatefulWidget {
  const ChangePasswordScreen({super.key, this.forced = false});

  final bool forced;

  @override
  State<ChangePasswordScreen> createState() => _ChangePasswordScreenState();
}

class _ChangePasswordScreenState extends State<ChangePasswordScreen> {
  final _form = GlobalKey<FormState>();
  final _current = TextEditingController();
  final _new = TextEditingController();
  final _confirm = TextEditingController();
  bool _busy = false;
  bool _hide = true;
  ApiException? _error;

  @override
  void dispose() {
    _current.dispose();
    _new.dispose();
    _confirm.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!(_form.currentState?.validate() ?? false)) {
      return;
    }
    final app = context.app;
    final messenger = ScaffoldMessenger.of(context);
    final navigator = Navigator.of(context);
    FocusScope.of(context).unfocus();
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await AuthService(app.api).changePassword(_current.text, _new.text, _confirm.text);
      messenger.showSnackBar(SnackBar(content: Text(app.t('Password berhasil diubah.'))));
      if (widget.forced) {
        app.mustChangePassword = false;
        await app.refreshProfile();
      } else if (navigator.canPop()) {
        navigator.pop();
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

  InputDecoration _decoration(String label) => InputDecoration(
        labelText: label,
        border: const OutlineInputBorder(),
        suffixIcon: IconButton(
          icon: Icon(_hide ? Icons.visibility_outlined : Icons.visibility_off_outlined),
          onPressed: () => setState(() => _hide = !_hide),
        ),
      );

  @override
  Widget build(BuildContext context) {
    final app = context.app;
    return Scaffold(
      appBar: AppBar(
        title: Text(context.t('Ganti password')),
        automaticallyImplyLeading: !widget.forced,
        actions: [
          if (widget.forced)
            TextButton(onPressed: _busy ? null : app.logout, child: Text(context.t('Keluar'))),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (widget.forced) ...[
            Text(context.t('Anda harus mengganti password sebelum memakai aplikasi.')),
            const SizedBox(height: 16),
          ],
          Form(
            key: _form,
            child: Column(
              children: [
                TextFormField(
                  controller: _current,
                  obscureText: _hide,
                  enabled: !_busy,
                  decoration: _decoration(context.t('Password saat ini')),
                  validator: (v) => (v ?? '').isEmpty ? context.t('Isi password saat ini.') : null,
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _new,
                  obscureText: _hide,
                  enabled: !_busy,
                  decoration: _decoration(context.t('Password baru')),
                  validator: (v) {
                    final s = v ?? '';
                    if (s.length < 10) {
                      return context.t('Password baru minimal 10 karakter.');
                    }
                    if (!RegExp(r'[A-Za-z]').hasMatch(s) || !RegExp(r'[0-9]').hasMatch(s)) {
                      return context.t('Password baru harus berisi huruf dan angka.');
                    }
                    return null;
                  },
                ),
                const SizedBox(height: 12),
                TextFormField(
                  controller: _confirm,
                  obscureText: _hide,
                  enabled: !_busy,
                  decoration: _decoration(context.t('Ulangi password baru')),
                  validator: (v) => v != _new.text ? context.t('Konfirmasi password tidak sama.') : null,
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          FilledButton(
            onPressed: _busy ? null : _submit,
            child: Text(_busy ? context.t('Memproses...') : context.t('Simpan password')),
          ),
          if (_error != null) ...[
            const SizedBox(height: 16),
            ErrorBanner(error: _error!),
          ],
        ],
      ),
    );
  }
}
