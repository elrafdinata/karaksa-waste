import 'dart:async';
import 'dart:math' as math;
import 'dart:ui' as ui;

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../config/app_config.dart';
import '../state/app_state.dart';

/// Warna dan elemen visual khas KARAKSA WASTE: latar hijau bergerak, daun melayang,
/// ilustrasi bumi bertunas dengan panah daur ulang, kartu kaca, dan animasi masuk.
const Color kwInk = Color(0xFFF1F5E4);
const Color kwMuted = Color(0xBDF1F5E4);
const Color kwAccent = Color(0xFFC8E28A);
const Color kwAccent2 = Color(0xFF7FB069);
const Color kwBg1 = Color(0xFF0B1A10);
const Color kwBg2 = Color(0xFF14301D);
const Color kwBg3 = Color(0xFF254A2A);

const String kwSerif = 'serif';

bool _reduceMotion(BuildContext context) => MediaQuery.maybeOf(context)?.disableAnimations ?? false;

/// Terjemahan yang aman dipakai juga di luar AppScope (mis. dalam tes widget).
String kwT(BuildContext context, String id) {
  final scope = context.getInheritedWidgetOfExactType<AppScope>();
  return scope?.notifier?.t(id) ?? id;
}

// ============================================================ Latar bergerak

class _Leaf {
  _Leaf(this.x, this.size, this.phase, this.cycles, this.sway, this.rot, this.color, this.alpha);

  final double x;
  final double size;
  final double phase;
  final int cycles;
  final double sway;
  final double rot;
  final Color color;
  final double alpha;
}

List<_Leaf> _makeLeaves(int n) {
  final r = math.Random(30);
  const colors = [Color(0xFFC8E28A), Color(0xFF9CCC65), Color(0xFF7FB069), Color(0xFFE3F2B5), Color(0xFF5F9C55)];
  return List.generate(n, (i) {
    return _Leaf(
      r.nextDouble(),
      14 + r.nextDouble() * 22,
      r.nextDouble(),
      1 + r.nextInt(3),
      0.04 + r.nextDouble() * 0.07,
      r.nextDouble() * math.pi * 2,
      colors[i % colors.length],
      0.16 + r.nextDouble() * 0.3,
    );
  });
}

Path _leafUnitPath() {
  return Path()
    ..moveTo(5, 19)
    ..cubicTo(5, 11, 10, 5, 19, 5)
    ..cubicTo(19, 14, 13, 19, 5, 19)
    ..close();
}

/// Latar gradasi hijau dengan cahaya yang bergeser pelan dan daun yang melayang naik.
class KwBackdrop extends StatefulWidget {
  const KwBackdrop({super.key, this.child, this.leaves = 14});

  final Widget? child;
  final int leaves;

  @override
  State<KwBackdrop> createState() => _KwBackdropState();
}

class _KwBackdropState extends State<KwBackdrop> with SingleTickerProviderStateMixin {
  late final AnimationController _c = AnimationController(vsync: this, duration: const Duration(seconds: 40));
  late final List<_Leaf> _leaves = _makeLeaves(widget.leaves);

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (_reduceMotion(context)) {
      _c.stop();
      _c.value = 0.2;
    } else if (!_c.isAnimating) {
      _c.repeat();
    }
  }

  @override
  void dispose() {
    _c.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.light.copyWith(
        statusBarColor: Colors.transparent,
        systemNavigationBarColor: kwBg1,
        systemNavigationBarIconBrightness: Brightness.light,
      ),
      child: Stack(
        fit: StackFit.expand,
        children: [
          RepaintBoundary(
            child: CustomPaint(painter: _BackdropPainter(_c, _leaves), size: Size.infinite),
          ),
          if (widget.child != null) widget.child!,
        ],
      ),
    );
  }
}

class _BackdropPainter extends CustomPainter {
  _BackdropPainter(this.t, this.leaves) : super(repaint: t);

  final Animation<double> t;
  final List<_Leaf> leaves;
  static final Path _leaf = _leafUnitPath();

