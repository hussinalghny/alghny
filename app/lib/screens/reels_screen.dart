import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:video_player/video_player.dart';
import '../core/i18n.dart';
import '../data/models.dart';
import '../state/providers.dart';
import '../widgets/common.dart';
import '../widgets/engage.dart';
import '../widgets/paged.dart';
import '../widgets/share.dart';
import '../widgets/playback.dart';

/// Instagram-Reels-style vertical feed of short videos.
/// [embedded] = shown as the Videos tab (with the Shorts / Long switch), otherwise a pushed page.
class ReelsScreen extends ConsumerStatefulWidget {
  const ReelsScreen({super.key, this.startId, this.embedded = false});
  final int? startId;
  final bool embedded;
  @override
  ConsumerState<ReelsScreen> createState() => _ReelsScreenState();
}

class _ReelsScreenState extends ConsumerState<ReelsScreen> with WidgetsBindingObserver {
  final _items = <Video>[];
  PageController? _pc;
  int _index = 0;
  int _page = 1;
  bool _more = true;
  bool _loadingMore = false;
  Object? _error;
  bool _visible = true; // false when another tab/page covers the feed or the app is in background
  GoRouter? _router;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _load();
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    if (widget.embedded && _router == null) {
      _router = GoRouter.of(context);
      _router!.routerDelegate.addListener(_onRoute);
    }
  }

  void _onRoute() {
    final path = _router?.routerDelegate.currentConfiguration.uri.path;
    final v = path == '/videos';
    if (v != _visible && mounted) setState(() => _visible = v);
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState s) {
    final v = s == AppLifecycleState.resumed && (!widget.embedded || _router?.routerDelegate.currentConfiguration.uri.path == '/videos');
    if (v != _visible && mounted) setState(() => _visible = v);
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _router?.routerDelegate.removeListener(_onRoute);
    _pc?.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() => _error = null);
    try {
      final api = ref.read(apiProvider);
      final r = await api.videos(format: 'short');
      final items = [...r.items];
      var start = 0;
      if (widget.startId != null) {
        start = items.indexWhere((v) => v.id == widget.startId);
        if (start < 0) {
          final (v, _) = await api.video(widget.startId!);
          items.insert(0, v);
          start = 0;
        }
      }
      if (!mounted) return;
      setState(() {
        _items
          ..clear()
          ..addAll(items);
        _more = r.hasMore;
        _page = 1;
        _index = start;
        _pc?.dispose();
        _pc = PageController(initialPage: start);
      });
    } catch (e) {
      if (mounted) setState(() => _error = e);
    }
  }

  Future<void> _loadMore() async {
    if (!_more || _loadingMore) return;
    _loadingMore = true;
    try {
      final r = await ref.read(apiProvider).videos(format: 'short', page: _page + 1);
      final ids = _items.map((e) => e.id).toSet();
      setState(() {
        _items.addAll(r.items.where((v) => !ids.contains(v.id)));
        _page++;
        _more = r.hasMore;
      });
    } catch (_) {}
    _loadingMore = false;
  }

  Widget _topBar() {
    final s = const TextStyle(color: Colors.white, fontSize: 17, fontWeight: FontWeight.w700, shadows: [Shadow(blurRadius: 8, color: Colors.black54)]);
    return SafeArea(
      bottom: false,
      child: SizedBox(
        height: 52,
        child: Row(children: [
          if (!widget.embedded) IconButton(icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Colors.white), onPressed: () => context.pop()) else const SizedBox(width: 16),
          Expanded(
            child: widget.embedded
                ? Row(mainAxisAlignment: MainAxisAlignment.center, children: [
                    Text(context.t('shorts'), style: s),
                    const SizedBox(width: 22),
                    GestureDetector(
                      onTap: () => context.push('/videos/long'),
                      child: Text(context.t('long'), style: s.copyWith(color: Colors.white60)),
                    ),
                  ])
                : Text(context.t('shorts'), style: s, textAlign: TextAlign.center),
          ),
          IconButton(icon: const Icon(Icons.search_rounded, color: Colors.white), onPressed: () => context.push('/search')),
        ]),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    // Pause when another page (a program, a long video…) is pushed on top of the feed.
    final routeOnTop = ModalRoute.of(context)?.isCurrent ?? true;
    Widget body;
    if (_error != null) {
      body = Theme(data: ThemeData.dark(), child: ErrorView(error: _error!, onRetry: _load));
    } else if (_pc == null) {
      body = const Center(child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2));
    } else if (_items.isEmpty) {
      body = Center(child: Text(context.t('empty'), style: const TextStyle(color: Colors.white70)));
    } else {
      body = RefreshIndicator(
        onRefresh: _load,
        color: Colors.black,
        child: PageView.builder(
          controller: _pc,
          scrollDirection: Axis.vertical,
          itemCount: _items.length,
          onPageChanged: (i) {
            setState(() => _index = i);
            if (i >= _items.length - 3) _loadMore();
          },
          itemBuilder: (_, i) => ReelPage(key: ValueKey(_items[i].id), video: _items[i], active: i == _index && _visible && routeOnTop, preload: (i - _index).abs() <= 1),
        ),
      );
    }
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.light,
      child: Scaffold(
        backgroundColor: Colors.black,
        body: Stack(children: [Positioned.fill(child: body), Positioned(top: 0, left: 0, right: 0, child: _topBar())]),
      ),
    );
  }
}

