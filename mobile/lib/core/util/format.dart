String _two(int n) => n.toString().padLeft(2, '0');

/// 24/11 19:36
String formatDateTime(DateTime t) {
  final l = t.toLocal();
  return '${_two(l.day)}/${_two(l.month)} ${_two(l.hour)}:${_two(l.minute)}';
}

/// 19:36
String formatTime(DateTime t) {
  final l = t.toLocal();
  return '${_two(l.hour)}:${_two(l.minute)}';
}

/// Angka ringkas untuk grafik: 12 atau 12,5 (koma bila bahasa Indonesia).
String formatNumber(double v, {bool comma = true}) {
  final s = v == v.roundToDouble() ? v.toInt().toString() : v.toStringAsFixed(1);
  return comma ? s.replaceAll('.', ',') : s;
}
