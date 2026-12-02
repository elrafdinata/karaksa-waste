import 'package:flutter/material.dart';

import '../web_menu/web_menu_screen.dart';

/// Layar utama setelah masuk: aplikasi web KARAKSA WASTE penuh (dashboard, sidebar, semua modul,
/// tema, dan izin role persis seperti di web). Aplikasi hanya mengurus login, token, dan masuk otomatis.
class HomeShell extends StatelessWidget {
  const HomeShell({super.key});

  @override
  Widget build(BuildContext context) {
    return const WebMenuScreen(path: '/dashboard', shell: true);
  }
}
