import 'package:flutter/material.dart';
import 'package:permission_handler/permission_handler.dart';
import 'package:shared_preferences/shared_preferences.dart';

/// Izin Android yang dipakai aplikasi. Telepon sengaja tidak ada: tombol "Hubungi pengurus"
/// membuka aplikasi telepon (tanpa izin), jadi aplikasi tidak perlu meminta izin menelepon.
enum AppPermission { notifications, camera, location }

class _Info {
  const _Info(this.icon, this.title, this.why, this.settingsHint);

  final IconData icon;
  final String title;
  final String why;
  final String settingsHint;
}

const _infos = <AppPermission, _Info>{
  AppPermission.notifications: _Info(
    Icons.notifications_active_outlined,
    'Izinkan notifikasi',
    'KARAKSA WASTE memberi tahu Anda saat ada setoran, persetujuan, atau pengumuman baru, lengkap dengan bunyi dan getar.',
    'Buka Pengaturan > Notifikasi, lalu aktifkan untuk KARAKSA WASTE.',
  ),
  AppPermission.camera: _Info(
    Icons.photo_camera_outlined,
    'Izinkan kamera',
    'Kamera dipakai untuk memotret bukti atau lampiran (misalnya foto timbangan atau nota) dan langsung mengunggahnya. Foto hanya dikirim saat Anda memilihnya.',
    'Buka Pengaturan > Izin > Kamera, lalu izinkan untuk KARAKSA WASTE.',
  ),
  AppPermission.location: _Info(
    Icons.location_on_outlined,
    'Izinkan lokasi',
    'Lokasi dipakai untuk mengisi koordinat titik fasilitas (bank sampah, kolam, dan lainnya) dengan satu ketukan. Lokasi hanya dibaca saat Anda menekan tombolnya, tidak dilacak terus-menerus.',
    'Buka Pengaturan > Izin > Lokasi, lalu izinkan untuk KARAKSA WASTE.',
  ),
};

/// Alur izin: dialog penjelasan dulu, baru dialog sistem. Bila pernah ditolak permanen, arahkan ke pengaturan.
class AppPermissions {
  static const _introKey = 'kw-permission-intro-v1';

  static Permission _perm(AppPermission p) => switch (p) {
        AppPermission.notifications => Permission.notification,
        AppPermission.camera => Permission.camera,
        AppPermission.location => Permission.locationWhenInUse,
      };

  static Future<bool> isGranted(AppPermission p) async {
    final s = await _perm(p).status;
    return s.isGranted || s.isLimited;
  }

  /// true bila izin sudah/berhasil diberikan.
  static Future<bool> ensure(BuildContext context, AppPermission kind) async {
    final perm = _perm(kind);
    final info = _infos[kind]!;

    var status = await perm.status;
    if (status.isGranted || status.isLimited) {
      return true;
    }
    if (!context.mounted) {
      return false;
    }

    if (status.isPermanentlyDenied) {
      final open = await _dialog(
        context,
        info.icon,
        '${info.title} dimatikan',
        'Izin ini sebelumnya ditolak. ${info.settingsHint}',
        yes: 'Buka pengaturan',
        no: 'Nanti saja',
      );
      if (open) {
        await openAppSettings();
      }
      return false;
    }

    final agree = await _dialog(context, info.icon, info.title, info.why, yes: 'Izinkan', no: 'Nanti saja');
    if (!agree) {
      return false;
    }

    status = await perm.request();
    return status.isGranted || status.isLimited;
  }

  /// Pertama kali setelah masuk: jelaskan dan minta izin notifikasi. Kamera dan lokasi diminta
  /// saat fiturnya dipakai (unggah foto, tombol lokasi).
  static Future<void> introOnce(BuildContext context) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      if (prefs.getBool(_introKey) ?? false) {
        return;
      }
      await prefs.setBool(_introKey, true);
    } catch (_) {
      return;
    }
    if (!context.mounted) {
      return;
    }
    await ensure(context, AppPermission.notifications);
  }

  static Future<bool> _dialog(
    BuildContext context,
    IconData icon,
    String title,
    String body, {
    required String yes,
    required String no,
  }) async {
    final r = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        icon: Icon(icon, size: 32),
        title: Text(title, textAlign: TextAlign.center),
        content: Text(body, textAlign: TextAlign.center),
        actionsAlignment: MainAxisAlignment.center,
        actions: [
          TextButton(onPressed: () => Navigator.of(ctx).pop(false), child: Text(no)),
          FilledButton(onPressed: () => Navigator.of(ctx).pop(true), child: Text(yes)),
        ],
      ),
    );
    return r ?? false;
  }
}
