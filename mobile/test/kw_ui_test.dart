import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:karaksa_waste/app.dart';
import 'package:karaksa_waste/core/state/app_state.dart';
import 'package:karaksa_waste/core/storage/settings_store.dart';
import 'package:karaksa_waste/core/storage/token_store.dart';
import 'package:karaksa_waste/core/ui/kw_art.dart';

void main() {
  testWidgets('latar dan ilustrasi bumi tergambar tanpa galat', (tester) async {
    await tester.pumpWidget(
      const MaterialApp(home: Scaffold(body: KwBackdrop(child: Center(child: KwEarth(size: 220))))),
    );
    await tester.pump(const Duration(seconds: 3));
    expect(tester.takeException(), isNull);
    expect(find.byType(KwEarth), findsOneWidget);
    await tester.pumpWidget(const SizedBox());
  });

  testWidgets('layar galat menampilkan pesan dan tombol coba lagi', (tester) async {
    var retried = 0;
    await tester.pumpWidget(
      MaterialApp(home: KwErrorView(message: 'Halaman gagal dimuat.', onRetry: () => retried++)),
    );
    await tester.pump(const Duration(seconds: 2));
    expect(find.text('Halaman gagal dimuat.'), findsOneWidget);
    await tester.tap(find.text('Coba lagi'));
    expect(retried, 1);
    await tester.pumpWidget(const SizedBox());
  });

  testWidgets('layar masuk tampil dengan dua isian dan tombol Masuk', (tester) async {
    final state = AppState(settings: SettingsStore(), tokens: TokenStore());
    state.status = SessionStatus.signedOut;
    await tester.pumpWidget(KarakasaApp(state: state));
    await tester.pump(const Duration(milliseconds: 2500));
    expect(tester.takeException(), isNull);
    expect(find.text('Selamat datang'), findsOneWidget);
    expect(find.byType(TextFormField), findsNWidgets(2));
    expect(find.text('Masuk'), findsOneWidget);
    await tester.pumpWidget(const SizedBox());
  });
}
