import 'package:flutter/material.dart';

import '../../core/state/app_state.dart';
import '../../core/util/format.dart';
import 'dashboard_data.dart';

/// Grafik batang sederhana (tanpa paket tambahan), setara grafik CSS di web.
class BarChartCard extends StatelessWidget {
  const BarChartCard({super.key, required this.chart});

  final ChartData chart;

  static const double _barArea = 96;

  Color _tone(ColorScheme s, String tone) => tone == 'warn' ? s.tertiary : s.primary;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final text = Theme.of(context).textTheme;
    final comma = context.app.languageCode == 'id';
    final max = chart.maxValue;
    final multi = chart.series.length > 1;
    final barWidth = multi ? 9.0 : 16.0;

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(chart.title, style: text.titleSmall),
            if (multi) ...[
              const SizedBox(height: 8),
              Wrap(
                spacing: 12,
                children: [
                  for (final s in chart.series)
                    Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Container(width: 10, height: 10, decoration: BoxDecoration(color: _tone(scheme, s.tone), shape: BoxShape.circle)),
                        const SizedBox(width: 4),
                        Text(s.name, style: text.bodySmall),
                      ],
                    ),
                ],
              ),
            ],
            const SizedBox(height: 12),
            SizedBox(
              height: _barArea + 44,
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  for (var i = 0; i < chart.labels.length; i++)
                    Expanded(
                      child: Column(
                        mainAxisAlignment: MainAxisAlignment.end,
                        children: [
                          if (!multi && i < chart.series.first.values.length)
                            Text(
                              formatNumber(chart.series.first.values[i], comma: comma),
                              style: const TextStyle(fontSize: 10),
                            ),
                          const SizedBox(height: 2),
                          SizedBox(
                            height: _barArea,
                            child: Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              crossAxisAlignment: CrossAxisAlignment.end,
                              children: [
                                for (final s in chart.series)
                                  Padding(
                                    padding: const EdgeInsets.symmetric(horizontal: 1),
                                    child: Container(
                                      width: barWidth,
                                      height: (i < s.values.length && max > 0)
                                          ? ((s.values[i] / max) * _barArea).clamp(2.0, _barArea)
                                          : 2.0,
                                      decoration: BoxDecoration(
                                        color: _tone(scheme, s.tone),
                                        borderRadius: const BorderRadius.vertical(top: Radius.circular(3)),
                                      ),
                                    ),
                                  ),
                              ],
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            chart.labels[i],
                            maxLines: 1,
                            overflow: TextOverflow.clip,
                            style: const TextStyle(fontSize: 10),
                          ),
                        ],
                      ),
                    ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
