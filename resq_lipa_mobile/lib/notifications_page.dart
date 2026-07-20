import 'package:flutter/material.dart';
import '../services/notification_service.dart';
import '../services/incident_report_service.dart';
import 'report_detail_page.dart';

class NotificationsPage extends StatefulWidget {
  const NotificationsPage({super.key, required this.barangay});

  final String barangay;

  @override
  State<NotificationsPage> createState() => _NotificationsPageState();
}

class _NotificationsPageState extends State<NotificationsPage> {
  List<Map<String, dynamic>> _notifications = [];
  bool _isLoading = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _isLoading = true);
    try {
      final data = await NotificationService.fetchNotifications(widget.barangay);
      setState(() => _notifications =
          List<Map<String, dynamic>>.from(data['notifications']));
    } catch (e) {
      // Fail quiet: show an empty list rather than an error screen. The
      // error is still logged for debugging, just not shown to the user.
      debugPrint('Failed to load notifications: $e');
      if (mounted) setState(() => _notifications = []);
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _markAllAsRead() async {
    try {
      await NotificationService.markAllAsRead(widget.barangay);
      setState(() {
        _notifications =
            _notifications.map((n) => {...n, 'is_read': true}).toList();
      });
    } catch (e) {
      debugPrint('Failed to mark all as read: $e');
    }
  }

  Future<void> _openNotification(Map<String, dynamic> notification) async {
    if (notification['is_read'] != true) {
      try {
        await NotificationService.markAsRead(notification['id'] as int, widget.barangay);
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
          IconButton(onPressed: _load, icon: const Icon(Icons.refresh)),
          TextButton(
            onPressed: _markAllAsRead,
            child: const Text('Mark All as Read',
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
                  child: ListView.separated(
                    padding: const EdgeInsets.all(12),
                    itemCount: _notifications.length,
                    separatorBuilder: (_, __) => const SizedBox(height: 8),
                    itemBuilder: (context, index) {
                      final n = _notifications[index];
                      final isRead = n['is_read'] == true;
                      return GestureDetector(
                        onTap: () => _openNotification(n),
                        child: Container(
                          padding: const EdgeInsets.all(14),
                          decoration: BoxDecoration(
                            color: isRead
                                ? Colors.white
                                : const Color(0xFFFFF3F3),
                            borderRadius: BorderRadius.circular(12),
                            border: isRead
                                ? null
                                : Border.all(color: const Color(0xFFFFC9CF)),
                          ),
                          child: Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Icon(Icons.warning_amber_rounded,
                                  color: isRead
                                      ? Colors.grey
                                      : const Color(0xFFB42336)),
                              const SizedBox(width: 10),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment:
                                      CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      n['title']?.toString() ?? '',
                                      style: TextStyle(
                                        fontWeight: isRead
                                            ? FontWeight.w600
                                            : FontWeight.w800,
                                        fontSize: 14,
                                        color: const Color(0xFF1A2B4A),
                                      ),
                                    ),
                                    const SizedBox(height: 3),
                                    Text(
                                      n['message']?.toString() ?? '',
                                      style: const TextStyle(
                                          fontSize: 12,
                                          color: Color(0xFF64748B)),
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      _timeAgo(n['created_at']?.toString()),
                                      style: const TextStyle(
                                          fontSize: 11, color: Colors.grey),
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
                                      color: Color(0xFFB42336),
                                      shape: BoxShape.circle),
                                ),
                            ],
                          ),
                        ),
                      );
                    },
                  ),
                ),
    );
  }
}