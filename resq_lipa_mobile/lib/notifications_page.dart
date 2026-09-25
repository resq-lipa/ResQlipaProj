import 'package:flutter/material.dart';
import '../services/notification_service.dart';
import '../services/incident_report_service.dart';
import 'report_detail_page.dart';
import 'widgets/app_ui.dart';
import 'services/live_sync_service.dart';

class NotificationsPage extends StatefulWidget {
  const NotificationsPage({
    super.key,
    required this.barangay,
    required this.userId,
    this.canUpdateStatus = false,
  });

  final String barangay;
  final int userId;
  final bool canUpdateStatus;

  @override
  State<NotificationsPage> createState() => _NotificationsPageState();
}

class _NotificationsPageState extends State<NotificationsPage> {
  List<Map<String, dynamic>> _notifications = [];
  bool _isLoading = false;
  int _page = 0;
  static const int _rowsPerPage = 10;

  List<Map<String, dynamic>> get _pagedNotifications {
    final start = _page * _rowsPerPage;
    if (start >= _notifications.length) return [];
    final end = start + _rowsPerPage > _notifications.length
        ? _notifications.length
        : start + _rowsPerPage;
    return _notifications.sublist(start, end);
  }

  int get _pageCount {
    if (_notifications.isEmpty) return 1;
    return ((_notifications.length - 1) ~/ _rowsPerPage) + 1;
  }

  @override
  void initState() {
    super.initState();
    _load();
    LiveSyncService.instance.notifications.addListener(_onLiveUpdate);
  }

  @override
  void dispose() {
    LiveSyncService.instance.notifications.removeListener(_onLiveUpdate);
    super.dispose();
  }

  void _onLiveUpdate() => _load(silent: true);

