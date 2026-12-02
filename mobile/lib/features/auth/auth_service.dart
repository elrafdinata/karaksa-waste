import '../../core/api/api_client.dart';
import '../../core/api/api_exception.dart';
import '../../core/models/user_profile.dart';

class LoginResult {
  const LoginResult({required this.twoFactor, required this.token, this.email});

  /// true bila [token] hanya token sementara untuk verifikasi kode 2FA.
  final bool twoFactor;
  final String token;
  final String? email;
}

/// Pemanggilan endpoint auth API v1.
class AuthService {
  AuthService(this._api);

  final ApiClient _api;

  static const deviceName = 'Aplikasi Android KARAKSA WASTE';

  Future<LoginResult> login(String login, String password) async {
    final res = await _api.post(
      '/auth/login',
      authenticated: false,
      body: {'login': login, 'password': password, 'device_name': deviceName},
    );
    final d = res.data;
    if (d is! Map || d['token'] == null) {
      throw ApiException(ApiErrorKind.badResponse, 'Respons server tidak dikenali.');
    }
    return LoginResult(
      twoFactor: d['two_factor_required'] == true,
      token: d['token'].toString(),
      email: d['email']?.toString(),
    );
  }

  Future<String> verifyTwoFactor(String tempToken, String code) async {
    final res = await _api.post(
      '/auth/two-factor',
      token: tempToken,
      expireSession: false,
      body: {'code': code},
    );
    final d = res.data;
    if (d is! Map || d['token'] == null) {
      throw ApiException(ApiErrorKind.badResponse, 'Respons server tidak dikenali.');
    }
    return d['token'].toString();
  }

  Future<void> resendTwoFactor(String tempToken) async {
    await _api.post('/auth/two-factor/resend', token: tempToken, expireSession: false);
  }

  /// Minta kode reset ke email (jawaban server sengaja sama untuk email terdaftar maupun tidak).
  Future<void> forgotPassword(String email) async {
    await _api.post('/auth/forgot', authenticated: false, expireSession: false, body: {'email': email});
  }

  /// Menukar kode 6 digit dengan token reset.
  Future<String> verifyResetCode(String email, String code) async {
    final res = await _api.post('/auth/forgot/verify',
        authenticated: false, expireSession: false, body: {'email': email, 'code': code});
    final d = res.data;
    if (d is! Map || d['reset_token'] == null) {
      throw ApiException(ApiErrorKind.badResponse, 'Respons server tidak dikenali.');
    }
    return d['reset_token'].toString();
  }

  Future<void> resetPassword(String email, String resetToken, String password, String confirmation) async {
    await _api.post('/auth/forgot/reset', authenticated: false, expireSession: false, body: {
      'email': email,
      'reset_token': resetToken,
      'password': password,
      'password_confirmation': confirmation,
    });
  }

  Future<UserProfile> me() async {
    final res = await _api.get('/me');
    final d = res.data;
    if (d is! Map) {
      throw ApiException(ApiErrorKind.badResponse, 'Respons server tidak dikenali.');
    }
    return UserProfile.fromJson(Map<String, dynamic>.from(d));
  }

  Future<void> changePassword(String current, String password, String confirmation) async {
    await _api.put('/auth/password', body: {
      'current_password': current,
      'password': password,
      'password_confirmation': confirmation,
    });
  }

  Future<void> logout() async {
    await _api.post('/auth/logout', expireSession: false);
  }
}
