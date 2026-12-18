import 'package:video_player/video_player.dart';

/// Makes sure only one video plays at a time anywhere in the app:
/// when a registered player starts, every other registered player is paused.
class Playback {
  static final Set<VideoPlayerController> _all = {};
  static final Map<VideoPlayerController, void Function()> _listeners = {};

  static void register(VideoPlayerController c) {
    if (_all.contains(c)) return;
    _all.add(c);
    var was = false;
    void l() {
      final playing = c.value.isPlaying;
      if (playing && !was) {
        for (final o in _all.toList()) {
          if (!identical(o, c) && o.value.isPlaying) o.pause();
        }
      }
      was = playing;
    }

    _listeners[c] = l;
    c.addListener(l);
  }

  static void unregister(VideoPlayerController c) {
    final l = _listeners.remove(c);
    if (l != null) c.removeListener(l);
    _all.remove(c);
  }

  static void pauseAll() {
    for (final o in _all.toList()) {
      if (o.value.isPlaying) o.pause();
    }
  }
}