  // [silent] is for live updates: no spinner, and the list keeps its page.
  Future<void> _load({bool silent = false}) async {
    if (!silent) setState(() => _isLoading = true);
    try {
      final data = await NotificationService.fetchNotifications(
        widget.barangay,
        userId: widget.userId,
      );
      if (!mounted) return;
      setState(() {
        _notifications = List<Map<String, dynamic>>.from(data['notifications']);
        _page = silent ? _page.clamp(0, _pageCount - 1) : 0;
      });
    } catch (e) {
      // Fail quiet: show an empty list rather than an error screen. The
      // error is still logged for debugging, just not shown to the user.
      debugPrint('Failed to load notifications: $e');
      if (mounted && !silent) setState(() => _notifications = []);
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _clearAll() async {
    try {
      await NotificationService.clearAll(widget.barangay, userId: widget.userId);
      setState(() {
        _notifications = [];
        _page = 0;
      });
    } catch (e) {
      debugPrint('Failed to clear notifications: $e');
    }
  }

  Future<void> _openNotification(Map<String, dynamic> notification) async {
    if (notification['is_read'] != true) {
      try {
        await NotificationService.markAsRead(
          notification['id'] as int,
          widget.barangay,
          userId: widget.userId,
        );
        setState(() => notification['is_read'] = true);
      } catch (_) {
        // Non-fatal — still navigate even if the mark-as-read call failed.
      }
    }

    final reportId = notification['report_id'];
    if (reportId == null) return;

    if (!mounted) return;

    // Notifications only carry a report_id, but ReportDetailPage needs the
    // full report map (category, description, coordinates, photos, etc.),
    // so fetch it before navigating.
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (_) => const Center(child: CircularProgressIndicator(color: Color(0xFFB71C1C))),
    );

    Map<String, dynamic>? report;
    try {
      report = await IncidentReportService.getReportDetail(reportId.toString());
    } catch (e) {
      debugPrint('Failed to fetch report $reportId: $e');
    }

    if (!mounted) return;
    Navigator.pop(context); // close loading dialog

    if (report == null || report.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Could not load report details.')),
      );
      return;
    }

    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (_) => ReportDetailPage(
          report: report!,
          showMapAction: true,
          canUpdateStatus: widget.canUpdateStatus,
          currentUserId: widget.userId,
        ),
      ),
    );
  }

  String _timeAgo(String? raw) {
    if (raw == null) return '';
    final dt = DateTime.tryParse(raw)?.toLocal();
    if (dt == null) return '';
    final diff = DateTime.now().difference(dt);
    if (diff.inMinutes < 1) return 'Just now';
    if (diff.inMinutes < 60) return '${diff.inMinutes} mins ago';
    if (diff.inHours < 24) {
      return '${diff.inHours} hour${diff.inHours == 1 ? '' : 's'} ago';
    }
    return '${diff.inDays} day${diff.inDays == 1 ? '' : 's'} ago';
  }

  @override
  Widget build(BuildContext context) {
    final unread = _notifications.where((n) => n['is_read'] != true).length;
    return Scaffold(
      backgroundColor: kPageBg,
      appBar: gradientAppBar(
        title: 'Notifications',
        actions: [
          TextButton(
            onPressed: _notifications.isEmpty ? null : _confirmClearAll,
            child: Text('Clear All',
                style: TextStyle(color: _notifications.isEmpty ? Colors.white38 : Colors.white)),
          ),
        ],
      ),
      body: _isLoading
          ? const Center(
              child: CircularProgressIndicator(color: Color(0xFFB71C1C)))
          : RefreshIndicator(
              onRefresh: _load,
              color: kBrandRed,
              child: _notifications.isEmpty
                  ? ListView(
                      children: [
                        const SizedBox(height: 120),
                        Center(
                          child: Container(
                            width: 72,
                            height: 72,
                            decoration: const BoxDecoration(color: Color(0xFFFFE9EC), shape: BoxShape.circle),
                            child: const Icon(Icons.notifications_none_rounded, color: kBrandRed, size: 36),
                          ),
                        ),
                        const SizedBox(height: 14),
                        const Center(
                          child: Text("You're all caught up",
                              style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: kInk)),
                        ),
                        const SizedBox(height: 4),
                        const Center(
                          child: Text('New report updates will show up here.',
                              style: TextStyle(color: kMuted, fontSize: 13)),
                        ),
                      ],
                    )
                  : ListView(
                      padding: const EdgeInsets.all(16),
                      children: [
                        Padding(
                          padding: const EdgeInsets.only(left: 4, bottom: 10),
                          child: Text(
                            unread == 0 ? 'All read' : '$unread unread',
                            style: const TextStyle(fontSize: 12, color: kMuted, fontWeight: FontWeight.w600),
                          ),
                        ),
                        ..._pagedNotifications.map(_buildNotificationTile),
                        if (_pageCount > 1) ...[
                          const SizedBox(height: 4),
                          _buildPaginationControls(),
                        ],
                      ],
                    ),
            ),
    );
  }

  Future<void> _confirmClearAll() async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)),
        title: const Text('Clear all notifications?'),
        content: const Text('This removes every notification from this list.'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: const Text('Cancel')),
          FilledButton(
            onPressed: () => Navigator.pop(dialogContext, true),
            style: FilledButton.styleFrom(backgroundColor: kBrandRed),
            child: const Text('Clear'),
          ),
        ],
      ),
    );
    if (ok == true) _clearAll();
  }

  // Picks an icon/color from the notification text so status changes read at a glance.
  ({IconData icon, Color color}) _notificationStyle(Map<String, dynamic> n) {
    final text = '${n['title'] ?? ''} ${n['message'] ?? ''}'.toLowerCase();
    if (text.contains('resolved')) return (icon: Icons.check_circle_outline, color: const Color(0xFF388E3C));
    if (text.contains('dismissed')) return (icon: Icons.cancel_outlined, color: const Color(0xFF757575));
    if (text.contains('reviewing')) return (icon: Icons.rate_review_outlined, color: const Color(0xFF1976D2));
    return (icon: Icons.warning_amber_rounded, color: kBrandRed);
  }

  Widget _buildNotificationTile(Map<String, dynamic> n) {
    final isRead = n['is_read'] == true;
    final style = _notificationStyle(n);
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: GestureDetector(
        onTap: () => _openNotification(n),
        child: Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: isRead ? Colors.white : const Color(0xFFFFF5F6),
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: isRead ? Colors.transparent : const Color(0xFFFFC9CF)),
            boxShadow: [
              BoxShadow(color: Colors.black.withOpacity(0.04), blurRadius: 10, offset: const Offset(0, 3)),
            ],
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: (isRead ? Colors.grey : style.color).withOpacity(0.12),
                  shape: BoxShape.circle,
                ),
                child: Icon(style.icon, color: isRead ? Colors.grey : style.color, size: 20),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      n['title']?.toString() ?? '',
                      style: TextStyle(
                        fontWeight: isRead ? FontWeight.w600 : FontWeight.w800,
                        fontSize: 14,
                        color: const Color(0xFF1A2B4A),
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      n['message']?.toString() ?? '',
                      style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      _timeAgo(n['created_at']?.toString()),
                      style: const TextStyle(fontSize: 11, color: Colors.grey),
                    ),
                  ],
                ),
              ),
              if (!isRead)
                Container(
                  width: 8,
                  height: 8,
                  margin: const EdgeInsets.only(top: 4),
                  decoration: const BoxDecoration(
                      color: Color(0xFFB42336), shape: BoxShape.circle),
                ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildPaginationControls() {
    final totalRows = _notifications.length;
    final start = totalRows == 0 ? 0 : _page * _rowsPerPage + 1;
    final pageEnd = _page * _rowsPerPage + _rowsPerPage;
    final end = pageEnd > totalRows ? totalRows : pageEnd;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: cardDecoration(radius: 16),
      child: Row(
        children: [
          Expanded(
            child: Text('Rows $start-$end of $totalRows',
                style: const TextStyle(fontSize: 12, color: Colors.grey)),
          ),
          IconButton(
            tooltip: 'Previous page',
            onPressed: _page == 0 ? null : () => setState(() => _page--),
            icon: const Icon(Icons.chevron_left),
          ),
          Text('${_page + 1} / $_pageCount',
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
          IconButton(
            tooltip: 'Next page',
            onPressed: _page >= _pageCount - 1 ? null : () => setState(() => _page++),
            icon: const Icon(Icons.chevron_right),
          ),
        ],
      ),
    );
  }
}