class ReelPage extends ConsumerStatefulWidget {
  const ReelPage({super.key, required this.video, required this.active, this.preload = true});
  final Video video;
  final bool active;
  final bool preload;
  @override
  ConsumerState<ReelPage> createState() => _ReelPageState();
}

class _ReelPageState extends ConsumerState<ReelPage> with SingleTickerProviderStateMixin {
  VideoPlayerController? _c;
  bool _muted = false;
  bool _holding = false;
  bool _expanded = false;
  IconData? _flash;
  Timer? _flashTimer;
  late final AnimationController _heart = AnimationController(vsync: this, duration: const Duration(milliseconds: 700));

  Video get v => widget.video;

  @override
  void initState() {
    super.initState();
    if (widget.preload) _init();
  }

  void _init() {
    if (_c != null || v.videoUrl == null || v.isExternal) return;
    _c = VideoPlayerController.networkUrl(Uri.parse(v.videoUrl!), videoPlayerOptions: VideoPlayerOptions(mixWithOthers: false))
      ..setLooping(true)
      ..initialize().then((_) {
        if (!mounted) return;
        setState(() {});
        _sync();
      });
    Playback.register(_c!);
    _c!.addListener(_tick);
  }

  void _tick() {
    if (mounted) setState(() {});
  }

  void _sync() {
    final c = _c;
    if (c == null || !c.value.isInitialized) return;
    if (widget.active && !_holding) {
      c.play();
    } else {
      c.pause();
    }
  }

  @override
  void didUpdateWidget(covariant ReelPage old) {
    super.didUpdateWidget(old);
    if (widget.preload) _init();
    if (widget.active && !old.active) _c?.seekTo(Duration.zero);
    _sync();
  }

  @override
  void dispose() {
    _flashTimer?.cancel();
    _heart.dispose();
    _c?.removeListener(_tick);
    if (_c != null) Playback.unregister(_c!);
    _c?.dispose();
    super.dispose();
  }

  void _showFlash(IconData i) {
    _flashTimer?.cancel();
    setState(() => _flash = i);
    _flashTimer = Timer(const Duration(milliseconds: 650), () {
      if (mounted) setState(() => _flash = null);
    });
  }

  void _toggleMute() {
    _muted = !_muted;
    _c?.setVolume(_muted ? 0 : 1);
    _showFlash(_muted ? Icons.volume_off_rounded : Icons.volume_up_rounded);
  }

  void _doubleTapLike() {
    _heart.forward(from: 0);
    toggleLike(context, ref, v, () {
      if (mounted) setState(() {});
    }, onlyLike: true);
  }

  Widget _railButton(IconData icon, String? label, void Function(BuildContext) onTap, {Color color = Colors.white, double angle = 0}) {
    return Builder(
      builder: (bc) => GestureDetector(
        behavior: HitTestBehavior.opaque,
        onTap: () => onTap(bc),
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 9),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            Transform.rotate(angle: angle, child: Icon(icon, color: color, size: 30, shadows: const [Shadow(blurRadius: 10, color: Colors.black45)])),
            if (label != null) ...[
              const SizedBox(height: 3),
              Text(label, style: const TextStyle(color: Colors.white, fontSize: 12.5, fontWeight: FontWeight.w600, shadows: [Shadow(blurRadius: 8, color: Colors.black54)])),
            ],
          ]),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final c = _c;
    final ready = c != null && c.value.isInitialized;
    final bottomPad = MediaQuery.of(context).padding.bottom;
    final author = v.program?.title ?? 'Club Iraqi';
    final dark = Theme.of(context).brightness == Brightness.dark;

