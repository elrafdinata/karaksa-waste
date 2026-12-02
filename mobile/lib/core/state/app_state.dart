import 'package:flutter/material.dart';
import 'package:webview_flutter/webview_flutter.dart';

import '../../features/auth/auth_service.dart';
import '../api/api_client.dart';
import '../api/api_exception.dart';
import '../config/app_config.dart';
import '../i18n/en.dart';
import '../models/user_profile.dart';
import '../storage/settings_store.dart';
import '../storage/token_store.dart';

enum SessionStatus { loading, signedOut, signedIn }

/// Keadaan global aplikasi: pengaturan, bahasa, tema, dan sesi.
class AppState extends ChangeNotifier {
  AppState({required this.settings, required this.tokens}) {
    api = ApiClient(
      baseUrl: () => serverUrl,
      token: () => _token,
      locale: () => languageCode,
      onUnauthorized: handleUnauthorized,
    );
  }

  final SettingsStore settings;
  final TokenStore tokens;
  late final ApiClient api;

  String serverUrl = AppConfig.defaultServerUrl;
  ThemeMode themeMode = ThemeMode.system;
  String languageCode = 'id';
  SessionStatus status = SessionStatus.loading;
  String? sessionNotice;
  String? _token;

  /// Profil pengguna dari /me (null sampai berhasil dimuat).
  UserProfile? profile;

  /// true bila server meminta ganti password sebelum API lain boleh dipakai.
  bool mustChangePassword = false;

  /// Jumlah notifikasi belum dibaca (lonceng di beranda).
  int unreadNotifications = 0;

  bool get isSignedIn => status == SessionStatus.signedIn;

  void setUnread(int n) {
    final v = n < 0 ? 0 : n;
    if (v != unreadNotifications) {
      unreadNotifications = v;
      notifyListeners();
    }
  }

  Future<void> init() async {
    final s = await settings.load();
    serverUrl = s.serverUrl ?? AppConfig.defaultServerUrl;
    themeMode = s.themeMode;
    languageCode = s.languageCode;
    _token = await tokens.read();
    status = _token == null ? SessionStatus.signedOut : SessionStatus.signedIn;
    notifyListeners();
  }

  /// Terjemahan: kunci = teks Indonesia. Teks tanpa terjemahan tampil apa adanya.
  String t(String id, [Map<String, Object> params = const {}]) {
    var out = languageCode == 'en' ? (enStrings[id] ?? id) : id;
    params.forEach((key, value) {
      out = out.replaceAll('{$key}', value.toString());
    });
    return out;
  }

  Future<void> setServerUrl(String url) async {
    final changed = url != serverUrl;
    serverUrl = url;
    if (changed && _token != null) {
      // Token milik server lama tidak berlaku di server baru.
      await signOut();
    } else {
      notifyListeners();
    }
    await settings.saveServerUrl(url);
  }

  Future<void> setThemeMode(ThemeMode mode) async {
    themeMode = mode;
    notifyListeners();
    await settings.saveThemeMode(mode);
  }

  Future<void> setLanguage(String code) async {
    languageCode = code == 'en' ? 'en' : 'id';
    notifyListeners();
    await settings.saveLanguage(languageCode);
  }

  Future<void> signIn(String token) async {
    _token = token;
    profile = null;
    mustChangePassword = false;
    await tokens.write(token);
    status = SessionStatus.signedIn;
    sessionNotice = null;
    notifyListeners();
  }

  Future<void> signOut({String? notice}) async {
    _token = null;
    profile = null;
    mustChangePassword = false;
    unreadNotifications = 0;
    await tokens.clear();
    await _clearWebSession();
    status = SessionStatus.signedOut;
    sessionNotice = notice;
    notifyListeners();
  }

  /// Menghapus sesi web (cookie) di dalam aplikasi agar tidak tertinggal di HP bersama.
  Future<void> _clearWebSession() async {
    try {
      await WebViewCookieManager().clearCookies();
    } catch (_) {
      // Tanpa dukungan WebView (mis. saat tes) keluar tetap berjalan.
    }
  }

  /// Keluar atas permintaan pengguna: cabut token di server (bila bisa), lalu hapus lokal.
  Future<void> logout() async {
    try {
      await AuthService(api).logout();
    } on ApiException catch (_) {
      // Tanpa jaringan pun sesi lokal tetap dihapus.
    }
    await signOut();
  }

  /// Memuat profil dari /me. Melempar [ApiException] kecuali untuk kasus wajib ganti password.
  Future<void> refreshProfile() async {
    try {
      profile = await AuthService(api).me();
      mustChangePassword = profile!.mustChangePassword;
      notifyListeners();
    } on ApiException catch (e) {
      if (e.kind == ApiErrorKind.passwordChangeRequired) {
        markPasswordChangeRequired();
        return;
      }
      rethrow;
    }
  }

  void markPasswordChangeRequired() {
    if (mustChangePassword) {
      return;
    }
    mustChangePassword = true;
    notifyListeners();
  }

  /// Dipanggil klien API saat server menolak token (kedaluwarsa, dicabut, akun nonaktif).
  void handleUnauthorized() {
    if (status != SessionStatus.signedIn) {
      return;
    }
    signOut(notice: 'Sesi Anda telah berakhir. Silakan masuk kembali.');
  }
}

class AppScope extends InheritedNotifier<AppState> {
  const AppScope({super.key, required AppState state, required super.child}) : super(notifier: state);

  static AppState of(BuildContext context) {
    final scope = context.dependOnInheritedWidgetOfExactType<AppScope>();
    assert(scope != null, 'AppScope tidak ditemukan di atas widget ini');
    return scope!.notifier!;
  }
}

extension AppContext on BuildContext {
  AppState get app => AppScope.of(this);
  String t(String id, [Map<String, Object> params = const {}]) => AppScope.of(this).t(id, params);
}