  @override
  void paint(Canvas canvas, Size size) {
    final rect = Offset.zero & size;
    canvas.drawRect(
      rect,
      Paint()
        ..shader = const LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [kwBg1, kwBg2, kwBg3],
          stops: [0, 0.55, 1],
        ).createShader(rect),
    );

    final v = t.value;
    void blob(Offset c, double radius, Color color, double alpha) {
      canvas.drawCircle(
        c,
        radius,
        Paint()
          ..shader = RadialGradient(
            colors: [color.withValues(alpha: alpha), color.withValues(alpha: 0)],
          ).createShader(Rect.fromCircle(center: c, radius: radius)),
      );
    }

    final w = size.width;
    final h = size.height;
    final a = v * math.pi * 2;
    blob(Offset(w * 0.1 + math.sin(a) * w * 0.08, h * 0.08 + math.cos(a) * h * 0.05), w * 0.9, const Color(0xFF3F7A3A), 0.55);
    blob(Offset(w * 0.95 + math.cos(a * 2) * w * 0.07, h * 0.95 + math.sin(a * 2) * h * 0.05), w * 0.85, const Color(0xFF1F6B66), 0.5);
    blob(Offset(w * 0.5 + math.sin(a * 3) * w * 0.12, h * 0.5 + math.cos(a * 3) * h * 0.08), w * 0.55, kwAccent, 0.10);

    for (final l in leaves) {
      final p = (l.phase + v * l.cycles) % 1.0;
      final y = h * (1.08 - p * 1.2);
      final x = w * l.x + math.sin(p * math.pi * 2 + l.rot) * w * l.sway;
      final fade = p < 0.1 ? p / 0.1 : (p > 0.9 ? (1 - p) / 0.1 : 1.0);
      canvas.save();
      canvas.translate(x, y);
      canvas.rotate(l.rot + math.sin(p * math.pi * 4) * 0.7);
      canvas.scale(l.size / 24);
      canvas.translate(-12, -12);
      canvas.drawPath(_leaf, Paint()..color = l.color.withValues(alpha: l.alpha * fade));
      canvas.restore();
    }
  }

  @override
  bool shouldRepaint(covariant _BackdropPainter old) => false;
}

// ============================================================ Ilustrasi bumi

/// Bumi dengan tunas yang tumbuh, dikelilingi panah daur ulang yang berputar.
class KwEarth extends StatefulWidget {
  const KwEarth({super.key, this.size = 240});

  final double size;

  @override
  State<KwEarth> createState() => _KwEarthState();
}

class _KwEarthState extends State<KwEarth> with TickerProviderStateMixin {
  late final AnimationController _loop = AnimationController(vsync: this, duration: const Duration(seconds: 16));
  late final AnimationController _grow = AnimationController(vsync: this, duration: const Duration(milliseconds: 2600));

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (_reduceMotion(context)) {
      _loop.stop();
      _loop.value = 0.3;
      _grow.value = 1;
    } else {
      if (!_loop.isAnimating) {
        _loop.repeat();
      }
      if (_grow.status == AnimationStatus.dismissed) {
        _grow.forward();
      }
    }
  }

  @override
  void dispose() {
    _loop.dispose();
    _grow.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return RepaintBoundary(
      child: SizedBox(
        width: widget.size,
        height: widget.size,
        child: CustomPaint(painter: _EarthPainter(_loop, _grow)),
      ),
    );
  }
}

class _EarthPainter extends CustomPainter {
  _EarthPainter(this.loop, this.grow) : super(repaint: Listenable.merge([loop, grow]));

  final Animation<double> loop;
  final Animation<double> grow;

  static const _c = Offset(200, 200);

