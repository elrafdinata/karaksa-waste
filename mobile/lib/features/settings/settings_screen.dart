import 'package:flutter/material.dart';

import '../../core/state/app_state.dart';
import '../../core/ui/appearance_card.dart';
import '../auth/change_password_screen.dart';

class SettingsScreen extends StatelessWidget {
  const SettingsScreen({super.key});

  Future<void> _confirmLogout(BuildContext context) async {
    final app = context.app;
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(ctx.t('Keluar dari akun?')),
        content: Text(ctx.t('Anda harus masuk lagi untuk memakai aplikasi.')),
        actions: [
          TextButton(onPressed: () => Navigator.of(ctx).pop(false), child: Text(ctx.t('Batal'))),
          FilledButton(onPressed: () => Navigator.of(ctx).pop(true), child: Text(ctx.t('Keluar'))),
        ],
      ),
    );
    if (ok == true) {
      await app.logout();
    }
  }

  @override
  Widget build(BuildContext context) {
    final app = context.app;
    final profile = app.profile;
    final text = Theme.of(context).textTheme;

    return Scaffold(
      appBar: AppBar(title: Text(context.t('Pengaturan'))),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (profile != null)
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(profile.name, style: text.titleMedium),
                    const SizedBox(height: 4),
                    Text('@${profile.username}'),
                    if (profile.email != null && profile.email!.isNotEmpty) Text(profile.email!),
                    if (profile.roleLabel.isNotEmpty) ...[
                      const SizedBox(height: 4),
                      Text(profile.roleLabel, style: text.bodySmall),
                    ],
                  ],
                ),
              ),
            ),
          const SizedBox(height: 12),
          const AppearanceCard(),
          const SizedBox(height: 12),
          Card(
            child: Column(
              children: [
                ListTile(
                  leading: const Icon(Icons.password_outlined),
                  title: Text(context.t('Ganti password')),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () => Navigator.of(context).push(
                    MaterialPageRoute<void>(builder: (_) => const ChangePasswordScreen()),
                  ),
                ),
                const Divider(height: 1),
                ListTile(
                  leading: Icon(Icons.logout, color: Theme.of(context).colorScheme.error),
                  title: Text(context.t('Keluar')),
                  onTap: () => _confirmLogout(context),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
