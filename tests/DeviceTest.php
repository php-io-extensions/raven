<?php

declare(strict_types=1);

it('delivers a restored device answer after Rdevice_set_restored_callback is set', function (): void {
    $path = sys_get_temp_dir().'/raven_test_device_restored.jpg';
    file_put_contents($path, 'not a jpeg');

    $seen = [];
    $file = new RPickedFile(path: $path, name: 'IMG_0001.JPG', mime_type: 'image/jpeg', width: 4032, height: 3024);
    Rhost_service_restored(R_HOST_SERVICE_TAKE_PHOTO, R_DEVICE_DONE, [$file], 1);
    raven_frames(2);
    expect($seen)->toBe([]);

    Rdevice_set_restored_callback(function (int $request, int $result, mixed $files, int $count, mixed $ud) use (&$seen): void {
        $seen[] = [$request, $result, $files, $count, $ud];
    }, 'restored');
    expect($seen)->toBe([]);
    raven_frames();
    expect($seen)->toHaveCount(1)
        ->and($seen[0][0])->toBe(R_DEVICE_REQUEST_TAKE_PHOTO)
        ->and($seen[0][1])->toBe(R_DEVICE_DONE)
        ->and($seen[0][3])->toBe(1)
        ->and($seen[0][4])->toBe('restored');
    expect($seen[0][2])->toBeArray()->toHaveCount(1);
    $got = $seen[0][2][0];
    expect($got)->toBeInstanceOf(RPickedFile::class)
        ->and($got->path)->toBe($path)
        ->and($got->name)->toBe('IMG_0001.JPG')
        ->and($got->mime_type)->toBe('image/jpeg')
        ->and($got->size)->toBe(10)
        ->and($got->width)->toBe(4032)
        ->and($got->height)->toBe(3024);
    raven_frames();
    expect($seen)->toHaveCount(1);

    $empty = new RPickedFile(path: $path, name: 'gone.jpg');
    Rhost_service_restored(R_HOST_SERVICE_OPEN_FILES, R_DEVICE_CANCELLED, [$empty], 1);
    raven_frames();
    expect($seen)->toHaveCount(2)
        ->and($seen[1][0])->toBe(R_DEVICE_REQUEST_OPEN_FILES)
        ->and($seen[1][1])->toBe(R_DEVICE_CANCELLED)
        ->and($seen[1][3])->toBe(0);

    Rdevice_set_restored_callback(null, null);
    Rhost_service_restored(R_HOST_SERVICE_SAVE_FILE, R_DEVICE_DONE, [], 0);
    Rhost_service_restored(R_HOST_SERVICE_SELECT_FOLDER, R_DEVICE_CANCELLED, [], 0);
    raven_frames();
    expect($seen)->toHaveCount(2);
    Rdevice_set_restored_callback(function (int $request, int $result, mixed $files, int $count, mixed $ud) use (&$seen): void {
        $seen[] = [$request, $result, $count, $ud];
    }, null);
    expect($seen)->toHaveCount(2);
    raven_frames();
    expect($seen)->toHaveCount(4)
        ->and($seen[2][0])->toBe(R_DEVICE_REQUEST_SAVE_FILE)
        ->and($seen[3][0])->toBe(R_DEVICE_REQUEST_SELECT_FOLDER)
        ->and($seen[3][3])->toBeNull();

    Rhost_service_restored(R_HOST_SERVICE_SHARE, R_DEVICE_DONE, [], 0);
    $detail = null;
    $severity = null;
    expect(Rerror_get_last($detail, $severity))->not->toBe(R_NO_ERROR);
    raven_frames();
    expect($seen)->toHaveCount(4);

    $fromWorker = 0;
    Rtask_run_async(function (mixed $ud) use ($path): void {
        $file = new RPickedFile(path: $path, name: 'IMG_0002.JPG');
        Rhost_service_restored(R_HOST_SERVICE_PICK_PHOTOS, R_DEVICE_DONE, [$file], 1);
    }, null);
    for ($i = 0; $i < 80 && count($seen) < 5; $i++) {
        usleep(2000);
        Rwait_frame(0.01);
    }
    expect($seen)->toHaveCount(5)
        ->and($seen[4][0])->toBe(R_DEVICE_REQUEST_PICK_PHOTOS);

    Rdevice_set_restored_callback(null, null);
    unlink($path);
});

it('shows a Markdown link address in the label tooltip while hovered', function (): void {
    $window = raven_window(400, 240);
    $label = Rlabel_create('See [the notes](D:/docs/notes.md), [save](action:file.save) or [the site](https://example.com/page).');
    Rlabel_set_markdown($label, R_TRUE);
    $box = Rwidget_create(R_WIDGET_VBOX);
    Rslot_set_valign($label, R_VALIGN_TOP);
    Rwidget_add_child($box, $label);
    Rwindow_set_content($window, $box);
    raven_frames();
    Rwidget_get_rect($label, $x, $y, $w, $h);
    expect(Rwidget_get_tooltip($label))->toBe('');

    $sawNotes = false;
    $sawSite = false;
    $sawAction = false;
    for ($at = 4.0; $at < $w; $at += 3.0) {
        Rwindow_inject_mouse_move($window, $x + $at, $y + $h * 0.5);
        $tip = Rwidget_get_tooltip($label);
        if ($tip === 'D:/docs/notes.md') {
            $sawNotes = true;
        } elseif ($tip === 'https://example.com/page') {
            $sawSite = true;
        } elseif ($tip !== '') {
            $sawAction = true;
        }
    }
    expect($sawNotes)->toBeTrue()
        ->and($sawSite)->toBeTrue()
        ->and($sawAction)->toBeFalse();

    Rwindow_inject_mouse_move($window, $x + 2.0, $y + $h * 0.5);
    expect(Rwidget_get_tooltip($label))->toBe('');

    Rwidget_set_tooltip($label, 'Notes');
    $kept = true;
    for ($at = 4.0; $at < $w; $at += 3.0) {
        Rwindow_inject_mouse_move($window, $x + $at, $y + $h * 0.5);
        if (Rwidget_get_tooltip($label) !== 'Notes') {
            $kept = false;
            break;
        }
    }
    expect($kept)->toBeTrue();

    Rwidget_set_tooltip($label, null);
    $found = '';
    for ($at = 4.0; $at < $w && $found === ''; $at += 3.0) {
        Rwindow_inject_mouse_move($window, $x + $at, $y + $h * 0.5);
        $found = Rwidget_get_tooltip($label);
    }
    expect($found)->not->toBe('');
    Rlabel_set_text($label, 'no links now');
    expect(Rwidget_get_tooltip($label))->toBe('');
});