  static final List<Path> _land = [
    Path()
      ..moveTo(120, 170)
      ..cubicTo(135, 140, 170, 135, 185, 155)
      ..cubicTo(200, 175, 180, 195, 160, 200)
      ..cubicTo(140, 205, 110, 195, 120, 170)
      ..close(),
    Path()
      ..moveTo(215, 215)
      ..cubicTo(240, 195, 275, 205, 280, 235)
      ..cubicTo(283, 262, 250, 282, 228, 270)
      ..cubicTo(205, 258, 198, 232, 215, 215)
      ..close(),
    Path()
      ..moveTo(205, 120)
      ..cubicTo(225, 112, 250, 122, 248, 140)
      ..cubicTo(246, 156, 222, 160, 210, 150)
      ..cubicTo(198, 140, 196, 126, 205, 120)
      ..close(),
    Path()
      ..moveTo(110, 250)
      ..cubicTo(125, 238, 150, 242, 155, 258)
      ..cubicTo(160, 274, 138, 286, 122, 280)
      ..cubicTo(106, 274, 102, 260, 110, 250)
      ..close(),
  ];

  static final Path _stem = Path()
    ..moveTo(200, 98)
    ..cubicTo(200, 82, 196, 68, 200, 46);

  static final Path _leafL = Path()
    ..moveTo(199, 74)
    ..cubicTo(180, 70, 166, 56, 164, 42)
    ..cubicTo(182, 42, 196, 54, 199, 74)
    ..close();
  static final Path _leafR = Path()
    ..moveTo(201, 62)
    ..cubicTo(220, 58, 234, 44, 236, 30)
    ..cubicTo(218, 30, 204, 42, 201, 62)
    ..close();
  static final Path _leafT = Path()
    ..moveTo(200, 48)
    ..cubicTo(194, 38, 196, 28, 200, 22)
    ..cubicTo(204, 28, 206, 38, 200, 48)
    ..close();

