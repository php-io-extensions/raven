<?php

declare(strict_types=1);

it('plays fake media through a player: load, time, seek, loop and events', function (): void {
    Rtest_set_deterministic(R_TRUE);
    Rtest_set_fake_media(2.0, 160, 120, 30.0);
    expect(Rmedia_is_supported())->toBe(R_TRUE)
        ->and(Rmedia_get_backend_name())->toBe('fake');

    $player = Rmedia_player_create();
    $events = [];
    Rmedia_player_set_event_callback($player, function (int $id, int $event, mixed $ud) use (&$events): void {
        $events[] = [$id, $event, $ud];
    }, 'e');
    expect(Rmedia_player_is_valid($player))->toBe(R_TRUE)
        ->and(Rmedia_player_get_state($player))->toBe(R_MEDIA_EMPTY)
        ->and(Rmedia_player_get_source($player))->toBe('')
        ->and(Rmedia_player_get_texture($player))->toBe(R_INVALID_ID);

    expect(Rmedia_player_load_file($player, 'movie.mp4'))->toBe(R_TRUE)
        ->and(Rmedia_player_get_source($player))->toBe('movie.mp4')
        ->and(Rmedia_player_get_state($player))->toBe(R_MEDIA_LOADING);
    Rtest_pump(1);
    expect(Rmedia_player_get_state($player))->toBe(R_MEDIA_PAUSED)
        ->and(Rmedia_player_get_duration($player))->toBe(2.0)
        ->and(Rmedia_player_has_audio($player))->not->toBe(0)
        ->and(Rmedia_player_get_error($player))->toBe('');
    $w = $h = null;
    expect(Rmedia_player_get_video_size($player, $w, $h))->toBe(R_TRUE)
        ->and([$w, $h])->toBe([160, 120]);
    $texture = Rmedia_player_get_texture($player);
    expect($texture)->not->toBe(R_INVALID_ID)
        ->and(Rmedia_player_get_frame_count($player))->toBe(1);
    $tw = $th = null;
    Rtexture_get_size($texture, $tw, $th);
    expect([$tw, $th])->toBe([160, 120]);

    $loaded = array_values(array_filter($events, fn (array $e): bool => $e[1] === R_MEDIA_EVENT_LOADED));
    expect($loaded)->not->toBeEmpty()
        ->and($loaded[0][0])->toBe($player)
        ->and($loaded[0][2])->toBe('e');

    Rmedia_player_play($player);
    expect(Rmedia_player_get_state($player))->toBe(R_MEDIA_PLAYING);
    Rtest_pump(30);
    expect(Rmedia_player_get_position($player))->toEqualWithDelta(0.5, 0.05)
        ->and(Rmedia_player_get_texture($player))->toBe($texture)
        ->and(Rmedia_player_get_frame_count($player))->toBeGreaterThanOrEqual(2);

    Rmedia_player_pause($player);
    $at = Rmedia_player_get_position($player);
    Rtest_pump(20);
    expect(Rmedia_player_get_position($player))->toEqualWithDelta($at, 0.02);

    Rmedia_player_seek($player, 1.9);
    expect(Rmedia_player_get_position($player))->toEqualWithDelta(1.9, 0.02);
    Rmedia_player_play($player);
    Rtest_pump(10);
    expect(Rmedia_player_get_state($player))->toBe(R_MEDIA_ENDED)
        ->and(Rmedia_player_get_position($player))->toEqualWithDelta(2.0, 0.05);

    Rmedia_player_play($player);
    expect(Rmedia_player_get_state($player))->toBe(R_MEDIA_PLAYING)
        ->and(Rmedia_player_get_position($player))->toEqualWithDelta(0.0, 0.05);

    Rmedia_player_set_loop($player, R_TRUE);
    Rmedia_player_seek($player, 1.95);
    Rmedia_player_play($player);
    Rtest_pump(10);
    expect(Rmedia_player_get_state($player))->toBe(R_MEDIA_PLAYING)
        ->and(Rmedia_player_get_position($player))->toBeLessThan(0.3);

    Rmedia_player_set_loop($player, R_FALSE);
    Rmedia_player_set_rate($player, 2.0);
    expect(Rmedia_player_get_rate($player))->toBe(2.0);
    Rmedia_player_set_rate($player, 100.0);
    expect(Rmedia_player_get_rate($player))->toBe(4.0);
    Rmedia_player_set_volume($player, 0.25);
    expect(Rmedia_player_get_volume($player))->toBe(0.25);
    Rmedia_player_set_volume($player, 3.0);
    expect(Rmedia_player_get_volume($player))->toBe(1.0);
    Rmedia_player_set_muted($player, R_TRUE);
    expect(Rmedia_player_is_muted($player))->not->toBe(0);

    expect(Rmedia_player_load_file($player, 'voice.WAV'))->toBe(R_TRUE);
    Rtest_pump(1);
    expect(Rmedia_player_get_video_size($player, $w, $h))->toBe(0)
        ->and(Rmedia_player_has_audio($player))->not->toBe(0)
        ->and(Rmedia_player_get_texture($player))->toBe(R_INVALID_ID);

    expect(Rmedia_player_load_file($player, 'invalid.mp4'))->toBe(R_TRUE);
    Rtest_pump(1);
    expect(Rmedia_player_get_state($player))->toBe(R_MEDIA_ERROR)
        ->and(Rmedia_player_get_error($player))->not->toBe('');
    Rmedia_player_close($player);
    expect(Rmedia_player_get_state($player))->toBe(R_MEDIA_EMPTY)
        ->and(Rmedia_player_get_source($player))->toBe('');
    Rmedia_player_destroy($player);
    expect(Rmedia_player_is_valid($player))->toBe(0);
});

