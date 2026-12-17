import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:video_player/video_player.dart';
import '../core/i18n.dart';
import '../data/models.dart';
import '../state/providers.dart';
import '../widgets/common.dart';
import '../widgets/engage.dart';

/// Full-screen vertical feed of short videos.
class ShortsScreen extends ConsumerStatefulWidget {
  const ShortsScreen({super.key, this.startId});
  final int? startId;
  @override
  ConsumerState<ShortsScreen> createState() => _ShortsScreenState();
}

class _ShortsScreenState extends ConsumerState<ShortsScreen> {
  final _items = <Video>[];
  PageController? _pc;
  int _index = 0;
  Object? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    try {
      final r = await ref.read(apiProvider).videos(format: 'short');
      var start = 0;
      if (widget.startId != null) {
        start = r.items.indexWhere((v) => v.id == widget.startId);
        if (start < 0) {
          final (v, _) = await ref.read(apiProvider).video(widget.startId!);
          r.items.insert(0, v);
          start = 0;
        }
      }
      setState(() {
        _items.addAll(r.items);
        _index = start;
        _pc = PageController(initialPage: start);
      });
    } catch (e) {
      setState(() => _error = e);
    }
  }

  @override
  void dispose() {
    _pc?.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.light,
      child: Scaffold(
        backgroundColor: Colors.black,
        extendBodyBehindAppBar: true,
        appBar: AppBar(backgroundColor: Colors.transparent, foregroundColor: Colors.white, title: Text(context.t('shorts'), style: const TextStyle(color: Colors.white))),
        body: _error != null
            ? ErrorView(error: _error!, onRetry: _load)
            : _pc == null
                ? const Center(child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2))
                : _items.isEmpty
                    ? EmptyView(text: context.t('empty'))
                    : PageView.builder(
                        controller: _pc,
                        scrollDirection: Axis.vertical,
                        itemCount: _items.length,
                        onPageChanged: (i) => setState(() => _index = i),
                        itemBuilder: (_, i) => _ShortPage(video: _items[i], active: i == _index),
                      ),
      ),
    );
  }
}

class _ShortPage extends StatefulWidget {
  const _ShortPage({required this.video, required this.active});
  final Video video;
  final bool active;
  @override
  State<_ShortPage> createState() => _ShortPageState();
}

class _ShortPageState extends State<_ShortPage> {
  VideoPlayerController? _c;
  bool _paused = false;

  @override
  void initState() {
    super.initState();
    if (widget.video.videoUrl != null && !widget.video.isExternal) {
      _c = VideoPlayerController.networkUrl(Uri.parse(widget.video.videoUrl!))
        ..setLooping(true)
        ..initialize().then((_) {
          if (mounted) {
            setState(() {});
            if (widget.active) _c!.play();
          }
        });
    }
  }

  @override
  void didUpdateWidget(covariant _ShortPage old) {
    super.didUpdateWidget(old);
    if (_c == null || !_c!.value.isInitialized) return;
    if (widget.active && !old.active) {
      _c!.seekTo(Duration.zero);
      _c!.play();
      _paused = false;
    } else if (!widget.active && old.active) {
      _c!.pause();
    }
  }

  @override
  void dispose() {
    _c?.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final v = widget.video;
    final ready = _c?.value.isInitialized == true;
    return GestureDetector(
      onTap: () {
        if (!ready) return;
        setState(() => _paused = !_paused);
        _paused ? _c!.pause() : _c!.play();
      },
      child: Stack(fit: StackFit.expand, children: [
        if (ready)
          FittedBox(fit: BoxFit.cover, child: SizedBox(width: _c!.value.size.width, height: _c!.value.size.height, child: VideoPlayer(_c!)))
        else
          ThumbImage(url: v.thumbnail, aspect: 9 / 16, radius: 0),
        if (!ready) const Center(child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2)),
        if (_paused) const Center(child: Icon(Icons.play_arrow_rounded, color: Colors.white70, size: 80)),
        const DecoratedBox(decoration: BoxDecoration(gradient: LinearGradient(begin: Alignment.bottomCenter, end: Alignment.center, colors: [Color(0xCC000000), Color(0x00000000)]))),
        PositionedDirectional(
          start: 18,
          end: 18,
          bottom: 24 + MediaQuery.of(context).padding.bottom,
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, mainAxisSize: MainAxisSize.min, children: [
            Text(v.title, style: const TextStyle(color: Colors.white, fontSize: 19, fontWeight: FontWeight.w700, height: 1.3)),
            if (v.description != null && v.description!.isNotEmpty) ...[
              const SizedBox(height: 4),
              Text(v.description!, maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(color: Colors.white70, fontSize: 14)),
            ],
            const SizedBox(height: 14),
            EngageBar(item: v, dark: true),
          ]),
        ),
      ]),
    );
  }
}
