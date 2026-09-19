import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'profile_page.dart';
import 'report_detail_page.dart';
import 'notifications_page.dart';
import 'live_map_page.dart';
import '../services/incident_report_service.dart';
import '../services/notification_service.dart';
import 'widgets/app_ui.dart';

class OfficialHomePage extends StatefulWidget {
  const OfficialHomePage({
    super.key,
    this.currentUserId = 0,
    this.currentUserName = '',
    this.currentUserUsername = '',
    this.currentUserEmail = '',
    this.currentUserPhone = '',
    this.currentUserBarangay = '',
    this.currentAccountStatus = '',
    this.currentProfilePhotoUrl,
  });

  final int currentUserId;
  final String currentUserName,
      currentUserUsername,
      currentUserEmail,
      currentUserPhone,
      currentUserBarangay,
      currentAccountStatus;
  final String? currentProfilePhotoUrl;

  @override
  State<OfficialHomePage> createState() => _OfficialHomePageState();
}

class _OfficialHomePageState extends State<OfficialHomePage> {
  // --- State ---
  bool _isLoadingIncidents = false;
  late String? _profilePhotoUrl;

  String _selectedIncidentType = 'All Types';
  // null = all statuses; otherwise one of pending/reviewing/resolved.
  String? _selectedStatus;
  int _incidentPage = 0;
  static const int _rowsPerPage = 10;

  // Populated from the API via _fetchIncidents() — routed to this official's barangay.
  List<Map<String, dynamic>> _allIncidents = [];

  // --- Notifications state ---
  int _unreadCount = 0;
  Timer? _pollTimer;

  List<Map<String, dynamic>> get _filteredIncidents {
    return _allIncidents.where((incident) {
      final typeOk = _selectedIncidentType == 'All Types' ||
          incident['type'] == _selectedIncidentType;
      final statusOk = _selectedStatus == null ||
          incident['status'].toString().toLowerCase() == _selectedStatus;
      return typeOk && statusOk;
    }).toList();
  }

  List<String> get _incidentTypeOptions {
    final types = _allIncidents
        .map((incident) => incident['type']?.toString() ?? '')
        .where((type) => type.trim().isNotEmpty)
        .toSet()
        .toList()
      ..sort();
    return ['All Types', ...types];
  }

  List<Map<String, dynamic>> get _pagedIncidents {
    final start = _incidentPage * _rowsPerPage;
    if (start >= _filteredIncidents.length) return [];
    final end = start + _rowsPerPage > _filteredIncidents.length
        ? _filteredIncidents.length
        : start + _rowsPerPage;
    return _filteredIncidents.sublist(start, end);
  }

  int get _incidentPageCount {
    if (_filteredIncidents.isEmpty) return 1;
    return ((_filteredIncidents.length - 1) ~/ _rowsPerPage) + 1;
  }

  int _countWithStatus(String status) => _allIncidents
      .where((i) => i['status'].toString().toLowerCase() == status)
      .length;

  // Pending and reviewing reports still need someone to act on them.
  // Pending first, then oldest first, so the longest-waiting report is on top.
  List<Map<String, dynamic>> get _needsAction {
    final list = _allIncidents.where((i) {
      final s = i['status'].toString().toLowerCase();
      return s == 'pending' || s == 'reviewing';
    }).toList();
    list.sort((a, b) {
      final aPending = a['status'].toString().toLowerCase() == 'pending' ? 0 : 1;
      final bPending = b['status'].toString().toLowerCase() == 'pending' ? 0 : 1;
      if (aPending != bPending) return aPending - bPending;
      return (a['createdAt'] as DateTime).compareTo(b['createdAt'] as DateTime);
    });
    return list;
  }

