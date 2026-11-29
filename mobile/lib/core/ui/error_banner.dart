import 'package:flutter/material.dart';

import '../api/api_exception.dart';
import '../state/app_state.dart';

/// Kotak kesalahan seragam. Untuk gangguan jaringan, menampilkan petunjuk pemecahan masalah.
class ErrorBanner extends StatelessWidget {
  const ErrorBanner({super.key, required this.error, this.onRetry});

  final ApiException error;
  final VoidCallback? onRetry;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final isNetwork = error.kind == ApiErrorKind.network || error.kind == ApiErrorKind.timeout;
    final retry = error.retryAfter;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: scheme.errorContainer,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            context.t(error.firstMessage),
            style: TextStyle(color: scheme.onErrorContainer, fontWeight: FontWeight.w600),
          ),
          if (retry != null) ...[
            const SizedBox(height: 4),
            Text(
              context.t('Coba lagi dalam {n} detik.', {'n': retry}),
              style: TextStyle(color: scheme.onErrorContainer),
            ),
          ],
          if (isNetwork) ...[
            const SizedBox(height: 8),
            Text(
              context.t(
                'Pastikan HP dan PC terhubung ke Wi-Fi yang sama, server dijalankan dengan php artisan serve --host=0.0.0.0, dan alamat server benar.',
              ),
              style: TextStyle(color: scheme.onErrorContainer, fontSize: 13),
            ),
          ],
          if (error.detail != null) ...[
            const SizedBox(height: 8),
            Text(
              error.detail!,
              style: TextStyle(color: scheme.onErrorContainer, fontSize: 11),
            ),
          ],
          if (onRetry != null) ...[
            const SizedBox(height: 8),
            TextButton(onPressed: onRetry, child: Text(context.t('Coba lagi'))),
          ],
        ],
      ),
    );
  }
}
