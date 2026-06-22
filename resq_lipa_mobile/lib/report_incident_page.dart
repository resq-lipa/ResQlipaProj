import 'package:flutter/material.dart';

class ReportIncidentPage extends StatefulWidget {
  final String? preSelectedCategory;

  const ReportIncidentPage({super.key, this.preSelectedCategory});

  @override
  State<ReportIncidentPage> createState() => _ReportIncidentPageState();
}

class _ReportIncidentPageState extends State<ReportIncidentPage> {
  final _descriptionController = TextEditingController();
  final _manualLocationController = TextEditingController();

  String? _selectedCategory;
  String _locationMode = 'GPS'; // 'GPS' or 'Manual'
  bool _isSubmitting = false;
  List<String> _uploadedPhotos = []; // will hold file paths or base64 later

  final List<Map<String, dynamic>> _incidentTypes = [
    {'label': 'Fire', 'icon': Icons.local_fire_department, 'color': Color(0xFFE53935)},
    {'label': 'Accident', 'icon': Icons.car_crash, 'color': Color(0xFFF9A825)},
    {'label': 'Medical Emergency', 'icon': Icons.favorite, 'color': Color(0xFFE91E8C)},
    {'label': 'Crime / Theft', 'icon': Icons.remove_moderator, 'color': Color(0xFF7B1FA2)},
    {'label': 'Traffic Obstruction', 'icon': Icons.traffic, 'color': Color(0xFFE64A19)},
    {'label': 'Natural Disaster', 'icon': Icons.thunderstorm, 'color': Color(0xFF1976D2)},
    {'label': 'Flood', 'icon': Icons.water, 'color': Color(0xFF0288D1)},
    {'label': 'Earthquake', 'icon': Icons.vibration, 'color': Color(0xFF795548)},
    {'label': 'Missing Person', 'icon': Icons.person_search, 'color': Color(0xFF00897B)},
    {'label': 'Power Outage', 'icon': Icons.power_off, 'color': Color(0xFFFB8C00)},
    {'label': 'Hazardous Material', 'icon': Icons.warning_amber, 'color': Color(0xFFD84315)},
    {'label': 'Other', 'icon': Icons.more_horiz, 'color': Color(0xFF546E7A)},
  ];

  @override
  void initState() {
    super.initState();
    // Pre-select category if passed from home page category chips
    if (widget.preSelectedCategory != null) {
      _selectedCategory = widget.preSelectedCategory;
    }
  }

  @override
  void dispose() {
    _descriptionController.dispose();
    _manualLocationController.dispose();
    super.dispose();
  }

