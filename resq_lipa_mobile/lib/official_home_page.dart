import 'package:flutter/material.dart';
import 'profile_page.dart';

class OfficialHomePage extends StatefulWidget {
  const OfficialHomePage({super.key, this.currentUserId = 0, this.currentUserName = '', this.currentUserUsername = '', this.currentUserEmail = '', this.currentUserPhone = '', this.currentUserBarangay = '', this.currentAccountStatus = '', this.currentProfilePhotoUrl});
  final int currentUserId;
  final String currentUserName, currentUserUsername, currentUserEmail, currentUserPhone, currentUserBarangay, currentAccountStatus;
  final String? currentProfilePhotoUrl;

  @override
  State<OfficialHomePage> createState() => _OfficialHomePageState();
}

class _OfficialHomePageState extends State<OfficialHomePage> {
  // --- State ---
  String _currentLocation = 'Barangay Balete, Lipa City';
  String _accountType = 'Barangay Official';
  bool _isLoadingIncidents = false;
  late String? _profilePhotoUrl;

  String _selectedStatus = 'All Status';
  String _selectedPriority = 'All Priority';

  final List<String> _statusOptions = [
    'All Status',
    'Pending',
    'Responding',
    'Resolved',
    'Active',
  ];

  final List<String> _priorityOptions = [
    'All Priority',
    'High',
    'Medium',
    'Low',
  ];

  // Dummy incidents — replace with API response
  List<Map<String, dynamic>> _allIncidents = [
    {
      'type': 'Fire',
      'code': 'RQL-2026-0547',
      'barangay': 'Balete',
      'reporter': 'Juan Dela Cruz',
      'time': '10 mins ago',
      'status': 'Responding',
      'priority': 'High',
    },
    {
      'type': 'Accident',
      'code': 'RQL-2026-0546',
      'barangay': 'Balete',
      'reporter': 'Maria Santos',
      'time': '25 mins ago',
      'status': 'Pending',
      'priority': 'Medium',
    },
    {
      'type': 'Medical',
      'code': 'RQL-2026-0545',
      'barangay': 'Balete',
      'reporter': 'Pedro Reyes',
      'time': '45 mins ago',
      'status': 'Responding',
      'priority': 'High',
    },
    {
      'type': 'Traffic',
      'code': 'RQL-2026-0544',
      'barangay': 'Balete',
      'reporter': 'Ana Garcia',
      'time': '1 hour ago',
      'status': 'Pending',
      'priority': 'Low',
    },
    {
      'type': 'Crime',
      'code': 'RQL-2026-0543',
      'barangay': 'Balete',
      'reporter': 'Carlos Mendoza',
      'time': '2 hours ago',
      'status': 'Resolved',
      'priority': 'High',
    },
    {
      'type': 'Fire',
      'code': 'RQL-2026-0542',
      'barangay': 'Balete',
      'reporter': 'Luis Torres',
      'time': '3 hours ago',
      'status': 'Active',
      'priority': 'High',
    },
  ];

  List<Map<String, dynamic>> get _filteredIncidents {
    return _allIncidents.where((incident) {
      final statusMatch = _selectedStatus == 'All Status' ||
          incident['status'] == _selectedStatus;
      final priorityMatch = _selectedPriority == 'All Priority' ||
          incident['priority'] == _selectedPriority;
      return statusMatch && priorityMatch;
    }).toList();
  }

