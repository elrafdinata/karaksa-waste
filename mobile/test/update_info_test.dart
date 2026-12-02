import 'package:flutter_test/flutter_test.dart';
import 'package:karaksa_waste/core/update/update_info.dart';

void main() {
  const server = 'https://app.karaksa30.my.id';

  test('tanpa rilis (build 0) atau data aneh tidak menghasilkan pembaruan', () {
    expect(AppUpdateInfo.fromJson({'build': 0}, serverUrl: server), isNull);
    expect(AppUpdateInfo.fromJson(null, serverUrl: server), isNull);
    expect(AppUpdateInfo.fromJson('x', serverUrl: server), isNull);
    expect(AppUpdateInfo.fromJson({'build': 3}, serverUrl: 'bukan-alamat'), isNull);
  });

  test('perbandingan versi terbaru dan wajib', () {
    final info = AppUpdateInfo.fromJson(
      {'version': '1.2.0', 'build': 5, 'min_build': 4, 'url': 'https://app.karaksa30.my.id/unduh/karaksa-waste.apk'},
      serverUrl: server,
    )!;
    expect(info.isNewerThan(4), isTrue);
    expect(info.isNewerThan(5), isFalse);
    expect(info.isRequiredFor(3), isTrue);
    expect(info.isRequiredFor(4), isFalse);
    expect(info.version, '1.2.0');
  });

  test('min_build tidak boleh melebihi build', () {
    final info = AppUpdateInfo.fromJson({'build': 3, 'min_build': 9}, serverUrl: server)!;
    expect(info.minBuild, 3);
  });

  test('alamat unduhan dari host lain diganti alamat baku di server sendiri', () {
    final info = AppUpdateInfo.fromJson(
      {'build': 3, 'url': 'https://jahat.example/virus.apk'},
      serverUrl: server,
    )!;
    expect(info.url.toString(), 'https://app.karaksa30.my.id/unduh/karaksa-waste.apk');
  });

  test('angka berupa teks tetap terbaca', () {
    final info = AppUpdateInfo.fromJson({'build': '7', 'min_build': '2'}, serverUrl: server)!;
    expect(info.build, 7);
    expect(info.minBuild, 2);
  });
}