  Future<void> _handleSubmit() async {
    // Validation
    if (_selectedCategory == null) {
      _showSnackBar('Please select an incident type.');
      return;
    }
    if (_descriptionController.text.trim().isEmpty) {
      _showSnackBar('Please provide a description.');
      return;
    }
    if (_locationMode == 'Manual' && _manualLocationController.text.trim().isEmpty) {
      _showSnackBar('Please enter a location or landmark.');
      return;
    }

    setState(() => _isSubmitting = true);

    try {
      // TODO: Replace with actual API call
      // await ApiService.submitReport(
      //   category: _selectedCategory!,
      //   description: _descriptionController.text.trim(),
      //   locationMode: _locationMode,
      //   manualLocation: _manualLocationController.text.trim(),
      //   photos: _uploadedPhotos,
      // );
      await Future.delayed(const Duration(seconds: 1)); // simulate network

      if (!mounted) return;

      _showSnackBar('Report submitted successfully!', isError: false);
      Navigator.pop(context);
    } catch (e) {
      if (!mounted) return;
      _showSnackBar('Failed to submit report: $e');
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  void _showSnackBar(String message, {bool isError = true}) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor: isError ? const Color(0xFFB71C1C) : const Color(0xFF388E3C),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF2F2F2),
      appBar: AppBar(
        backgroundColor: const Color(0xFFB71C1C),
        foregroundColor: Colors.white,
        elevation: 0,
        leading: IconButton(
          icon: const Icon(Icons.arrow_back),
          onPressed: () => Navigator.pop(context),
        ),
        title: const Text(
          'Report Incident',
          style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18),
        ),
        actions: [
          IconButton(
            onPressed: () {
              // TODO: Navigate to HomePage
            },
            icon: const Icon(Icons.home_outlined),
          ),
          IconButton(
            onPressed: () {
              // TODO: Navigate to MyReportsPage
            },
            icon: const Icon(Icons.grid_view_outlined),
          ),
        ],
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _buildEmergencyBanner(),
            const SizedBox(height: 16),
            _buildIncidentDetailsCard(),
            const SizedBox(height: 24),
            _buildSubmitButton(),
            const SizedBox(height: 12),
            const Center(
              child: Text(
                'Your report will be analyzed using AI and monitored by officials',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 11, color: Colors.grey),
              ),
            ),
            const SizedBox(height: 16),
          ],
        ),
      ),
    );
  }

  // ─── Emergency Banner ──────────────────────────────────────────────────────
  Widget _buildEmergencyBanner() {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: const Color(0xFFFFEBEE),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFEF9A9A)),
      ),
      child: const Row(
        children: [
          Icon(Icons.error_outline, color: Color(0xFFB71C1C), size: 22),
          SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Emergency Hotline',
                  style: TextStyle(
                    color: Color(0xFFB71C1C),
                    fontWeight: FontWeight.bold,
                    fontSize: 13,
                  ),
                ),
                SizedBox(height: 2),
                Text(
                  'For life-threatening emergencies, call 911 immediately',
                  style: TextStyle(color: Color(0xFFB71C1C), fontSize: 12),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  // ─── Incident Details Card ─────────────────────────────────────────────────
  Widget _buildIncidentDetailsCard() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Incident Details',
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.bold,
              color: Color(0xFF1A2B4A),
            ),
          ),
          const SizedBox(height: 16),

          // Category dropdown
          _fieldLabel('Category', required: true),
          _buildCategoryDropdown(),
          const SizedBox(height: 16),

          // Description
          _fieldLabel('Description', required: true),
          _buildDescriptionField(),
          const SizedBox(height: 6),
          const Text(
            'AI will analyze your description to classify the incident',
            style: TextStyle(fontSize: 11, color: Color(0xFF5B8DB8)),
          ),
          const SizedBox(height: 16),

          // Location
          _fieldLabel('Location', required: true),
          _buildLocationToggle(),
          if (_locationMode == 'Manual') ...[
            const SizedBox(height: 10),
            _buildManualLocationField(),
          ],
          const SizedBox(height: 16),

          // Photos
          _fieldLabel('Photos (Optional)'),
          _buildPhotoUploader(),
        ],
      ),
    );
  }

  Widget _fieldLabel(String label, {bool required = false}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: RichText(
        text: TextSpan(
          text: label,
          style: const TextStyle(
            fontSize: 13,
            fontWeight: FontWeight.w600,
            color: Color(0xFF333333),
          ),
          children: required
              ? const [
                  TextSpan(
                    text: ' *',
                    style: TextStyle(color: Color(0xFFB71C1C)),
                  )
                ]
              : [],
        ),
      ),
    );
  }

  // ─── Category Dropdown ─────────────────────────────────────────────────────
  Widget _buildCategoryDropdown() {
    return Container(
      decoration: BoxDecoration(
        color: const Color(0xFFF5F5F5),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFE0E0E0)),
      ),
      child: DropdownButtonHideUnderline(
        child: DropdownButton<String>(
          value: _selectedCategory,
          isExpanded: true,
          hint: const Padding(
            padding: EdgeInsets.only(left: 4),
            child: Text(
              'Select incident type',
              style: TextStyle(color: Colors.grey, fontSize: 14),
            ),
          ),
          icon: const Icon(Icons.keyboard_arrow_down, color: Colors.grey),
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
          borderRadius: BorderRadius.circular(12),
          items: _incidentTypes.map((type) {
            return DropdownMenuItem<String>(
              value: type['label'] as String,
              child: Row(
                children: [
                  Icon(type['icon'] as IconData,
                      color: type['color'] as Color, size: 18),
                  const SizedBox(width: 10),
                  Text(type['label'] as String,
                      style: const TextStyle(fontSize: 14)),
                ],
              ),
            );
          }).toList(),
          onChanged: (value) => setState(() => _selectedCategory = value),
        ),
      ),
    );
  }

  // ─── Description Field ─────────────────────────────────────────────────────
  Widget _buildDescriptionField() {
    return TextField(
      controller: _descriptionController,
      maxLines: 5,
      decoration: InputDecoration(
        hintText: 'Describe what happened in detail...',
        hintStyle: const TextStyle(color: Colors.grey, fontSize: 13),
        prefixIcon: const Padding(
          padding: EdgeInsets.only(left: 12, top: 12),
          child: Icon(Icons.description_outlined, color: Colors.grey, size: 18),
        ),
        prefixIconConstraints: const BoxConstraints(minWidth: 0, minHeight: 0),
        filled: true,
        fillColor: const Color(0xFFF5F5F5),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: Color(0xFFE0E0E0)),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: Color(0xFFE0E0E0)),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: Color(0xFFB71C1C), width: 1.5),
        ),
        contentPadding: const EdgeInsets.symmetric(vertical: 14, horizontal: 16),
      ),
    );
  }

  // ─── Location Toggle ───────────────────────────────────────────────────────
  Widget _buildLocationToggle() {
    return Row(
      children: [
        Expanded(child: _locationButton('GPS', Icons.gps_fixed)),
        const SizedBox(width: 10),
        Expanded(child: _locationButton('Manual', Icons.edit_note)),
      ],
    );
  }

  Widget _locationButton(String mode, IconData icon) {
    final isSelected = _locationMode == mode;
    return GestureDetector(
      onTap: () => setState(() => _locationMode = mode),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 14),
        decoration: BoxDecoration(
          color: isSelected ? const Color(0xFFEEF4FF) : const Color(0xFFF5F5F5),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: isSelected ? const Color(0xFF1976D2) : const Color(0xFFE0E0E0),
            width: isSelected ? 1.5 : 1,
          ),
        ),
        child: Column(
          children: [
            Icon(icon,
                color: isSelected ? const Color(0xFF1976D2) : Colors.grey,
                size: 22),
            const SizedBox(height: 4),
            Text(
              mode == 'GPS' ? 'Use GPS' : 'Manual',
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.bold,
                color: isSelected ? const Color(0xFF1976D2) : Colors.grey,
              ),
            ),
          ],
        ),
      ),
    );
  }

  // ─── Manual Location Field ─────────────────────────────────────────────────
  Widget _buildManualLocationField() {
    return TextField(
      controller: _manualLocationController,
      decoration: InputDecoration(
        hintText: 'Enter location or landmark',
        hintStyle: const TextStyle(color: Colors.grey, fontSize: 13),
        filled: true,
        fillColor: const Color(0xFFF5F5F5),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: Color(0xFFE0E0E0)),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: Color(0xFFE0E0E0)),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(12),
          borderSide: const BorderSide(color: Color(0xFFB71C1C), width: 1.5),
        ),
        contentPadding: const EdgeInsets.symmetric(vertical: 14, horizontal: 16),
      ),
    );
  }

  // ─── Photo Uploader ────────────────────────────────────────────────────────
  Widget _buildPhotoUploader() {
    return GestureDetector(
      onTap: () {
        // TODO: Implement image picker
        // Use image_picker package:
        // final picker = ImagePicker();
        // final images = await picker.pickMultiImage();
      },
      child: Container(
        width: double.infinity,
        padding: const EdgeInsets.symmetric(vertical: 32),
        decoration: BoxDecoration(
          color: const Color(0xFFF5F5F5),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: const Color(0xFFBDBDBD),
            style: BorderStyle.solid,
          ),
        ),
        child: const Column(
          children: [
            Icon(Icons.camera_alt_outlined, color: Colors.grey, size: 36),
            SizedBox(height: 8),
            Text(
              'Tap to upload photos',
              style: TextStyle(
                  color: Colors.grey, fontSize: 13, fontWeight: FontWeight.w500),
            ),
            SizedBox(height: 4),
            Text(
              'Max 5 photos, 10MB each',
              style: TextStyle(color: Colors.grey, fontSize: 11),
            ),
          ],
        ),
      ),
    );
  }

  // ─── Submit Button ─────────────────────────────────────────────────────────
  Widget _buildSubmitButton() {
    return SizedBox(
      width: double.infinity,
      height: 54,
      child: ElevatedButton.icon(
        onPressed: _isSubmitting ? null : _handleSubmit,
        icon: _isSubmitting
            ? const SizedBox(
                width: 20,
                height: 20,
                child: CircularProgressIndicator(
                    color: Colors.white, strokeWidth: 2.5),
              )
            : const Icon(Icons.upload_outlined),
        label: Text(
          _isSubmitting ? 'Submitting...' : 'Submit Report',
          style: const TextStyle(
              fontSize: 16, fontWeight: FontWeight.bold, letterSpacing: 0.5),
        ),
        style: ElevatedButton.styleFrom(
          backgroundColor: const Color(0xFFB71C1C),
          foregroundColor: Colors.white,
          disabledBackgroundColor: const Color(0xFFB71C1C).withOpacity(0.6),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
          elevation: 3,
          shadowColor: const Color(0xFFB71C1C).withOpacity(0.4),
        ),
      ),
    );
  }
}