  @override
  void paint(Canvas canvas, Size size) {
    final sec = loop.value * 16;
    final g = grow.value;
    final fadeIn = (g * 2.5).clamp(0.0, 1.0);

    canvas.save();
    canvas.scale(size.width / 400);

    // Cahaya di belakang bumi.
    final pulse = 1 + 0.06 * math.sin(sec * 2 * math.pi / 3.4);
    canvas.drawCircle(
      _c,
      190 * pulse,
      Paint()
        ..shader = RadialGradient(
          colors: [kwAccent.withValues(alpha: 0.5 * fadeIn), kwAccent.withValues(alpha: 0)],
        ).createShader(Rect.fromCircle(center: _c, radius: 190 * pulse)),
    );

    // Cincin putus-putus dan titik pengorbit.
    final ringRot = sec * 2 * math.pi / 38;
    final ringPaint = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.6
      ..strokeCap = StrokeCap.round
      ..color = const Color(0xFFE8F5C8).withValues(alpha: 0.3 * fadeIn);
    const n = 48;
    for (var i = 0; i < n; i++) {
      final a = ringRot + i * 2 * math.pi / n;
      canvas.drawArc(Rect.fromCircle(center: _c, radius: 178), a, 2 * math.pi / n * 0.28, false, ringPaint);
    }
    for (final base in const [-math.pi / 2, 0.0, 2.2]) {
      final a = base + ringRot;
      canvas.drawCircle(
        _c + Offset(math.cos(a) * 178, math.sin(a) * 178),
        5,
        Paint()..color = kwAccent.withValues(alpha: fadeIn),
      );
    }

    // Tiga panah daur ulang.
    final arrowRot = sec * 2 * math.pi / 16;
    for (final deg in const [10.0, 130.0, 250.0]) {
      _arrow(canvas, deg * math.pi / 180 + arrowRot, fadeIn);
    }

    // Bumi + tunas (melayang naik-turun pelan).
    final bob = -7 * (0.5 + 0.5 * math.sin(sec * 2 * math.pi / 5));
    final pop = Curves.easeOutBack.transform((g / 0.35).clamp(0.0, 1.0));
    canvas.save();
    canvas.translate(0, bob);
    canvas.translate(_c.dx, _c.dy);
    canvas.scale(pop);
    canvas.translate(-_c.dx, -_c.dy);

    final earth = Rect.fromCircle(center: _c, radius: 105);
    canvas.drawCircle(
      _c,
      105,
      Paint()
        ..shader = const RadialGradient(
          center: Alignment(-0.3, -0.4),
          radius: 0.95,
          colors: [Color(0xFF3F9A8F), Color(0xFF1F6B66), Color(0xFF12403F)],
          stops: [0, 0.6, 1],
        ).createShader(earth),
    );

    canvas.save();
    canvas.clipPath(Path()..addOval(earth));
    canvas.translate(26 * math.sin(sec * 2 * math.pi / 18), 0);
    final landPaint = Paint()
      ..shader = const LinearGradient(
        begin: Alignment.topLeft,
        end: Alignment.bottomRight,
        colors: [Color(0xFFB6D86F), Color(0xFF6FA04A)],
      ).createShader(const Rect.fromLTWH(95, 95, 210, 210));
    for (final p in _land) {
      canvas.drawPath(p, landPaint);
    }
    canvas.restore();

    canvas.save();
    canvas.clipPath(Path()..addOval(earth));
    canvas.translate(165, 150);
    canvas.rotate(-25 * math.pi / 180);
    canvas.drawOval(
      Rect.fromCenter(center: Offset.zero, width: 140, height: 76),
      Paint()..color = Colors.white.withValues(alpha: 0.10),
    );
    canvas.restore();

    canvas.drawCircle(
      _c,
      105,
      Paint()
        ..style = PaintingStyle.stroke
        ..strokeWidth = 2
        ..color = const Color(0xFFE8F5C8).withValues(alpha: 0.35),
    );

    // Tunas: batang tergambar, lalu daun mekar.
    final stemProgress = Curves.easeOut.transform(((g - 0.2) / 0.4).clamp(0.0, 1.0));
    if (stemProgress > 0) {
      final metric = _stem.computeMetrics().first;
      canvas.drawPath(
        metric.extractPath(0, metric.length * stemProgress),
        Paint()
          ..style = PaintingStyle.stroke
          ..strokeWidth = 5
          ..strokeCap = StrokeCap.round
          ..color = const Color(0xFFC3E48A),
      );
    }
    _sprout(canvas, _leafL, const Offset(199, 74), 0.55, g, sec, 0);
    _sprout(canvas, _leafR, const Offset(201, 62), 0.65, g, sec, 0.6);
    _sprout(canvas, _leafT, const Offset(200, 48), 0.75, g, sec, 1.2);
    canvas.restore();

    // Kerlip kecil.
    const sparks = [Offset(96, 120), Offset(312, 96), Offset(330, 290), Offset(86, 276), Offset(250, 352), Offset(150, 40)];
    for (var i = 0; i < sparks.length; i++) {
      final k = 0.5 + 0.5 * math.sin(sec * 2 * math.pi / 2.6 + i * 1.1);
      canvas.drawCircle(
        sparks[i],
        2.2 * (0.6 + 0.9 * k),
        Paint()..color = const Color(0xFFF4FBD6).withValues(alpha: (0.15 + 0.85 * k) * fadeIn),
      );
    }

    canvas.restore();
  }

  void _arrow(Canvas canvas, double start, double alpha) {
    const sweep = 78 * math.pi / 180;
    const r = 150.0;
    final color = const Color(0xFFD7E7A9).withValues(alpha: 0.92 * alpha);
    canvas.drawArc(
      Rect.fromCircle(center: _c, radius: r),
      start,
      sweep,
      false,
      Paint()
        ..style = PaintingStyle.stroke
        ..strokeWidth = 5
        ..strokeCap = StrokeCap.round
        ..color = color,
    );
    final end = start + sweep;
    final p = _c + Offset(math.cos(end) * r, math.sin(end) * r);
    final tangent = Offset(-math.sin(end), math.cos(end));
    final normal = Offset(math.cos(end), math.sin(end));
    final tip = p + tangent * 13;
    final b1 = p + normal * 9;
    final b2 = p - normal * 9;
    final head = Path()
      ..moveTo(tip.dx, tip.dy)
      ..lineTo(b1.dx, b1.dy)
      ..lineTo(b2.dx, b2.dy)
      ..close();
    canvas.drawPath(head, Paint()..color = color);
  }

