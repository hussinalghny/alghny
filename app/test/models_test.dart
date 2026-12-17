import 'package:club_iraqi/data/models.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('Video.fromJson parses API payload', () {
    final v = Video.fromJson({
      'id': 2, 'title': 'حلقة', 'format': 'long', 'video_url': 'https://x/v.mp4', 'duration': 8,
      'program': {'id': 1, 'title': 'برنامج'}, 'episode': 1, 'views': 10, 'likes': 3, 'comments': 2,
      'liked': true, 'saved': false, 'comments_enabled': true, 'share_url': 'https://x/v/a',
    });
    expect(v.id, 2);
    expect(v.program?.title, 'برنامج');
    expect(v.liked, isTrue);
    expect(v.isShort, isFalse);
  });

  test('YouTube links are external', () {
    final v = Video.fromJson({'id': 1, 'title': 't', 'format': 'long', 'video_url': 'https://youtu.be/abc', 'share_url': ''});
    expect(v.isExternal, isTrue);
  });
}