  // --- Fetch from API (wire up later) ---
  Future<void> _fetchIncidents() async {
    setState(() => _isLoadingIncidents = true);
    try {
      // TODO: Replace with actual API call
      // final incidents = await ApiService.getBarangayIncidents();
      // setState(() => _allIncidents = incidents);
      await Future.delayed(const Duration(milliseconds: 600));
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

  // --- Update incident status (wire up later) ---
  Future<void> _handleUpdate(Map<String, dynamic> incident) async {
    // TODO: Show update dialog and call ApiService.updateIncidentStatus()
    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (context) => _buildUpdateSheet(incident),
    );
  }

  @override
  void initState() {
    super.initState();
    _profilePhotoUrl = widget.currentProfilePhotoUrl;
    _fetchIncidents();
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

  // --- Status color ---
  Color _statusColor(String status) {
    switch (status) {
      case 'Responding':
        return const Color(0xFF1976D2);
      case 'Pending':
        return const Color(0xFFF9A825);
      case 'Resolved':
        return const Color(0xFF388E3C);
      case 'Active':
        return const Color(0xFFE64A19);
      default:
        return Colors.grey;
    }
  }

  // --- Priority color ---
  Color _priorityColor(String priority) {
    switch (priority) {
      case 'High':
        return const Color(0xFFB71C1C);
      case 'Medium':
        return const Color(0xFFF9A825);
      case 'Low':
        return const Color(0xFF388E3C);
      default:
        return Colors.grey;
    }
  }

  @override
  Widget build(BuildContext context) {
    return WillPopScope(
      onWillPop: _confirmExit,
      child: Scaffold(
      backgroundColor: const Color(0xFFF2F2F2),
      body: SafeArea(
        child: Column(
          children: [
            _buildHeader(),
            Expanded(
              child: SingleChildScrollView(
                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    _buildInfoCards(),
                    const SizedBox(height: 16),
                    _buildFilterCard(),
                    const SizedBox(height: 16),
                    _buildIncidentList(),
                    const SizedBox(height: 16),
                  ],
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
      decoration: const BoxDecoration(gradient: LinearGradient(colors: [Color(0xFF7F1024), Color(0xFFB42336)])),
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      child: Row(
        children: [
          Container(width: 40, height: 40, padding: const EdgeInsets.all(2), decoration: const BoxDecoration(color: Color(0x33FFFFFF), shape: BoxShape.circle), child: ClipOval(child: Image.asset('assets/images/LC_logo.jpg', fit: BoxFit.cover))),
          const SizedBox(width: 8),
          const Text('ResQ-Lipa', style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800)),
          const Spacer(),
          IconButton(
            onPressed: () {
              // TODO: Navigator.push to NotificationsPage
            },
            icon: Stack(
              clipBehavior: Clip.none,
              children: [
                const Icon(Icons.notifications_outlined, color: Colors.white, size: 26),
                Positioned(
                  top: -2,
                  right: -2,
                  child: Container(
                    width: 10,
                    height: 10,
                    decoration: const BoxDecoration(
                      color: Colors.orange,
                      shape: BoxShape.circle,
                    ),
                  ),
                ),
              ],
            ),
          ),
          IconButton(
            onPressed: () {
              Navigator.push(context, MaterialPageRoute(builder: (_) => ProfilePage(
                userId: widget.currentUserId,
                fullName: widget.currentUserName,
                username: widget.currentUserUsername,
                email: widget.currentUserEmail,
                phoneNumber: widget.currentUserPhone,
                barangay: widget.currentUserBarangay,
                accountStatus: widget.currentAccountStatus,
                profilePhotoUrl: _profilePhotoUrl,
                onPhotoUpdated: (url) => setState(() => _profilePhotoUrl = url),
              )));
            },
            icon: const Icon(Icons.person_outline, color: Colors.white, size: 26),
          ),
          IconButton(
            onPressed: () {
              // TODO: Show location picker or map
            },
            icon: const Icon(Icons.location_on_outlined, color: Colors.white, size: 26),
          ),
        ],
      ),
    );
  }

  // ─── Info Cards ────────────────────────────────────────────────────────────
  Widget _buildInfoCards() {
    return Column(
      children: [
        _infoCard(
          icon: Icons.location_on_outlined,
          label: 'Current Location',
          value: _currentLocation,
        ),
        const SizedBox(height: 10),
        _infoCard(
          icon: Icons.shield_outlined,
          label: 'Account Type',
          value: _accountType,
        ),
      ],
    );
  }

  Widget _infoCard({
    required IconData icon,
    required String label,
    required String value,
  }) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      decoration: BoxDecoration(
        color: const Color(0xFFB71C1C).withOpacity(0.85),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Row(
        children: [
          Icon(icon, color: Colors.white70, size: 18),
          const SizedBox(width: 8),
          Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(label,
                  style: const TextStyle(
                      color: Colors.white70,
                      fontSize: 11,
                      fontWeight: FontWeight.w500)),
              const SizedBox(height: 2),
              Text(value,
                  style: const TextStyle(
                      color: Colors.white,
                      fontSize: 14,
                      fontWeight: FontWeight.bold)),
            ],
          ),
        ],
      ),
    );
  }

  // ─── Filter Card ───────────────────────────────────────────────────────────
  Widget _buildFilterCard() {
    final filtered = _filteredIncidents;
    final total = _allIncidents.length;

    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('Filter Incidents',
                      style: TextStyle(
                          fontWeight: FontWeight.bold,
                          fontSize: 14,
                          color: Color(0xFF1A2B4A))),
                  Text(
                    'Barangay Balete',
                    style: TextStyle(fontSize: 12, color: Colors.grey[600]),
                  ),
                ],
              ),
              const Icon(Icons.filter_list, color: Colors.grey),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text('Status',
                        style: TextStyle(fontSize: 12, color: Colors.grey)),
                    const SizedBox(height: 4),
                    _filterDropdown(
                      value: _selectedStatus,
                      items: _statusOptions,
                      onChanged: (val) =>
                          setState(() => _selectedStatus = val!),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text('Priority',
                        style: TextStyle(fontSize: 12, color: Colors.grey)),
                    const SizedBox(height: 4),
                    _filterDropdown(
                      value: _selectedPriority,
                      items: _priorityOptions,
                      onChanged: (val) =>
                          setState(() => _selectedPriority = val!),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Text(
            'Showing ${filtered.length} of $total incidents',
            style: const TextStyle(
                fontSize: 12,
                color: Color(0xFF1976D2),
                fontWeight: FontWeight.w500),
          ),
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
      padding: const EdgeInsets.symmetric(horizontal: 10),
      decoration: BoxDecoration(
        border: Border.all(color: const Color(0xFFE0E0E0)),
        borderRadius: BorderRadius.circular(8),
        color: const Color(0xFFF5F5F5),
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

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            const Text('Barangay Incidents',
                style: TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF1A2B4A))),
            GestureDetector(
              onTap: () {
                // TODO: Navigator.push to LiveMapPage
              },
              child: const Text('View Map',
                  style: TextStyle(
                      fontSize: 13,
                      color: Color(0xFF1976D2),
                      fontWeight: FontWeight.w500)),
            ),
          ],
        ),
        const SizedBox(height: 12),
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
              child: Text('No incidents found.',
                  style: TextStyle(color: Colors.grey)),
            ),
          )
        else
          ListView.separated(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            itemCount: incidents.length,
            separatorBuilder: (_, __) => const SizedBox(height: 10),
            itemBuilder: (context, index) =>
                _buildIncidentCard(incidents[index]),
          ),
      ],
    );
  }

  Widget _buildIncidentCard(Map<String, dynamic> incident) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.04),
            blurRadius: 6,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Row 1: type + priority + status
          Row(
            children: [
              Expanded(
                child: Text(incident['type'],
                    style: const TextStyle(
                        fontWeight: FontWeight.bold,
                        fontSize: 15,
                        color: Color(0xFF1A2B4A))),
              ),
              _badge(incident['priority'], _priorityColor(incident['priority'])),
              const SizedBox(width: 6),
              _badge(incident['status'], _statusColor(incident['status'])),
            ],
          ),
          const SizedBox(height: 6),
          // Row 2: code + location
          Row(
            children: [
              Text(incident['code'],
                  style: const TextStyle(fontSize: 12, color: Colors.grey)),
              const SizedBox(width: 6),
              const Icon(Icons.location_on_outlined,
                  size: 12, color: Colors.grey),
              const SizedBox(width: 2),
              Text(incident['barangay'],
                  style: const TextStyle(fontSize: 12, color: Colors.grey)),
            ],
          ),
          const SizedBox(height: 6),
          // Row 3: reporter + time + update button
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                'Reporter: ${incident['reporter']}  •  ${incident['time']}',
                style: const TextStyle(fontSize: 11, color: Colors.grey),
              ),
              SizedBox(
                height: 32,
                child: ElevatedButton.icon(
                  onPressed: () => _handleUpdate(incident),
                  icon: const Icon(Icons.edit, size: 13),
                  label: const Text('Update',
                      style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF1976D2),
                    foregroundColor: Colors.white,
                    padding: const EdgeInsets.symmetric(horizontal: 12),
                    shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(8)),
                    elevation: 0,
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _badge(String label, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: color.withOpacity(0.12),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: color.withOpacity(0.4)),
      ),
      child: Text(label,
          style: TextStyle(
              fontSize: 10,
              fontWeight: FontWeight.w600,
              color: color)),
    );
  }

  // ─── Update Bottom Sheet ───────────────────────────────────────────────────
  Widget _buildUpdateSheet(Map<String, dynamic> incident) {
    String selectedStatus = incident['status'];
    String selectedPriority = incident['priority'];
    bool isUpdating = false;

    return StatefulBuilder(
      builder: (context, setSheetState) {
        return Padding(
          padding: EdgeInsets.only(
            left: 20,
            right: 20,
            top: 20,
            bottom: MediaQuery.of(context).viewInsets.bottom + 20,
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text('Update ${incident['code']}',
                      style: const TextStyle(
                          fontWeight: FontWeight.bold,
                          fontSize: 16,
                          color: Color(0xFF1A2B4A))),
                  IconButton(
                    icon: const Icon(Icons.close),
                    onPressed: () => Navigator.pop(context),
                  ),
                ],
              ),
              const SizedBox(height: 4),
              Text(incident['type'],
                  style: const TextStyle(color: Colors.grey, fontSize: 13)),
              const SizedBox(height: 16),
              const Text('Status',
                  style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: Color(0xFF333333))),
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                children: ['Pending', 'Responding', 'Active', 'Resolved']
                    .map((s) => ChoiceChip(
                          label: Text(s),
                          selected: selectedStatus == s,
                          selectedColor:
                              _statusColor(s).withOpacity(0.2),
                          labelStyle: TextStyle(
                            color: selectedStatus == s
                                ? _statusColor(s)
                                : Colors.grey,
                            fontWeight: FontWeight.w600,
                            fontSize: 12,
                          ),
                          onSelected: (_) =>
                              setSheetState(() => selectedStatus = s),
                        ))
                    .toList(),
              ),
              const SizedBox(height: 16),
              const Text('Priority',
                  style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: Color(0xFF333333))),
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                children: ['Low', 'Medium', 'High']
                    .map((p) => ChoiceChip(
                          label: Text(p),
                          selected: selectedPriority == p,
                          selectedColor:
                              _priorityColor(p).withOpacity(0.2),
                          labelStyle: TextStyle(
                            color: selectedPriority == p
                                ? _priorityColor(p)
                                : Colors.grey,
                            fontWeight: FontWeight.w600,
                            fontSize: 12,
                          ),
                          onSelected: (_) =>
                              setSheetState(() => selectedPriority = p),
                        ))
                    .toList(),
              ),
              const SizedBox(height: 20),
              SizedBox(
                width: double.infinity,
                height: 48,
                child: ElevatedButton(
                  onPressed: isUpdating
                      ? null
                      : () async {
                          setSheetState(() => isUpdating = true);
                          try {
                            // TODO: Call ApiService.updateIncident(
                            //   code: incident['code'],
                            //   status: selectedStatus,
                            //   priority: selectedPriority,
                            // );
                            await Future.delayed(
                                const Duration(milliseconds: 600));

                            // Update local state
                            setState(() {
                              final idx = _allIncidents.indexWhere(
                                  (i) => i['code'] == incident['code']);
                              if (idx != -1) {
                                _allIncidents[idx]['status'] = selectedStatus;
                                _allIncidents[idx]['priority'] = selectedPriority;
                              }
                            });

                            if (context.mounted) {
                              Navigator.pop(context);
                              ScaffoldMessenger.of(context).showSnackBar(
                                const SnackBar(
                                  content: Text('Incident updated successfully!'),
                                  backgroundColor: Color(0xFF388E3C),
                                ),
                              );
                            }
                          } catch (e) {
                            if (context.mounted) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(content: Text('Update failed: $e')),
                              );
                            }
                          } finally {
                            setSheetState(() => isUpdating = false);
                          }
                        },
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFFB71C1C),
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12)),
                  ),
                  child: isUpdating
                      ? const SizedBox(
                          width: 20,
                          height: 20,
                          child: CircularProgressIndicator(
                              color: Colors.white, strokeWidth: 2.5),
                        )
                      : const Text('Save Changes',
                          style: TextStyle(
                              fontWeight: FontWeight.bold, fontSize: 15)),
                ),
              ),
            ],
          ),
        );
      },
    );
  }
  

  // ─── Bottom Bar ────────────────────────────────────────────────────────────
  Widget _buildBottomBar() {
    return Container(
      decoration: const BoxDecoration(
        color: Colors.white,
        border: Border(top: BorderSide(color: Color(0xFFE0E0E0))),
      ),
      padding: const EdgeInsets.symmetric(vertical: 10),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceEvenly,
        children: [
          _bottomBarItem(
            icon: Icons.map_outlined,
            label: 'Live Map',
            sublabel: 'Track incidents',
            onTap: () {
              // TODO: Navigator.push to LiveMapPage
            },
          ),
          _bottomBarItem(
            icon: Icons.phone_outlined,
            label: 'Hotlines',
            sublabel: 'Emergency contacts',
            iconColor: const Color(0xFF388E3C),
            onTap: () {
              // TODO: Navigator.push to HotlinesPage
            },
          ),
        ],
      ),
    );
  }

  Widget _bottomBarItem({
    required IconData icon,
    required String label,
    required String sublabel,
    required VoidCallback onTap,
    Color iconColor = const Color(0xFF1A2B4A),
  }) {
    return GestureDetector(
      onTap: onTap,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, color: iconColor, size: 28),
          const SizedBox(height: 4),
          Text(label,
              style: const TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.bold,
                  color: Color(0xFF1A2B4A))),
          Text(sublabel,
              style: const TextStyle(fontSize: 10, color: Color(0xFF5B8DB8))),
        ],
      ),
    );
  }
}
