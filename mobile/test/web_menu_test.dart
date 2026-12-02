import 'package:flutter_test/flutter_test.dart';
import 'package:karaksa_waste/features/menu/nav_items.dart';
import 'package:karaksa_waste/features/web_menu/web_menu_screen.dart';

void main() {
  test('alamat halaman dibentuk dari alamat server dan jalur menu', () {
    expect(webMenuUri('http://10.187.77.218:8000', '/keuangan')?.toString(), 'http://10.187.77.218:8000/keuangan');
    expect(webMenuUri('https://karaksa.contoh.id/', '/arsip')?.toString(), 'https://karaksa.contoh.id/arsip');
    expect(webMenuUri('http://10.0.0.5:8000')?.toString(), 'http://10.0.0.5:8000/dashboard');
  });

  test('alamat tidak sah ditolak', () {
    expect(webMenuUri(''), isNull);
    expect(webMenuUri('ftp://contoh.id'), isNull);
    expect(webMenuUri('bukan alamat'), isNull);
  });

  test('alamat tiket masuk otomatis selalu di server yang sama', () {
    final u = webTicketUri('http://10.187.77.218:8000', '/app-login?ticket=abc&next=%2Fkeuangan');
    expect(u?.toString(), 'http://10.187.77.218:8000/app-login?ticket=abc&next=%2Fkeuangan');
    expect(webTicketUri('http://10.187.77.218:8000', 'http://jahat.example/app-login?ticket=abc'), isNull);
    expect(webTicketUri('http://10.187.77.218:8000', '//jahat.example/x'), isNull);
  });

  test('hanya server yang sama yang dibuka di dalam aplikasi', () {
    final base = Uri.parse('http://10.187.77.218:8000/dashboard');
    expect(isSameServer(base, Uri.parse('http://10.187.77.218:8000/bank/deposits')), isTrue);
    expect(isSameServer(base, Uri.parse('http://contoh.com/')), isFalse);
    expect(isSameServer(base, Uri.parse('http://10.187.77.218:9000/')), isFalse);
  });

  test('menu sidebar sama dengan web: 20 butir, jalur unik, izin berakhiran .view', () {
    final items = navGroups.expand((g) => g.items).toList();
    expect(items.length, 20);
    expect(items.map((i) => i.path).toSet().length, 20);
    expect(items.every((i) => i.path.startsWith('/') && i.permission.endsWith('.view')), isTrue);
    expect(navGroups.map((g) => g.label), ['Operasional', 'Keuangan dan aset', 'Layanan', 'Sistem']);
  });
}
