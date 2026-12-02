import 'package:flutter/material.dart';

/// Satu butir menu sidebar: izin yang dibutuhkan, alamat halaman web, label (kunci terjemahan), ikon.
class NavItem {
  const NavItem(this.permission, this.path, this.label, this.icon);

  final String permission;
  final String path;
  final String label;
  final IconData icon;
}

class NavGroup {
  const NavGroup(this.label, this.items);

  final String label;
  final List<NavItem> items;
}

/// Sama dengan menu samping versi web (izin dan urutan identik).
const List<NavGroup> navGroups = [
  NavGroup('Operasional', [
    NavItem('sorting.view', '/sorting', 'Pemilahan', Icons.inventory_2_outlined),
    NavItem('customers.view', '/customers', 'Nasabah', Icons.groups_outlined),
    NavItem('waste_bank.view', '/bank-sampah/setoran', 'Bank Sampah', Icons.account_balance_wallet_outlined),
    NavItem('waste_bank.view', '/waste-rates', 'Tarif Sampah', Icons.sell_outlined),
    NavItem('maggot.view', '/maggot/intake', 'Maggot', Icons.bug_report_outlined),
    NavItem('residue.view', '/residu', 'Residu', Icons.delete_outline),
    NavItem('catfish.view', '/lele/kolam', 'Lele', Icons.set_meal_outlined),
  ]),
  NavGroup('Keuangan dan aset', [
    NavItem('finance.view', '/keuangan', 'Keuangan', Icons.payments_outlined),
    NavItem('partnership.view', '/kemitraan', 'Kemitraan', Icons.handshake_outlined),
    NavItem('inventory.view', '/inventaris', 'Inventaris', Icons.warehouse_outlined),
  ]),
  NavGroup('Layanan', [
    NavItem('tickets.view', '/pengaduan', 'Pengaduan', Icons.support_agent_outlined),
    NavItem('daily_logs.view', '/log-harian', 'Log Harian', Icons.assignment_outlined),
    NavItem('announcements.view', '/pengumuman', 'Pengumuman', Icons.campaign_outlined),
    NavItem('documents.view', '/arsip', 'Arsip Digital', Icons.folder_outlined),
    NavItem('facilities_map.view', '/peta-fasilitas', 'Peta Fasilitas', Icons.place_outlined),
    NavItem('reviews.view', '/evaluasi', 'Evaluasi Layanan', Icons.star_outline),
    NavItem('help_center.view', '/bantuan', 'Pusat Bantuan', Icons.help_outline),
  ]),
  NavGroup('Sistem', [
    NavItem('users.view', '/users', 'Pengguna', Icons.manage_accounts_outlined),
    NavItem('reports.view', '/laporan', 'Laporan', Icons.bar_chart_outlined),
    NavItem('audit.view', '/audit-logs', 'Log Audit', Icons.fact_check_outlined),
  ]),
];
