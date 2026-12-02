import 'package:flutter_test/flutter_test.dart';
import 'package:karaksa_waste/core/contact/app_contact.dart';
import 'package:karaksa_waste/features/web_menu/web_menu_screen.dart';

void main() {
  test('tautan telepon, email, WhatsApp dan peta dibuka di luar WebView', () {
    expect(isExternalLink(Uri.parse('tel:0812345678')), isTrue);
    expect(isExternalLink(Uri.parse('mailto:a@b.co')), isTrue);
    expect(isExternalLink(Uri.parse('https://wa.me/62812')), isTrue);
    expect(isExternalLink(Uri.parse('https://www.google.com/maps?q=1,2')), isTrue);
    expect(isExternalLink(Uri.parse('https://www.google.com/search?q=x')), isFalse);
    expect(isExternalLink(Uri.parse('https://app.karaksa30.my.id/dashboard')), isFalse);
  });

  test('jalur halaman depan/login web berarti sesi berakhir', () {
    for (final p in ['/', '', '/login', '/login/', '/logout', '/toko']) {
      expect(isWebExitPath(p), isTrue, reason: p);
    }
    for (final p in ['/dashboard', '/facilities', '/customers']) {
      expect(isWebExitPath(p), isFalse, reason: p);
    }
  });
}
