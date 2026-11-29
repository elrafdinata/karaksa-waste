import 'package:flutter/material.dart';

import '../../core/api/api_exception.dart';
import '../../core/state/app_state.dart';
import '../../core/ui/error_banner.dart';
import '../../core/util/format.dart';
import 'notification_models.dart';
import 'notification_service.dart';
import 'notification_preferences_screen.dart';

IconData _categoryIcon(String code) => switch (code) {
      'tickets' => Icons.support_agent,
      'announcements' => Icons.campaign_outlined,
      'reviews' => Icons.star_outline,
      'waste_bank' => Icons.account_balance_wallet_outlined,
      'finance' => Icons.payments_outlined,
      'inventory' => Icons.inventory_2_outlined,
      'system' => Icons.settings_suggest_outlined,
      _ => Icons.notifications_none,
    };

Color _priorityColor(ColorScheme s, String priority) => switch (priority) {
      'critical' => s.error,
      'warning' => s.tertiary,
      _ => s.primary,
    };

class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key});

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  final _scroll = ScrollController();
  final List<NotificationItem> _items = [];
  NotificationFilter _filter = const NotificationFilter();
  int _page = 0;
  int _lastPage = 1;
  int _generation = 0;
  bool _loading = true;
  bool _loadingMore = false;
  ApiException? _error;
  ApiException? _moreError;

  @override
  void initState() {
    super.initState();
    _scroll.addListener(_onScroll);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        _reload();
      }
    });
  }

  @override
  void dispose() {
    _scroll.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (_scroll.hasClients && _scroll.position.pixels >= _scroll.position.maxScrollExtent - 300) {
      _loadMore();
    }
  }

  Future<void> _reload() async {
    final app = context.app;
    final gen = ++_generation;
    setState(() {
      _loading = true;
      _error = null;
      _moreError = null;
    });
    try {
      final p = await NotificationService(app.api).list(filter: _filter);
      if (!mounted || gen != _generation) {
        return;
      }
      app.setUnread(p.unread);
      setState(() {
        _items
          ..clear()
          ..addAll(p.items);
        _page = p.page;
        _lastPage = p.lastPage;
      });
    } on ApiException catch (e) {
      if (mounted && gen == _generation && e.kind != ApiErrorKind.unauthorized) {
        setState(() => _error = e);
      }
    } finally {
      if (mounted && gen == _generation) {
        setState(() => _loading = false);
      }
    }
  }

  Future<void> _loadMore() async {
    if (_loading || _loadingMore || _page >= _lastPage || _page == 0) {
      return;
    }
    final app = context.app;
    final gen = _generation;
    setState(() {
      _loadingMore = true;
      _moreError = null;
    });
    try {
      final p = await NotificationService(app.api).list(page: _page + 1, filter: _filter);
      if (!mounted || gen != _generation) {
        return;
      }
      final known = _items.map((e) => e.id).toSet();
      setState(() {
        _items.addAll(p.items.where((e) => !known.contains(e.id)));
        _page = p.page;
        _lastPage = p.lastPage;
      });
      app.setUnread(p.unread);
    } on ApiException catch (e) {
      if (mounted && gen == _generation && e.kind != ApiErrorKind.unauthorized) {
        setState(() => _moreError = e);
      }
    } finally {
      if (mounted && gen == _generation) {
        setState(() => _loadingMore = false);
      }
    }
  }

  Future<void> _markRead(NotificationItem n) async {
    if (n.read) {
      return;
    }
    final app = context.app;
    setState(() => n.read = true);
    try {
      final unread = await NotificationService(app.api).markRead(n.id);
      app.setUnread(unread);
    } on ApiException catch (_) {
      if (mounted) {
        setState(() => n.read = false);
      }
    }
  }

  Future<void> _markAll() async {
    final app = context.app;
    final messenger = ScaffoldMessenger.of(context);
    try {
      final r = await NotificationService(app.api).markAllRead(category: _filter.category);
      app.setUnread(r.unread);
      messenger.showSnackBar(
        SnackBar(content: Text(app.t('{n} notifikasi ditandai sudah dibaca.', {'n': r.marked}))),
      );
      if (mounted) {
        await _reload();
      }
    } on ApiException catch (e) {
      messenger.showSnackBar(SnackBar(content: Text(app.t(e.firstMessage))));
    }
  }

  Future<void> _openFilter() async {
    final result = await showModalBottomSheet<NotificationFilter>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (_) => _FilterSheet(initial: _filter),
    );
    if (result != null && mounted) {
      setState(() => _filter = result);
      await _reload();
    }
  }

  void _open(NotificationItem n) {
    _markRead(n);
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (_) => _DetailSheet(item: n),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(context.t('Notifikasi')),
        actions: [
          IconButton(
            tooltip: context.t('Filter'),
            icon: Badge(
              label: Text('${_filter.activeCount}'),
              isLabelVisible: _filter.isActive,
              child: const Icon(Icons.filter_list),
            ),
            onPressed: _openFilter,
          ),
          IconButton(
            tooltip: context.t('Tandai semua dibaca'),
            icon: const Icon(Icons.done_all),
            onPressed: _markAll,
          ),
          IconButton(
            tooltip: context.t('Preferensi notifikasi'),
            icon: const Icon(Icons.tune),
            onPressed: () => Navigator.of(context).push(
              MaterialPageRoute<void>(builder: (_) => const NotificationPreferencesScreen()),
            ),
          ),
        ],
      ),
      body: _body(context),
    );
  }

  Widget _body(BuildContext context) {
    if (_loading && _items.isEmpty) {
      return const Center(child: CircularProgressIndicator());
    }
    if (_error != null && _items.isEmpty) {
      return ListView(
        padding: const EdgeInsets.all(16),
        children: [ErrorBanner(error: _error!, onRetry: _reload)],
      );
    }
    return RefreshIndicator(
      onRefresh: _reload,
      child: _items.isEmpty
          ? ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.all(32),
              children: [
                const SizedBox(height: 80),
                Icon(Icons.notifications_off_outlined, size: 48, color: Theme.of(context).colorScheme.outline),
                const SizedBox(height: 12),
                Text(
                  context.t(_filter.isActive ? 'Tidak ada notifikasi yang cocok dengan filter.' : 'Belum ada notifikasi.'),
                  textAlign: TextAlign.center,
                ),
              ],
            )
          : ListView.builder(
              controller: _scroll,
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.symmetric(vertical: 8),
              itemCount: _items.length + 1,
              itemBuilder: (context, i) {
                if (i == _items.length) {
                  if (_loadingMore) {
                    return const Padding(padding: EdgeInsets.all(16), child: Center(child: CircularProgressIndicator()));
                  }
                  if (_moreError != null) {
                    return Padding(
                      padding: const EdgeInsets.all(16),
                      child: ErrorBanner(error: _moreError!, onRetry: _loadMore),
                    );
                  }
                  return const SizedBox(height: 24);
                }
                return _NotificationTile(item: _items[i], onTap: () => _open(_items[i]));
              },
            ),
    );
  }
}