  void _sprout(Canvas canvas, Path leaf, Offset origin, double delay, double g, double sec, double swayShift) {
    final k = Curves.elasticOut.transform(((g - delay) / 0.25).clamp(0.0, 1.0));
    if (k <= 0.001) {
      return;
    }
    final sway = g >= 1 ? 0.087 * math.sin((sec + swayShift) * 2 * math.pi / 4.6) : 0.0;
    canvas.save();
    canvas.translate(origin.dx, origin.dy);
    canvas.rotate(sway);
    canvas.scale(k);
    canvas.translate(-origin.dx, -origin.dy);
    canvas.drawPath(
      leaf,
      Paint()
        ..shader = const LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [Color(0xFFE0F2A3), Color(0xFF8BC34A)],
        ).createShader(leaf.getBounds()),
    );
    canvas.restore();
  }

  @override
  bool shouldRepaint(covariant _EarthPainter old) => false;
}

// ============================================================ Komponen kecil

/// Kartu kaca (buram + garis tipis) untuk isian di atas latar gelap.
class KwGlass extends StatelessWidget {
  const KwGlass({super.key, required this.child, this.padding = const EdgeInsets.all(22)});

  final Widget child;
  final EdgeInsetsGeometry padding;

  @override
  Widget build(BuildContext context) {
    return ClipRRect(
      borderRadius: BorderRadius.circular(26),
      child: BackdropFilter(
        filter: ui.ImageFilter.blur(sigmaX: 14, sigmaY: 14),
        child: Container(
          padding: padding,
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(26),
            border: Border.all(color: Colors.white.withValues(alpha: 0.16)),
            gradient: LinearGradient(
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
              colors: [Colors.white.withValues(alpha: 0.12), Colors.white.withValues(alpha: 0.04)],
            ),
            boxShadow: const [BoxShadow(color: Color(0x40000000), blurRadius: 30, offset: Offset(0, 16))],
          ),
          child: child,
        ),
      ),
    );
  }
}

/// Muncul perlahan sambil naik sedikit, setelah jeda [delay].
class KwReveal extends StatefulWidget {
  const KwReveal({super.key, required this.child, this.delay = Duration.zero});

  final Widget child;
  final Duration delay;

  @override
  State<KwReveal> createState() => _KwRevealState();
}

class _KwRevealState extends State<KwReveal> {
  bool _on = false;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    _timer = Timer(widget.delay, () {
      if (mounted) {
        setState(() => _on = true);
      }
    });
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedOpacity(
      opacity: _on ? 1 : 0,
      duration: const Duration(milliseconds: 650),
      curve: Curves.easeOut,
      child: AnimatedSlide(
        offset: _on ? Offset.zero : const Offset(0, 0.12),
        duration: const Duration(milliseconds: 750),
        curve: Curves.easeOutCubic,
        child: widget.child,
      ),
    );
  }
}

/// Tombol utama bergradasi hijau dengan indikator memproses.
class KwPrimaryButton extends StatelessWidget {
  const KwPrimaryButton({super.key, required this.label, required this.onPressed, this.busy = false});

  final String label;
  final VoidCallback? onPressed;
  final bool busy;

