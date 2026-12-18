import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:video_player/video_player.dart';
import 'playback.dart';
import '../core/i18n.dart';

/// Inline video player with minimal Apple-style controls and a fullscreen mode.
class AppVideoPlayer extends StatefulWidget {
  const AppVideoPlayer({super.key, required this.url, this.poster, this.aspect = 16 / 9, this.autoplay = true});
  final String url;
  final String? poster;
  final double aspect;
  final bool autoplay;
  @override
  State<AppVideoPlayer> createState() => _AppVideoPlayerState();
}

class _AppVideoPlayerState extends State<AppVideoPlayer> {
  late final VideoPlayerController _c;
  bool _ready = false;
  bool _failed = false;
  bool _showControls = true;
  Timer? _hide;

  @override
  void initState() {
    super.initState();
    _c = VideoPlayerController.networkUrl(Uri.parse(widget.url), videoPlayerOptions: VideoPlayerOptions(mixWithOthers: false));
    Playback.register(_c);
    _c.initialize().then((_) {
      if (!mounted) return;
      setState(() => _ready = true);
      if (widget.autoplay) {
        _c.play();
        _scheduleHide();
      }
    }).catchError((_) {
      if (mounted) setState(() => _failed = true);
    });
    _c.addListener(_tick);
  }

  void _tick() {
    if (mounted) setState(() {});
  }

  void _scheduleHide() {
    _hide?.cancel();
    _hide = Timer(const Duration(seconds: 3), () {
      if (mounted && _c.value.isPlaying) setState(() => _showControls = false);
    });
  }

  @override
  void dispose() {
    _hide?.cancel();
    _c.removeListener(_tick);
    Playback.unregister(_c);
    _c.dispose();
    super.dispose();
  }

  void _toggle() {
    _c.value.isPlaying ? _c.pause() : _c.play();
    setState(() => _showControls = true);
    _scheduleHide();
  }

  Future<void> _fullscreen() async {
    final landscape = _c.value.aspectRatio > 1;
    await SystemChrome.setEnabledSystemUIMode(SystemUiMode.immersiveSticky);
    if (landscape) await SystemChrome.setPreferredOrientations([DeviceOrientation.landscapeLeft, DeviceOrientation.landscapeRight]);
    if (!mounted) return;
    await Navigator.of(context, rootNavigator: true).push(PageRouteBuilder(
      opaque: true,
      pageBuilder: (_, __, ___) => _FullscreenPlayer(controller: _c),
      transitionsBuilder: (_, a, __, child) => FadeTransition(opacity: a, child: child),
    ));
    await SystemChrome.setEnabledSystemUIMode(SystemUiMode.edgeToEdge);
    await SystemChrome.setPreferredOrientations([DeviceOrientation.portraitUp]);
  }

  @override
  Widget build(BuildContext context) {
    final v = _c.value;
    return AspectRatio(
      aspectRatio: widget.aspect,
      child: Container(
        color: Colors.black,
        child: _failed
            ? Center(child: Text(context.t('error_generic'), style: const TextStyle(color: Colors.white70), textAlign: TextAlign.center))
            : GestureDetector(
                onTap: () {
                  setState(() => _showControls = !_showControls);
                  if (_showControls) _scheduleHide();
                },
                child: Stack(fit: StackFit.expand, children: [
                  if (_ready)
                    Center(child: AspectRatio(aspectRatio: v.aspectRatio, child: VideoPlayer(_c)))
                  else if (widget.poster != null)
                    Image.network(widget.poster!, fit: BoxFit.cover, errorBuilder: (_, __, ___) => const SizedBox()),
                  if (!_ready || v.isBuffering) const Center(child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2)),
                  AnimatedOpacity(
                    opacity: _showControls || !v.isPlaying ? 1 : 0,
                    duration: const Duration(milliseconds: 200),
                    child: IgnorePointer(
                      ignoring: !(_showControls || !v.isPlaying),
                      child: _Controls(controller: _c, onToggle: _toggle, onFullscreen: _fullscreen),
                    ),
                  ),
                ]),
              ),
      ),
    );
  }
}

