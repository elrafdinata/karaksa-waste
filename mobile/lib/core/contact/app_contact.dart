import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

/// Nomor pengurus untuk tombol "Hubungi pengurus" (format 0812xxxxxxx atau +62812xxxxxxx).
/// Kosongkan untuk menyembunyikan tombol. Tidak butuh izin menelepon: hanya membuka aplikasi telepon.
const String kContactPhone = '08987792323';
const String kContactName = 'Pengurus KKN Kelompok 30';

/// true untuk tautan yang harus dibuka aplikasi lain (telepon, email, WhatsApp, peta), bukan di WebView.
bool isExternalLink(Uri uri) {
  const schemes = {'tel', 'mailto', 'sms', 'geo', 'whatsapp'};
  if (schemes.contains(uri.scheme)) {
    return true;
  }
  const hosts = {
    'wa.me',
    'api.whatsapp.com',
    'maps.google.com',
    'www.google.com',
  };
  return (uri.scheme == 'https' || uri.scheme == 'http') &&
      hosts.contains(uri.host) &&
      (uri.host != 'www.google.com' || uri.path.startsWith('/maps'));
}

Future<bool> openExternal(Uri uri) async {
  try {
    return await launchUrl(uri, mode: LaunchMode.externalApplication);
  } catch (_) {
    return false;
  }
}

/// Konfirmasi dulu, lalu buka aplikasi telepon dengan nomor pengurus (tanpa izin CALL_PHONE).
Future<void> callOffice(BuildContext context) async {
  if (kContactPhone.isEmpty) {
    return;
  }
  final ok = await showDialog<bool>(
    context: context,
    builder: (ctx) => AlertDialog(
      icon: const Icon(Icons.call_outlined, size: 32),
      title: const Text('Hubungi pengurus', textAlign: TextAlign.center),
      content: Text(
        'Aplikasi telepon akan terbuka dengan nomor $kContactName ($kContactPhone). Anda yang menekan tombol panggil.',
        textAlign: TextAlign.center,
      ),
      actionsAlignment: MainAxisAlignment.center,
      actions: [
        TextButton(
          onPressed: () => Navigator.of(ctx).pop(false),
          child: const Text('Batal'),
        ),
        FilledButton(
          onPressed: () => Navigator.of(ctx).pop(true),
          child: const Text('Buka telepon'),
        ),
      ],
    ),
  );
  if (ok == true) {
    await openExternal(
      Uri(
        scheme: 'tel',
        path: kContactPhone.replaceAll(RegExp(r'[^0-9+]'), ''),
      ),
    );
  }
}