    return GestureDetector(
      behavior: HitTestBehavior.opaque,
      onTap: _toggleMute,
      onDoubleTap: _doubleTapLike,
      onLongPressStart: (_) {
        _holding = true;
        _sync();
      },
      onLongPressEnd: (_) {
        _holding = false;
        _sync();
      },
      child: Stack(fit: StackFit.expand, children: [
        // video
        if (ready)
          FittedBox(fit: BoxFit.cover, clipBehavior: Clip.hardEdge, child: SizedBox(width: c.value.size.width, height: c.value.size.height, child: VideoPlayer(c)))
        else
          ThumbImage(url: v.thumbnail, aspect: 9 / 16, radius: 0),
        if (c != null && (!ready || c.value.isBuffering)) const Center(child: CircularProgressIndicator(color: Colors.white70, strokeWidth: 2)),
        // shading for legibility
        const IgnorePointer(
          child: DecoratedBox(
            decoration: BoxDecoration(
              gradient: LinearGradient(begin: Alignment.topCenter, end: Alignment.bottomCenter, stops: [0, .16, .62, 1], colors: [Color(0x66000000), Color(0x00000000), Color(0x00000000), Color(0xB3000000)]),
            ),
          ),
        ),
        // mute / pause flash
        if (_flash != null || _holding)
          Center(
            child: Container(
              padding: const EdgeInsets.all(16),
              decoration: const BoxDecoration(color: Colors.black45, shape: BoxShape.circle),
              child: Icon(_holding ? Icons.pause_rounded : _flash, color: Colors.white, size: 34),
            ),
          ),
        // double-tap heart
        Center(
          child: AnimatedBuilder(
            animation: _heart,
            builder: (_, __) {
              final t = _heart.value;
              if (t == 0 || t == 1) return const SizedBox.shrink();
              final scale = t < .3 ? Curves.easeOutBack.transform(t / .3) * 1.1 : 1.1 - (t - .3) * .2;
              final op = t < .7 ? 1.0 : (1 - (t - .7) / .3);
              return Opacity(opacity: op.clamp(0, 1).toDouble(), child: Transform.scale(scale: scale, child: const Icon(Icons.favorite_rounded, color: Colors.white, size: 110, shadows: [Shadow(blurRadius: 24, color: Colors.black38)])));
            },
          ),
        ),
        // action rail
        PositionedDirectional(
          end: 8,
          bottom: 28 + bottomPad,
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            AnimatedScale(
              scale: v.liked ? 1.08 : 1,
              duration: const Duration(milliseconds: 220),
              curve: Curves.easeOutBack,
              child: _railButton(v.liked ? Icons.favorite_rounded : Icons.favorite_border_rounded, fmtNum(v.likes), (_) => toggleLike(context, ref, v, () {
                if (mounted) setState(() {});
              })),
            ),
            _railButton(Icons.mode_comment_outlined, fmtNum(v.comments), (_) async {
              await showComments(context, v, onChanged: () {
                if (mounted) setState(() {});
              });
              _sync();
            }),
            _railButton(Icons.send_outlined, context.t('share'), (bc) => shareLink(bc, v.shareUrl, title: v.title), angle: -0.45),
            _railButton(v.saved ? Icons.bookmark_rounded : Icons.bookmark_border_rounded, null, (_) => toggleSave(context, ref, v, () {
              if (mounted) setState(() {});
            })),
            _railButton(Icons.more_horiz_rounded, null, (_) => showReport(context, ref, 'video', v.id)),
          ]),
        ),
        // caption
        PositionedDirectional(
          start: 14,
          end: 72,
          bottom: 24 + bottomPad,
          child: GestureDetector(
            onTap: () => setState(() => _expanded = !_expanded),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, mainAxisSize: MainAxisSize.min, children: [
              Row(children: [
                Container(
                  width: 34,
                  height: 34,
                  padding: const EdgeInsets.all(6),
                  decoration: BoxDecoration(color: Colors.black, shape: BoxShape.circle, border: Border.all(color: Colors.white, width: 1.4)),
                  child: Image.asset('assets/images/logo.png', color: Colors.white),
                ),
                const SizedBox(width: 9),
                Flexible(
                  child: GestureDetector(
                    onTap: v.program == null ? null : () => context.push('/program/${v.program!.id}'),
                    child: Text(author, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700, fontSize: 15)),
                  ),
                ),
                const SizedBox(width: 4),
                const Icon(Icons.verified_rounded, color: Colors.white, size: 15),
                if (v.episode != null) Text('  ·  ${context.t('episode')} ${v.episode}', style: const TextStyle(color: Colors.white70, fontSize: 13)),
              ]),
              const SizedBox(height: 9),
              Text(v.title, maxLines: _expanded ? 4 : 2, overflow: TextOverflow.ellipsis, style: const TextStyle(color: Colors.white, fontSize: 15, fontWeight: FontWeight.w600, height: 1.35)),
              if (v.description != null && v.description!.isNotEmpty)
                AnimatedSize(
                  duration: const Duration(milliseconds: 220),
                  alignment: AlignmentDirectional.topStart,
                  child: Text(v.description!, maxLines: _expanded ? 12 : 1, overflow: TextOverflow.ellipsis, style: const TextStyle(color: Colors.white70, fontSize: 13.5, height: 1.4)),
                ),
            ]),
          ),
        ),
        // progress
        if (ready)
          Positioned(
            left: 0,
            right: 0,
            bottom: bottomPad > 0 ? 0 : 0,
            child: Directionality(
              textDirection: TextDirection.ltr,
              child: SizedBox(
                height: 3,
                child: VideoProgressIndicator(c, allowScrubbing: true, padding: EdgeInsets.zero, colors: VideoProgressColors(playedColor: Colors.white, bufferedColor: Colors.white24, backgroundColor: dark ? Colors.white10 : Colors.white12)),
              ),
            ),
          ),
      ]),
    );
  }
}

/// Long-form videos list (reached from the "Long" switch on the Videos tab).
class LongVideosScreen extends ConsumerWidget {
  const LongVideosScreen({super.key});
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final api = ref.watch(apiProvider);
    return Scaffold(
      appBar: AppBar(title: Text(context.t('long'))),
      body: PagedList<Video>(load: (p) => api.videos(format: 'long', page: p), itemBuilder: (_, v) => VideoCard(v), separator: false),
    );
  }
}