class _Controls extends StatelessWidget {
  const _Controls({required this.controller, required this.onToggle, this.onFullscreen});
  final VideoPlayerController controller;
  final VoidCallback onToggle;
  final VoidCallback? onFullscreen;

  @override
  Widget build(BuildContext context) {
    final v = controller.value;
    final total = v.duration.inMilliseconds;
    final pos = v.position.inMilliseconds.clamp(0, total == 0 ? 1 : total);
    String f(Duration d) => fmtDuration(d.inSeconds).isEmpty ? '0:00' : fmtDuration(d.inSeconds);
    return Container(
      decoration: const BoxDecoration(gradient: LinearGradient(begin: Alignment.bottomCenter, end: Alignment.center, colors: [Color(0xAA000000), Color(0x00000000)])),
      child: Stack(children: [
        Center(
          child: Material(
            color: Colors.white.withValues(alpha: .92),
            shape: const CircleBorder(),
            child: InkWell(
              customBorder: const CircleBorder(),
              onTap: onToggle,
              child: Padding(padding: const EdgeInsets.all(14), child: Icon(v.isPlaying ? Icons.pause_rounded : Icons.play_arrow_rounded, color: Colors.black, size: 34)),
            ),
          ),
        ),
        Positioned(
          left: 12,
          right: 4,
          bottom: 4,
          child: Directionality(
            textDirection: TextDirection.ltr,
            child: Row(children: [
              Text(f(v.position), style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w600)),
              Expanded(
                child: SliderTheme(
                  data: SliderTheme.of(context).copyWith(
                    trackHeight: 3,
                    thumbShape: const RoundSliderThumbShape(enabledThumbRadius: 6),
                    overlayShape: SliderComponentShape.noOverlay,
                    activeTrackColor: Colors.white,
                    inactiveTrackColor: Colors.white30,
                    thumbColor: Colors.white,
                  ),
                  child: Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 10),
                    child: Slider(
                      value: pos.toDouble(),
                      max: (total == 0 ? 1 : total).toDouble(),
                      onChanged: total == 0 ? null : (x) => controller.seekTo(Duration(milliseconds: x.round())),
                    ),
                  ),
                ),
              ),
              Text(f(v.duration), style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w600)),
              if (onFullscreen != null) IconButton(onPressed: onFullscreen, icon: const Icon(Icons.fullscreen_rounded, color: Colors.white)),
            ]),
          ),
        ),
      ]),
    );
  }
}

class _FullscreenPlayer extends StatefulWidget {
  const _FullscreenPlayer({required this.controller});
  final VideoPlayerController controller;
  @override
  State<_FullscreenPlayer> createState() => _FullscreenPlayerState();
}

class _FullscreenPlayerState extends State<_FullscreenPlayer> {
  bool _show = true;
  @override
  void initState() {
    super.initState();
    widget.controller.addListener(_tick);
  }

  void _tick() {
    if (mounted) setState(() {});
  }

  @override
  void dispose() {
    widget.controller.removeListener(_tick);
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final c = widget.controller;
    return Scaffold(
      backgroundColor: Colors.black,
      body: GestureDetector(
        onTap: () => setState(() => _show = !_show),
        child: Stack(fit: StackFit.expand, children: [
          Center(child: AspectRatio(aspectRatio: c.value.aspectRatio, child: VideoPlayer(c))),
          if (_show) _Controls(controller: c, onToggle: () => c.value.isPlaying ? c.pause() : c.play()),
          if (_show)
            SafeArea(
              child: Align(
                alignment: AlignmentDirectional.topStart,
                child: IconButton(icon: const Icon(Icons.close_rounded, color: Colors.white, size: 28), onPressed: () => Navigator.pop(context)),
              ),
            ),
        ]),
      ),
    );
  }
}