class _NotificationTile extends StatelessWidget {
  const _NotificationTile({required this.item, required this.onTap});

  final NotificationItem item;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final text = Theme.of(context).textTheme;
    final color = _priorityColor(scheme, item.priority);

    return Card(
      margin: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
      color: item.read ? null : scheme.primaryContainer.withAlpha(60),
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              CircleAvatar(
                radius: 18,
                backgroundColor: color.withAlpha(40),
                child: Icon(_categoryIcon(item.category), color: color, size: 20),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            item.title,
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: text.titleSmall?.copyWith(fontWeight: item.read ? FontWeight.w500 : FontWeight.w700),
                          ),
                        ),
                        if (!item.read)
                          Container(
                            width: 10,
                            height: 10,
                            margin: const EdgeInsets.only(left: 8),
                            decoration: BoxDecoration(color: scheme.primary, shape: BoxShape.circle),
                          ),
                      ],
                    ),
                    if (item.body.isNotEmpty) ...[
                      const SizedBox(height: 2),
                      Text(item.body, maxLines: 3, overflow: TextOverflow.ellipsis, style: text.bodyMedium),
                    ],
                    const SizedBox(height: 6),
                    Wrap(
                      spacing: 8,
                      runSpacing: 2,
                      crossAxisAlignment: WrapCrossAlignment.center,
                      children: [
                        Text(item.categoryLabel, style: text.bodySmall),
                        if (item.priority != 'info')
                          Text(item.priorityLabel, style: text.bodySmall?.copyWith(color: color, fontWeight: FontWeight.w600)),
                        if (item.count > 1) Text('×${item.count}', style: text.bodySmall),
                        if (item.createdAt != null) Text(formatDateTime(item.createdAt!), style: text.bodySmall),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _DetailSheet extends StatelessWidget {
  const _DetailSheet({required this.item});

  final NotificationItem item;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final text = Theme.of(context).textTheme;
    final color = _priorityColor(scheme, item.priority);

    return SafeArea(
      child: Padding(
        padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
        child: SingleChildScrollView(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisSize: MainAxisSize.min,
            children: [
              Row(
                children: [
                  Icon(_categoryIcon(item.category), color: color),
                  const SizedBox(width: 8),
                  Expanded(child: Text('${item.categoryLabel} · ${item.priorityLabel}', style: text.bodySmall)),
                ],
              ),
              const SizedBox(height: 12),
              Text(item.title, style: text.titleMedium),
              if (item.body.isNotEmpty) ...[
                const SizedBox(height: 8),
                SelectableText(item.body),
              ],
              const SizedBox(height: 12),
              if (item.count > 1) Text(context.t('Terjadi {n} kali.', {'n': item.count}), style: text.bodySmall),
              if (item.createdAt != null) Text(formatDateTime(item.createdAt!), style: text.bodySmall),
              if (item.webPath != null) ...[
                const SizedBox(height: 8),
                Text(context.t('Rincian lengkap tersedia di aplikasi web.'), style: text.bodySmall),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

class _FilterSheet extends StatefulWidget {
  const _FilterSheet({required this.initial});

  final NotificationFilter initial;

  @override
  State<_FilterSheet> createState() => _FilterSheetState();
}

class _FilterSheetState extends State<_FilterSheet> {
  late String? _category = widget.initial.category;
  late String? _priority = widget.initial.priority;
  late String? _state = widget.initial.state;

  Widget _section(String title, Map<String, String> options, String? selected, void Function(String?) onChanged) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Padding(
          padding: const EdgeInsets.only(top: 12, bottom: 6),
          child: Text(context.t(title), style: Theme.of(context).textTheme.titleSmall),
        ),
        Wrap(
          spacing: 8,
          runSpacing: 4,
          children: [
            ChoiceChip(
              label: Text(context.t('Semua')),
              selected: selected == null,
              onSelected: (_) => setState(() => onChanged(null)),
            ),
            for (final e in options.entries)
              ChoiceChip(
                label: Text(context.t(e.value)),
                selected: selected == e.key,
                onSelected: (_) => setState(() => onChanged(e.key)),
              ),
          ],
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      child: SingleChildScrollView(
        padding: EdgeInsets.fromLTRB(20, 0, 20, 20 + MediaQuery.of(context).viewInsets.bottom),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            _section('Status', const {'unread': 'Belum dibaca', 'read': 'Sudah dibaca'}, _state, (v) => _state = v),
            _section('Kategori', notificationCategories, _category, (v) => _category = v),
            _section('Prioritas', notificationPriorities, _priority, (v) => _priority = v),
            const SizedBox(height: 16),
            Row(
              children: [
                TextButton(
                  onPressed: () => Navigator.of(context).pop(const NotificationFilter()),
                  child: Text(context.t('Reset')),
                ),
                const Spacer(),
                FilledButton(
                  onPressed: () => Navigator.of(context).pop(
                    NotificationFilter(category: _category, priority: _priority, state: _state),
                  ),
                  child: Text(context.t('Terapkan')),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
