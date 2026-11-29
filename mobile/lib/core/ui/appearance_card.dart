import 'package:flutter/material.dart';

import '../state/app_state.dart';

/// Pilihan tema dan bahasa; dipakai di layar Pengaturan.
class AppearanceCard extends StatelessWidget {
  const AppearanceCard({super.key});

  @override
  Widget build(BuildContext context) {
    final app = context.app;
    final text = Theme.of(context).textTheme;
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(context.t('Tampilan'), style: text.titleMedium),
            const SizedBox(height: 12),
            Text(context.t('Tema'), style: text.bodySmall),
            const SizedBox(height: 6),
            SegmentedButton<ThemeMode>(
              segments: [
                ButtonSegment<ThemeMode>(value: ThemeMode.system, label: Text(context.t('Sistem'))),
                ButtonSegment<ThemeMode>(value: ThemeMode.light, label: Text(context.t('Terang'))),
                ButtonSegment<ThemeMode>(value: ThemeMode.dark, label: Text(context.t('Gelap'))),
              ],
              selected: {app.themeMode},
              onSelectionChanged: (s) => app.setThemeMode(s.first),
            ),
            const SizedBox(height: 16),
            Text(context.t('Bahasa'), style: text.bodySmall),
            const SizedBox(height: 6),
            SegmentedButton<String>(
              segments: const [
                ButtonSegment<String>(value: 'id', label: Text('Indonesia')),
                ButtonSegment<String>(value: 'en', label: Text('English')),
              ],
              selected: {app.languageCode},
              onSelectionChanged: (s) => app.setLanguage(s.first),
            ),
          ],
        ),
      ),
    );
  }
}