  // --- Fetch from API ---
  Future<void> _fetchIncidents() async {
    setState(() => _isLoadingIncidents = true);
    try {
      final reports = await IncidentReportService.fetchBarangayIncidents(
        officialBarangay: widget.currentUserBarangay,
      );
      setState(() {
        _allIncidents = reports.map(_mapReportToCard).toList();
        _incidentPage = 0;
      });
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Failed to load incidents: $e')),
        );
      }
    } finally {
      if (mounted) setState(() => _isLoadingIncidents = false);
    }
  }

  Future<void> _refreshHome() async {
    await Future.wait([
      _fetchIncidents(),
      _pollNotifications(),
    ]);
  }

  // Normalizes a raw API report into the shape the card/detail UI expects.
  Map<String, dynamic> _mapReportToCard(Map<String, dynamic> r) {
    String field(List<String> keys, [String fallback = '—']) {
      for (final k in keys) {
        final v = r[k];
        if (v != null && v.toString().trim().isNotEmpty) return v.toString();
      }
      return fallback;
    }

    final createdAt =
        DateTime.tryParse(field(['created_at', 'submitted_at', 'datetime'], ''))?.toLocal();

    String timeAgo() {
      if (createdAt == null) return '';
      final diff = DateTime.now().difference(createdAt);
      if (diff.inMinutes < 1) return 'Just now';
      if (diff.inMinutes < 60) return '${diff.inMinutes} min${diff.inMinutes == 1 ? '' : 's'} ago';
      if (diff.inHours < 24) return '${diff.inHours} hour${diff.inHours == 1 ? '' : 's'} ago';
      return '${diff.inDays} day${diff.inDays == 1 ? '' : 's'} ago';
    }

    return {
      'id': field(['id']),
      'type': field(['category', 'type'], 'Incident'),
      'code': field(['reference_number', 'report_code', 'code', 'id']),
      'barangay': field(['assigned_barangay', 'barangay', 'manual_location'], widget.currentUserBarangay),
      'reporter': field(['reporter_name'], 'Anonymous'),
      'time': timeAgo(),
      'createdAt': createdAt ?? DateTime.fromMillisecondsSinceEpoch(0),
      'status': field(['status'], 'pending'),
      'report': r,
    };
  }

  void _openReportDetails(Map<String, dynamic> incident) {
    final report = incident['report'];
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (_) => ReportDetailPage(
          report: report is Map<String, dynamic> ? report : incident,
          showMapAction: true,
          canUpdateStatus: true,
          currentUserId: widget.currentUserId,
          onStatusUpdated: _fetchIncidents,
        ),
      ),
    );
  }

  String _statusLabel(String status) {
    switch (status.toLowerCase()) {
      case 'reviewing':
        return 'Reviewing';
      case 'resolved':
        return 'Resolved';
      case 'dismissed':
        return 'Dismissed';
      default:
        return 'Pending';
    }
  }

  Color _statusColor(String status) {
    switch (status.toLowerCase()) {
      case 'reviewing':
        return const Color(0xFF1976D2);
      case 'resolved':
        return const Color(0xFF388E3C);
      case 'dismissed':
        return const Color(0xFF757575);
      default:
        return const Color(0xFFF9A825);
    }
  }

  // Same icon/color language as the resident's Emergency Categories grid.
  ({IconData icon, Color color}) _categoryStyle(String type) {
    final t = type.toLowerCase();
    if (t.contains('fire')) return (icon: Icons.local_fire_department, color: const Color(0xFFE53935));
    if (t.contains('accident')) return (icon: Icons.car_crash, color: const Color(0xFFF9A825));
    if (t.contains('medical')) return (icon: Icons.favorite, color: const Color(0xFFE91E8C));
    if (t.contains('crime') || t.contains('theft')) return (icon: Icons.remove_moderator, color: const Color(0xFF7B1FA2));
    if (t.contains('traffic')) return (icon: Icons.traffic, color: const Color(0xFFE64A19));
    if (t.contains('disaster') || t.contains('flood')) return (icon: Icons.thunderstorm, color: const Color(0xFF1976D2));
    return (icon: Icons.report_outlined, color: kMuted);
  }

  // ─── Live Map ───────────────────────────────────────────────────────────
  // Shows every incident currently loaded for this official's barangay
  // (unfiltered by the type dropdown — the map is meant to give the full
  // picture) as pins on an OpenStreetMap view.
  void _openLiveMap() {
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (_) => LiveMapPage(
          barangay: widget.currentUserBarangay,
          incidents: _allIncidents,
          currentUserId: widget.currentUserId,
          onStatusUpdated: _fetchIncidents,
        ),
      ),
    );
  }

  void _openProfile({bool scrollToHotlines = false}) {
    Navigator.push(context, MaterialPageRoute(builder: (_) => ProfilePage(
      userId: widget.currentUserId,
      fullName: widget.currentUserName,
      username: widget.currentUserUsername,
      email: widget.currentUserEmail,
      phoneNumber: widget.currentUserPhone,
      barangay: widget.currentUserBarangay,
      accountStatus: widget.currentAccountStatus,
      profilePhotoUrl: _profilePhotoUrl,
      roleLabel: 'Barangay Official',
      scrollToHotlines: scrollToHotlines,
      onPhotoUpdated: (url) => setState(() => _profilePhotoUrl = url),
    )));
  }

  // ─── Notifications ──────────────────────────────────────────────────────
  void _startNotificationPolling() {
    _pollNotifications(); // fire immediately so the badge isn't stale on open
    _pollTimer = Timer.periodic(const Duration(seconds: 5), (_) {
      _pollNotifications();
    });
  }

  Future<void> _pollNotifications() async {
    try {
      final data = await NotificationService.fetchNotifications(
        widget.currentUserBarangay,
        userId: widget.currentUserId,
      );
      final unreadCount = data['unread_count'] as int;

      if (!mounted) return;
      setState(() {
        _unreadCount = unreadCount;
      });
    } catch (_) {
      // Silent failure — polling just tries again in 5s. Surfacing a
      // SnackBar every 5s on a flaky connection would be worse than
      // a stale badge.
    }
  }

  void _openNotificationsPage() async {
    await Navigator.push(
      context,
      MaterialPageRoute(builder: (_) => NotificationsPage(
        barangay: widget.currentUserBarangay,
        userId: widget.currentUserId,
        canUpdateStatus: true,
      )),
    );
    // Refresh the badge in case notifications were read on that screen.
    _pollNotifications();
    _fetchIncidents();
  }

  @override
  void initState() {
    super.initState();
    _profilePhotoUrl = widget.currentProfilePhotoUrl;
    _fetchIncidents();
    _startNotificationPolling();
  }

  @override
  void dispose() {
    _pollTimer?.cancel();
    super.dispose();
  }

  Future<bool> _confirmExit() async {
    final shouldExit = await showDialog<bool>(context: context, builder: (dialogContext) => Dialog(
      insetPadding: const EdgeInsets.symmetric(horizontal: 28), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(28)),
      child: Padding(padding: const EdgeInsets.fromLTRB(24, 24, 24, 20), child: Column(mainAxisSize: MainAxisSize.min, children: [
        Container(width: 56, height: 56, decoration: const BoxDecoration(color: Color(0xFFFFE9EC), shape: BoxShape.circle), child: const Icon(Icons.exit_to_app_rounded, color: Color(0xFFB42336), size: 30)),
        const SizedBox(height: 18), const Text('Exit ResQ-Lipa?', style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: Color(0xFF1F2937))), const SizedBox(height: 8),
        const Text('Are you sure you want to exit the app?', textAlign: TextAlign.center, style: TextStyle(color: Color(0xFF64748B), height: 1.4)), const SizedBox(height: 24),
        SizedBox(width: double.infinity, height: 48, child: FilledButton(onPressed: () => Navigator.pop(dialogContext, true), style: FilledButton.styleFrom(backgroundColor: const Color(0xFFB42336), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14))), child: const Text('Exit app', style: TextStyle(fontWeight: FontWeight.w700)))),
        const SizedBox(height: 8), TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: const Text('Stay on home page')),
      ])),
    ));
    return shouldExit ?? false;
  }

  @override
  Widget build(BuildContext context) {
    return AnnotatedRegion<SystemUiOverlayStyle>(
      // Same as the resident home: the header gradient runs under the status bar.
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
      ),
      // ignore: deprecated_member_use
      child: WillPopScope(
        onWillPop: _confirmExit,
        child: Scaffold(
          backgroundColor: kPageBg,
          body: Column(
            children: [
              _buildHeader(),
              Expanded(
                child: SafeArea(
                  top: false,
                  child: RefreshIndicator(
                    onRefresh: _refreshHome,
                    color: kBrandRed,
                    child: SingleChildScrollView(
                      physics: const AlwaysScrollableScrollPhysics(),
                      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          _buildInfoCards(),
                          const SizedBox(height: 16),
                          _buildStatusOverview(),
                          const SizedBox(height: 20),
                          _buildIncidentList(),
                          const SizedBox(height: 20),
                        ],
                      ),
                    ),
                  ),
                ),
              ),
              _buildBottomBar(),
            ],
          ),
        ),
      ),
    );
  }

  // ─── Header ────────────────────────────────────────────────────────────────
  Widget _buildHeader() {
    return Container(
      decoration: const BoxDecoration(gradient: LinearGradient(colors: [kBrandDark, kBrandRed])),
      padding: EdgeInsets.fromLTRB(16, MediaQuery.of(context).padding.top + 12, 16, 12),
      child: Row(
        children: [
          Container(width: 40, height: 40, padding: const EdgeInsets.all(2), decoration: const BoxDecoration(color: Color(0x33FFFFFF), shape: BoxShape.circle), child: ClipOval(child: Image.asset('assets/images/LC_logo.jpg', fit: BoxFit.cover))),
          const SizedBox(width: 8),
          const Column(crossAxisAlignment: CrossAxisAlignment.start, children: [Text('ResQ-Lipa', style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800)), Text('Barangay official portal', style: TextStyle(color: Color(0xFFEFCAD0), fontSize: 11))]),
          const Spacer(),
          IconButton(
            onPressed: _openNotificationsPage,
            icon: Stack(
              clipBehavior: Clip.none,
              children: [
                const Icon(Icons.notifications_outlined, color: Colors.white, size: 26),
                if (_unreadCount > 0)
                  Positioned(
                    top: -4,
                    right: -6,
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 1),
                      constraints: const BoxConstraints(minWidth: 16, minHeight: 16),
                      decoration: const BoxDecoration(
                        color: Colors.orange,
                        shape: BoxShape.circle,
                      ),
                      child: Center(
                        child: Text(
                          _unreadCount > 99 ? '99+' : '$_unreadCount',
                          textAlign: TextAlign.center,
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 9,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ),
                    ),
                  ),
              ],
            ),
          ),
          IconButton(
            onPressed: _openProfile,
            icon: const Icon(Icons.person_outline, color: Colors.white, size: 26),
          ),
        ],
      ),
    );
  }

  // ─── Info Cards ────────────────────────────────────────────────────────────
  // Styled like the resident's "Current Location" card.
  Widget _buildInfoCards() {
    final barangay = widget.currentUserBarangay.trim();
    final display = barangay.isEmpty
        ? 'No assigned barangay'
        : '${barangay.toLowerCase().startsWith('barangay') ? barangay : 'Barangay $barangay'}, Lipa City';

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      decoration: heroCardDecoration(),
      child: Row(
        children: [
          const Icon(Icons.assignment_ind_outlined, color: Colors.white70, size: 18),
          const SizedBox(width: 8),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('Assigned Barangay',
                    style: TextStyle(color: Colors.white70, fontSize: 11, fontWeight: FontWeight.w500)),
                const SizedBox(height: 2),
                Text(display,
                    style: const TextStyle(color: Colors.white, fontSize: 14, fontWeight: FontWeight.bold)),
              ],
            ),
          ),
          IconButton(
            onPressed: _isLoadingIncidents ? null : _refreshHome,
            icon: const Icon(Icons.refresh, color: Colors.white70, size: 18),
            tooltip: 'Refresh incidents',
            padding: EdgeInsets.zero,
            constraints: const BoxConstraints(),
          ),
        ],
      ),
    );
  }

  // ─── Status overview ───────────────────────────────────────────────────────
  // Tapping a tile filters the incident list to that status; tapping it again clears it.
  Widget _buildStatusOverview() {
    Widget tile(String status, IconData icon) {
      final color = _statusColor(status);
      final selected = _selectedStatus == status;
      return Expanded(
        child: InkWell(
          borderRadius: BorderRadius.circular(14),
          onTap: () => setState(() {
            _selectedStatus = selected ? null : status;
            _incidentPage = 0;
          }),
          child: AnimatedContainer(
            duration: const Duration(milliseconds: 150),
            padding: const EdgeInsets.symmetric(vertical: 12),
            decoration: BoxDecoration(
              color: selected ? color.withOpacity(0.12) : Colors.transparent,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: selected ? color : Colors.transparent),
            ),
            child: Column(
              children: [
                Container(
                  width: 40,
                  height: 40,
                  decoration: BoxDecoration(color: color.withOpacity(0.15), shape: BoxShape.circle),
                  child: Icon(icon, color: color, size: 20),
                ),
                const SizedBox(height: 6),
                Text('${_countWithStatus(status)}',
                    style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: kInk)),
                Text(_statusLabel(status), style: const TextStyle(fontSize: 12, color: Color(0xFF333333))),
              ],
            ),
          ),
        ),
      );
    }

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: cardDecoration(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text('Incident Overview',
              style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold, color: kInk)),
          const SizedBox(height: 12),
          Row(children: [
            tile('pending', Icons.hourglass_top_outlined),
            const SizedBox(width: 8),
            tile('reviewing', Icons.rate_review_outlined),
            const SizedBox(width: 8),
            tile('resolved', Icons.check_circle_outline),
          ]),
        ],
      ),
    );
  }

  Widget _filterDropdown({
    required String value,
    required List<String> items,
    required ValueChanged<String?> onChanged,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12),
      decoration: BoxDecoration(
        border: Border.all(color: const Color(0xFFE2E8F0)),
        borderRadius: BorderRadius.circular(12),
        color: const Color(0xFFF8FAFC),
      ),
      child: DropdownButtonHideUnderline(
        child: DropdownButton<String>(
          value: value,
          isExpanded: true,
          icon: const Icon(Icons.keyboard_arrow_down, size: 18, color: Colors.grey),
          style: const TextStyle(fontSize: 13, color: Color(0xFF333333)),
          items: items
              .map((item) => DropdownMenuItem(value: item, child: Text(item)))
              .toList(),
          onChanged: onChanged,
        ),
      ),
    );
  }

  // ─── Incident List ─────────────────────────────────────────────────────────
  Widget _buildIncidentList() {
    final incidents = _filteredIncidents;
    final pagedIncidents = _pagedIncidents;
    final hasFilter = _selectedStatus != null || _selectedIncidentType != 'All Types';

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(16),
      decoration: cardDecoration(),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text('Barangay Incidents',
                  style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold, color: kInk)),
              GestureDetector(
                onTap: _openLiveMap,
                child: const Text('View Map',
                    style: TextStyle(fontSize: 13, color: Color(0xFFB71C1C), fontWeight: FontWeight.w500)),
              ),
            ],
          ),
          const SizedBox(height: 12),
          _filterDropdown(
            value: _selectedIncidentType,
            items: _incidentTypeOptions,
            onChanged: (val) => setState(() {
              _selectedIncidentType = val!;
              _incidentPage = 0;
            }),
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              Expanded(
                child: Text(
                  'Showing ${incidents.length} of ${_allIncidents.length} incidents'
                  '${_selectedStatus != null ? ' · ${_statusLabel(_selectedStatus!)}' : ''}',
                  style: const TextStyle(fontSize: 12, color: kMuted),
                ),
              ),
              if (hasFilter)
                GestureDetector(
                  onTap: () => setState(() {
                    _selectedStatus = null;
                    _selectedIncidentType = 'All Types';
                    _incidentPage = 0;
                  }),
                  child: const Text('Clear filters',
                      style: TextStyle(fontSize: 12, color: Color(0xFFB71C1C), fontWeight: FontWeight.w600)),
                ),
            ],
          ),
          const SizedBox(height: 4),
          if (_isLoadingIncidents)
            const Center(
              child: Padding(
                padding: EdgeInsets.symmetric(vertical: 30),
                child: CircularProgressIndicator(color: Color(0xFFB71C1C)),
              ),
            )
          else if (incidents.isEmpty)
            const Center(
              child: Padding(
                padding: EdgeInsets.symmetric(vertical: 30),
                child: Text('No incidents found.', style: TextStyle(color: Colors.grey)),
              ),
            )
          else ...[
            ListView.separated(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              itemCount: pagedIncidents.length,
              separatorBuilder: (_, __) => const Divider(height: 1),
              itemBuilder: (context, index) => _buildIncidentRow(pagedIncidents[index]),
            ),
            if (_incidentPageCount > 1) ...[
              const Divider(height: 1),
              _buildPaginationControls(
                totalRows: incidents.length,
                currentPage: _incidentPage,
                pageCount: _incidentPageCount,
                onPrevious: _incidentPage == 0 ? null : () => setState(() => _incidentPage--),
                onNext: _incidentPage >= _incidentPageCount - 1 ? null : () => setState(() => _incidentPage++),
              ),
            ],
          ],
        ],
      ),
    );
  }

  Widget _buildPaginationControls({
    required int totalRows,
    required int currentPage,
    required int pageCount,
    required VoidCallback? onPrevious,
    required VoidCallback? onNext,
  }) {
    final start = totalRows == 0 ? 0 : currentPage * _rowsPerPage + 1;
    final pageEnd = currentPage * _rowsPerPage + _rowsPerPage;
    final end = pageEnd > totalRows ? totalRows : pageEnd;

    return Padding(
      padding: const EdgeInsets.only(top: 4),
      child: Row(
        children: [
          Expanded(
            child: Text('$start–$end of $totalRows', style: const TextStyle(fontSize: 12, color: Colors.grey)),
          ),
          IconButton(tooltip: 'Previous page', onPressed: onPrevious, icon: const Icon(Icons.chevron_left)),
          Text('${currentPage + 1} / $pageCount', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
          IconButton(tooltip: 'Next page', onPressed: onNext, icon: const Icon(Icons.chevron_right)),
        ],
      ),
    );
  }

  // List row in the same style as the resident's "My Recent Reports".
  Widget _buildIncidentRow(Map<String, dynamic> incident) {
    final status = incident['status']?.toString() ?? 'pending';
    final statusColor = _statusColor(status);
    final style = _categoryStyle(incident['type'].toString());

    return InkWell(
      onTap: () => _openReportDetails(incident),
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 12),
        child: Row(
          children: [
            Container(
              width: 42,
              height: 42,
              decoration: BoxDecoration(color: style.color.withOpacity(0.15), shape: BoxShape.circle),
              child: Icon(style.icon, color: style.color, size: 20),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(incident['type'],
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14, color: kInk)),
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                        decoration: BoxDecoration(
                          color: statusColor.withOpacity(0.12),
                          borderRadius: BorderRadius.circular(999),
                        ),
                        child: Text(_statusLabel(status),
                            style: TextStyle(color: statusColor, fontSize: 11, fontWeight: FontWeight.w800)),
                      ),
                    ],
                  ),
                  const SizedBox(height: 4),
                  Row(
                    children: [
                      Text(incident['code'], style: const TextStyle(fontSize: 12, color: Colors.grey)),
                      const SizedBox(width: 6),
                      const Icon(Icons.location_on_outlined, size: 12, color: Colors.grey),
                      const SizedBox(width: 2),
                      Expanded(
                        child: Text(incident['barangay'],
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontSize: 12, color: Colors.grey)),
                      ),
                    ],
                  ),
                  const SizedBox(height: 2),
                  Text('${incident['reporter']}  •  ${incident['time']}',
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 11, color: Colors.grey)),
                ],
              ),
            ),
            const SizedBox(width: 4),
            const Icon(Icons.chevron_right, color: Color(0xFFCBD5E1)),
          ],
        ),
      ),
    );
  }

  // ─── Respond queue (center button) ─────────────────────────────────────────
  // The official's main action: jump straight to the reports that still need a response.
  Future<void> _openRespondQueue() async {
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
      builder: (sheetContext) {
        final queue = _needsAction;
        return DraggableScrollableSheet(
          expand: false,
          initialChildSize: queue.isEmpty ? 0.35 : 0.6,
          minChildSize: 0.3,
          maxChildSize: 0.9,
          builder: (context, controller) => Column(
            children: [
              const SizedBox(height: 10),
              Container(width: 40, height: 4, decoration: BoxDecoration(color: const Color(0xFFE2E8F0), borderRadius: BorderRadius.circular(2))),
              Padding(
                padding: const EdgeInsets.fromLTRB(20, 16, 20, 4),
                child: Row(
                  children: [
                    Container(
                      width: 40,
                      height: 40,
                      decoration: const BoxDecoration(color: Color(0xFFFFE9EC), shape: BoxShape.circle),
                      child: const Icon(Icons.emergency_share_rounded, color: kBrandRed, size: 22),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('Needs Response', style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: kInk)),
                          Text(
                            queue.isEmpty
                                ? 'Nothing waiting right now'
                                : '${queue.length} report${queue.length == 1 ? '' : 's'} · longest-waiting first',
                            style: const TextStyle(fontSize: 12, color: kMuted),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const Divider(height: 20),
              Expanded(
                child: queue.isEmpty
                    ? const Center(
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Icon(Icons.verified_outlined, color: Color(0xFF388E3C), size: 40),
                            SizedBox(height: 8),
                            Text('All caught up.', style: TextStyle(color: kMuted, fontWeight: FontWeight.w600)),
                          ],
                        ),
                      )
                    : ListView.separated(
                        controller: controller,
                        padding: const EdgeInsets.symmetric(horizontal: 16),
                        itemCount: queue.length,
                        separatorBuilder: (_, __) => const Divider(height: 1),
                        itemBuilder: (_, i) => _buildIncidentRow(queue[i]),
                      ),
              ),
            ],
          ),
        );
      },
    );
  }

  // ─── Bottom Bar — same layout as the resident's, with Respond in the middle ─
  Widget _buildBottomBar() {
    final pendingCount = _needsAction.length;
    return Container(
      height: 78,
      decoration: const BoxDecoration(color: Colors.white, border: Border(top: BorderSide(color: Color(0xFFE2E8F0)))),
      child: Row(mainAxisAlignment: MainAxisAlignment.spaceEvenly, children: [
        IconButton(tooltip: 'Live Map', icon: const Icon(Icons.map_outlined, color: kMuted), onPressed: _openLiveMap),
        Transform.translate(
          offset: const Offset(0, -20),
          child: Stack(
            clipBehavior: Clip.none,
            children: [
              Material(
                color: kBrandRed,
                elevation: 6,
                shape: const CircleBorder(),
                child: IconButton(
                  tooltip: 'Respond to reports',
                  iconSize: 30,
                  padding: const EdgeInsets.all(18),
                  icon: const Icon(Icons.emergency_share_rounded, color: Colors.white),
                  onPressed: _openRespondQueue,
                ),
              ),
              if (pendingCount > 0)
                Positioned(
                  top: -2,
                  right: -2,
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 2),
                    constraints: const BoxConstraints(minWidth: 20, minHeight: 20),
                    decoration: BoxDecoration(
                      color: Colors.orange,
                      borderRadius: BorderRadius.circular(10),
                      border: Border.all(color: Colors.white, width: 2),
                    ),
                    child: Text(
                      pendingCount > 99 ? '99+' : '$pendingCount',
                      textAlign: TextAlign.center,
                      style: const TextStyle(color: Colors.white, fontSize: 10, fontWeight: FontWeight.w800),
                    ),
                  ),
                ),
            ],
          ),
        ),
        IconButton(
          tooltip: 'Hotlines',
          icon: const Icon(Icons.phone_in_talk_outlined, color: kMuted),
          onPressed: () => _openProfile(scrollToHotlines: true),
        ),
      ]),
    );
  }
}
