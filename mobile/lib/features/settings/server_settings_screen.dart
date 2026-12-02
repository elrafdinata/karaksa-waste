import 'package:flutter/material.dart';

import '../../core/api/api_exception.dart';
import '../../core/config/app_config.dart';
import '../../core/state/app_state.dart';
import '../../core/ui/error_banner.dart';

class ServerSettingsScreen extends StatefulWidget {
  const ServerSettingsScreen({super.key});

  @override
  State<ServerSettingsScreen> createState() => _ServerSettingsScreenState();
}

class _ServerSettingsScreenState extends State<ServerSettingsScreen> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _controller;
  bool _busy = false;
  String? _okText;
  ApiException? _error;

  @override
  void initState() {
    super.initState();
    // initState tidak boleh memakai dependOn...; cukup baca sekali tanpa berlangganan.
    _controller = TextEditingController(
      text: context.getInheritedWidgetOfExactType<AppScope>()!.notifier!.serverUrl,
    );
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  Future<void> _saveAndTest() async {
    if (!(_formKey.currentState?.validate() ?? false)) {
      return;
    }
    final app = context.app;
    final url = normalizeServerUrl(_controller.text);
    if (url == null) {
      return;
    }
    FocusScope.of(context).unfocus();
    setState(() {
      _busy = true;
      _okText = null;
      _error = null;
    });

    await app.setServerUrl(url);
    _controller.text = url;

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
        _okText = '${app.t('Alamat server tersimpan.')} ${app.t('Terhubung')} · API ${version ?? '-'} · ${watch.elapsedMilliseconds} ms';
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

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Scaffold(
      appBar: AppBar(title: Text(context.t('Pengaturan server'))),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Form(
            key: _formKey,
            child: TextFormField(
              controller: _controller,
              keyboardType: TextInputType.url,
              autocorrect: false,
              enableSuggestions: false,
              decoration: InputDecoration(
                labelText: context.t('Alamat server'),
                hintText: context.t('Contoh: https://app.karaksa30.my.id'),
                border: const OutlineInputBorder(),
              ),
              validator: (v) => normalizeServerUrl(v ?? '') == null
                  ? context.t('Alamat tidak valid. Awali dengan http:// atau https://')
                  : null,
            ),
          ),
          const SizedBox(height: 12),
          FilledButton(
            onPressed: _busy ? null : _saveAndTest,
            child: Text(_busy ? context.t('Mengecek...') : context.t('Simpan & uji koneksi')),
          ),
          const SizedBox(height: 8),
          OutlinedButton.icon(
            onPressed: _busy ? null : () => _controller.text = AppConfig.defaultServerUrl,
            icon: const Icon(Icons.public),
            label: Text(context.t('Pakai server resmi')),
          ),
          const SizedBox(height: 16),
          if (_okText != null)
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: scheme.primaryContainer,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Text(_okText!, style: TextStyle(color: scheme.onPrimaryContainer)),
            ),
          if (_error != null) ErrorBanner(error: _error!),
          const SizedBox(height: 16),
          Text(
            context.t(
              'Untuk memakai server di laptop sendiri, pakai alamat IP laptop di jaringan Wi-Fi (cek dengan ipconfig), bukan karaksa-waste.test atau 127.0.0.1.',
            ),
            style: Theme.of(context).textTheme.bodySmall,
          ),
        ],
      ),
    );
  }
}
