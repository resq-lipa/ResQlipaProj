import 'package:flutter/material.dart';
import '../services/notification_service.dart';
import '../services/incident_report_service.dart';
import 'report_detail_page.dart';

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
  }

  Future<void> _load() async {
    setState(() => _isLoading = true);
    try {
      final data = await NotificationService.fetchNotifications(
        widget.barangay,
        userId: widget.userId,
      );
      setState(() {
        _notifications = List<Map<String, dynamic>>.from(data['notifications']);
        _page = 0;
      });
    } catch (e) {
      // Fail quiet: show an empty list rather than an error screen. The
      // error is still logged for debugging, just not shown to the user.
      debugPrint('Failed to load notifications: $e');
      if (mounted) setState(() => _notifications = []);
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
    return Scaffold(
      backgroundColor: const Color(0xFFF2F2F2),
      appBar: AppBar(
        backgroundColor: const Color(0xFFB42336),
        foregroundColor: Colors.white,
        title: const Text('Notifications'),
        actions: [
          TextButton(
            onPressed: _notifications.isEmpty ? null : _clearAll,
            child: const Text('Clear All',
                style: TextStyle(color: Colors.white)),
          ),
        ],
      ),
      body: _isLoading
          ? const Center(
              child: CircularProgressIndicator(color: Color(0xFFB71C1C)))
          : _notifications.isEmpty
              ? const Center(
                  child: Text('No notifications yet.',
                      style: TextStyle(color: Colors.grey)))
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView(
                    padding: const EdgeInsets.all(12),
                    children: [
                      ..._pagedNotifications.map(_buildNotificationTile),
                      const SizedBox(height: 12),
                      _buildPaginationControls(),
                    ],
                  ),
                ),
    );
  }

  Widget _buildNotificationTile(Map<String, dynamic> n) {
    final isRead = n['is_read'] == true;
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: GestureDetector(
        onTap: () => _openNotification(n),
        child: Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: isRead ? Colors.white : const Color(0xFFFFF3F3),
            borderRadius: BorderRadius.circular(12),
            border: isRead ? null : Border.all(color: const Color(0xFFFFC9CF)),
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(Icons.warning_amber_rounded,
                  color: isRead ? Colors.grey : const Color(0xFFB42336)),
              const SizedBox(width: 10),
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
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(12)),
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