it('builds a VideoView from XML and reports its player', function (): void {
    $window = raven_window(480, 320);
    Rtest_set_deterministic(R_TRUE);
    Rtest_set_fake_media(20.0, 160, 120, 30.0);
    $xml = '<VideoView Name="video" Source="clip.mp4" AutoPlay="true" Controls="true" Muted="true" Volume="0.5" Stretch="Cover"/>';
    $view = Rwidget_create_from_xml($xml, strlen($xml));
    Rwindow_set_content($window, $view);
    expect(Rwidget_get_type($view))->toBe(R_WIDGET_VIDEO_VIEW);
    $player = Rvideo_view_get_player($view);
    expect(Rmedia_player_is_valid($player))->toBe(R_TRUE)
        ->and($player)->not->toBe($view)
        ->and(Rmedia_player_is_muted($view))->not->toBe(0)
        ->and(Rmedia_player_get_volume($view))->toBe(0.5)
        ->and(Rvideo_view_get_autoplay($view))->not->toBe(0)
        ->and(Rvideo_view_get_controls($view))->not->toBe(0)
        ->and(Rvideo_view_get_stretch($view))->toBe(R_STRETCH_COVER)
        ->and(Rmedia_player_get_source($view))->toContain('clip.mp4');
    Rtest_pump(2);
    expect(Rmedia_player_get_state($view))->toBe(R_MEDIA_PLAYING)
        ->and(Rvideo_view_are_controls_visible($view))->not->toBe(0);
    Rtest_pump(30);
    expect(Rmedia_player_get_frame_count($view))->toBeGreaterThanOrEqual(10);

    $fullscreen = [];
    Rvideo_view_set_fullscreen_callback($view, function (int $id, int $full, mixed $ud) use (&$fullscreen): void {
        $fullscreen[] = [$id, $full, $ud];
    }, 'fs');
    Rvideo_view_set_fullscreen($view, R_TRUE);
    expect(Rvideo_view_is_fullscreen($view))->not->toBe(0);
    Rvideo_view_set_fullscreen($view, R_FALSE);
    expect(Rvideo_view_is_fullscreen($view))->toBe(0);

    $alias = Rwidget_create_from_xml('<Video Source="a.mp4" Loop="true" Rate="1.5"/>', strlen('<Video Source="a.mp4" Loop="true" Rate="1.5"/>'));
    expect(Rwidget_get_type($alias))->toBe(R_WIDGET_VIDEO_VIEW)
        ->and(Rmedia_player_get_loop($alias))->not->toBe(0)
        ->and(Rmedia_player_get_rate($alias))->toBe(1.5);
});

it('plays a one-shot fake sound and stops every sound', function (): void {
    Rtest_set_deterministic(R_TRUE);
    Rtest_set_fake_media(2.0, 160, 120, 30.0);
    $a = Rsound_play('chime.wav', 0.5);
    $b = Rsound_play('click.wav', 1.0);
    expect(Rmedia_player_is_valid($a))->toBe(R_TRUE)
        ->and(Rmedia_player_is_valid($b))->toBe(R_TRUE)
        ->and(Rmedia_player_get_volume($a))->toBe(0.5);
    Rtest_pump(1);
    expect(Rmedia_player_get_state($a))->toBe(R_MEDIA_PLAYING);
    Rsound_stop_all();
    expect(Rmedia_player_is_valid($a))->toBe(0)
        ->and(Rmedia_player_is_valid($b))->toBe(0);
});

it('keeps a live player\'s callable through a sweep, and still calls it', function (): void {
    Rtest_set_deterministic(R_TRUE);
    Rtest_set_fake_media(2.0, 160, 120, 30.0);

    $heard = new class {
        public static int $alive = 0;

        /** @var list<int> */
        public array $events = [];

        public function __construct()
        {
            self::$alive++;
        }

        public function __destruct()
        {
            self::$alive--;
        }

        public function __invoke(int $player, int $event): void
        {
            $this->events[] = $event;
        }
    };
    $name = $heard::class;
    $name::$alive = 1;

    $player = Rmedia_player_create();
    Rmedia_player_set_event_callback($player, $heard, null);
    unset($heard);

    // Enough registrations to double the table, so the sweep runs while the player lives.
    for ($i = 0; $i < 200; $i++) {
        $b = Rbutton_create("b$i");
        Rbutton_set_clicked_callback($b, static function (): void {}, null);
        Rwidget_destroy($b);
    }
    raven_frames(1);
    expect($name::$alive)->toBe(1);

    expect(Rmedia_player_load_file($player, 'movie.mp4'))->toBe(R_TRUE);
    Rtest_pump(1);
    Rmedia_player_set_event_callback($player, static function (int $id, int $event) use (&$after): void {
        $after[] = $event;
    }, null);
    expect($name::$alive)->toBe(0);

    Rmedia_player_play($player);
    Rtest_pump(2);
    expect($after)->toContain(R_MEDIA_EVENT_STATE);

    Rmedia_player_destroy($player);
});
