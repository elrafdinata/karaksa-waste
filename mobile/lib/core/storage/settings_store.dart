import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';

class StoredSettings {
  const StoredSettings({this.serverUrl, this.themeMode = ThemeMode.system, this.languageCode = 'id'});

  final String? serverUrl;
  final ThemeMode themeMode;
  final String languageCode;
}

/// Pengaturan non-rahasia (alamat server, tema, bahasa).
class SettingsStore {
  static const _kUrl = 'server_url';
  static const _kTheme = 'theme_mode';
  static const _kLang = 'language';

  Future<StoredSettings> load() async {
    try {
      final p = await SharedPreferences.getInstance();
      final theme = p.getString(_kTheme);
      return StoredSettings(
        serverUrl: p.getString(_kUrl),
        themeMode: ThemeMode.values.firstWhere((m) => m.name == theme, orElse: () => ThemeMode.system),
        languageCode: p.getString(_kLang) == 'en' ? 'en' : 'id',
      );
    } catch (_) {
      return const StoredSettings();
    }
  }

  Future<void> saveServerUrl(String url) => _save(_kUrl, url);
  Future<void> saveThemeMode(ThemeMode mode) => _save(_kTheme, mode.name);
  Future<void> saveLanguage(String code) => _save(_kLang, code);

  Future<void> _save(String key, String value) async {
    try {
      final p = await SharedPreferences.getInstance();
      await p.setString(key, value);
    } catch (_) {
      // Gagal menyimpan preferensi tidak boleh menghentikan aplikasi.
    }
  }
}