  @override
  Widget build(BuildContext context) {
    final enabled = onPressed != null && !busy;
    return AnimatedOpacity(
      opacity: onPressed == null && !busy ? 0.5 : 1,
      duration: const Duration(milliseconds: 200),
      child: Material(
        color: Colors.transparent,
        child: Ink(
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(16),
            gradient: const LinearGradient(colors: [kwAccent2, kwAccent]),
            boxShadow: const [BoxShadow(color: Color(0x55C8E28A), blurRadius: 18, offset: Offset(0, 6))],
          ),
          child: InkWell(
            borderRadius: BorderRadius.circular(16),
            onTap: enabled ? onPressed : null,
            child: SizedBox(
              height: 52,
              child: Center(
                child: busy
                    ? const SizedBox(
                        width: 22,
                        height: 22,
                        child: CircularProgressIndicator(strokeWidth: 2.6, color: kwBg1),
                      )
                    : Text(
                        label,
                        style: const TextStyle(color: kwBg1, fontWeight: FontWeight.w700, fontSize: 16, letterSpacing: 0.3),
                      ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

// ============================================================ Layar muat (splash)

/// Layar pembuka/pemuat bermerek: bumi bertunas, nama aplikasi, dan bilah tipis.
class KwSplash extends StatelessWidget {
  const KwSplash({super.key, this.message});

  final String? message;

  @override
  Widget build(BuildContext context) {
    final w = MediaQuery.sizeOf(context).width;
    final size = math.min(w * 0.62, 300.0);
    return Scaffold(
      backgroundColor: kwBg1,
      body: KwBackdrop(
        child: SafeArea(
          child: Center(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                KwEarth(size: size),
                const SizedBox(height: 22),
                KwReveal(
                  delay: const Duration(milliseconds: 500),
                  child: const Text(
                    AppConfig.appName,
                    style: TextStyle(fontFamily: kwSerif, fontSize: 28, fontWeight: FontWeight.w700, color: kwInk, letterSpacing: 1.4),
                  ),
                ),
                const SizedBox(height: 6),
                KwReveal(
                  delay: const Duration(milliseconds: 900),
                  child: Text(
                    kwT(context, 'Pilah sampah, tumbuhkan manfaat'),
                    style: const TextStyle(color: kwMuted, fontSize: 14),
                  ),
                ),
                const SizedBox(height: 30),
                KwReveal(
                  delay: const Duration(milliseconds: 1200),
                  child: Column(
                    children: [
                      SizedBox(
                        width: 140,
                        child: ClipRRect(
                          borderRadius: BorderRadius.circular(4),
                          child: const LinearProgressIndicator(
                            minHeight: 3,
                            color: kwAccent,
                            backgroundColor: Color(0x24FFFFFF),
                          ),
                        ),
                      ),
                      const SizedBox(height: 10),
                      Text(
                        kwT(context, message ?? 'Menyiapkan KARAKSA WASTE…'),
                        style: const TextStyle(color: kwMuted, fontSize: 12),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

// ============================================================ Layar galat

/// Tampilan galat yang ramah: ikon awan, pesan, tombol coba lagi, dan aksi tambahan.
class KwErrorView extends StatelessWidget {
  const KwErrorView({super.key, required this.message, this.onRetry, this.actions = const []});

  final String message;
  final VoidCallback? onRetry;
  final List<Widget> actions;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: kwBg1,
      body: KwBackdrop(
        leaves: 8,
        child: SafeArea(
          child: Center(
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(24),
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 380),
                child: KwReveal(
                  child: KwGlass(
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Container(
                          width: 72,
                          height: 72,
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            color: Colors.white.withValues(alpha: 0.08),
                            border: Border.all(color: Colors.white.withValues(alpha: 0.18)),
                          ),
                          child: const Icon(Icons.cloud_off_rounded, size: 36, color: kwAccent),
                        ),
                        const SizedBox(height: 16),
                        Text(
                          kwT(context, 'Oops, belum ada koneksi'),
                          textAlign: TextAlign.center,
                          style: const TextStyle(fontFamily: kwSerif, fontSize: 22, fontWeight: FontWeight.w700, color: kwInk),
                        ),
                        const SizedBox(height: 8),
                        Text(
                          kwT(context, message),
                          textAlign: TextAlign.center,
                          style: const TextStyle(color: kwMuted, height: 1.45),
                        ),
                        if (onRetry != null) ...[
                          const SizedBox(height: 20),
                          KwPrimaryButton(label: kwT(context, 'Coba lagi'), onPressed: onRetry),
                        ],
                        ...actions,
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
