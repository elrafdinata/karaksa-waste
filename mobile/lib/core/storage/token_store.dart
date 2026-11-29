import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Token sesi disimpan di penyimpanan aman Android (Keystore), bukan di preferensi biasa.
class TokenStore {
  TokenStore([FlutterSecureStorage? storage]) : _storage = storage ?? const FlutterSecureStorage();

  static const _key = 'auth_token';
  final FlutterSecureStorage _storage;

  Future<String?> read() async {
    try {
      return await _storage.read(key: _key);
    } catch (_) {
      return null;
    }
  }

  Future<void> write(String token) async {
    await _storage.write(key: _key, value: token);
  }

  Future<void> clear() async {
    try {
      await _storage.delete(key: _key);
    } catch (_) {
      // Tidak ada yang perlu dihapus atau penyimpanan rusak; abaikan.
    }
  }
}
