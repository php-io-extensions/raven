<?php

declare(strict_types=1);

function raven_state_file(): string
{
    $path = tempnam(sys_get_temp_dir(), 'raven-state-');
    expect($path)->toBeString()->and($path)->not->toBe('');
    Rstate_set_path($path);

    return $path;
}

afterEach(function (): void {
    Rstate_set_path(null);
    Rapp_set_id(null);
});

it('sanitizes Rapp_set_id and falls back to the init app_name', function (): void {
    expect(Rapp_get_id())->toBe('ext-raven_tests');
    Rapp_set_id('com.example/../notes');
    expect(Rapp_get_id())->toBe('com.example_.._notes');
    Rapp_set_id(null);
    expect(Rapp_get_id())->toBe('ext-raven_tests');
});

it('keeps application strings across Rshutdown when a state path is set', function (): void {
    $path = raven_state_file();
    expect(Rstate_get_path())->toBe($path);
    expect(Rstate_get_string('last_file', 'missing'))->toBe('missing');
    Rstate_set_string('last_file', '/tmp/notes.txt');
    expect(Rstate_get_string('last_file', 'missing'))->toBe('/tmp/notes.txt');
    Rstate_set_save_delay(0.0);
    expect(Rstate_save())->toBe(R_TRUE);
    expect((string) file_get_contents($path))->toContain('last_file=/tmp/notes.txt');

    Rshutdown();
    raven_boot();
    Rstate_set_path($path);
    expect(Rstate_get_string('last_file', 'missing'))->toBe('/tmp/notes.txt');

    Rstate_set_string('last_file', null);
    expect(Rstate_get_string('last_file', 'missing'))->toBe('missing');
    Rstate_set_string('theme', 'dark');
    Rstate_clear();
    expect(Rstate_get_string('theme', 'none'))->toBe('none');
    expect(Rstate_save())->toBe(R_TRUE);
    unlink($path);
});

it('restores a remembered window size and place on the next launch', function (): void {
    $path = raven_state_file();
    $window = Rwindow_create('Main', 800, 600, 0);
    expect(Rwindow_get_remember($window))->toBeNull()
        ->and(Rwindow_save_state($window))->toBe(R_FALSE)
        ->and(Rwindow_restore_state($window))->toBe(R_FALSE);
    Rwindow_set_remember($window, 'main');
    expect(Rwindow_get_remember($window))->toBe('main');
    Rwindow_set_position($window, 40, 50);
    Rwindow_set_size($window, 900, 700);
    raven_frames();
    expect(Rwindow_save_state($window))->toBe(R_TRUE);
    Rshutdown();

    raven_boot();
    Rstate_set_path($path);
    $window = Rwindow_create('Main', 640, 480, R_WINDOW_HIDDEN);
    Rwindow_set_remember($window, 'main');
    Rwindow_get_position($window, $x, $y);
    Rwindow_get_size($window, $w, $h);
    expect([$x, $y, $w, $h])->toBe([40, 50, 900, 700]);
    Rwindow_set_remember($window, null);
    expect(Rwindow_get_remember($window))->toBeNull();
    unlink($path);
});

it('sets widget remember modes from the API and from XML Remember', function (): void {
    $label = Rlabel_create('x');
    expect(Rwidget_get_remember($label))->toBe(R_REMEMBER_DEFAULT);
    Rwidget_set_remember($label, R_REMEMBER_ALWAYS);
    expect(Rwidget_get_remember($label))->toBe(R_REMEMBER_ALWAYS);
    Rwidget_set_remember($label, R_REMEMBER_NEVER);
    expect(Rwidget_get_remember($label))->toBe(R_REMEMBER_NEVER);
    Rwidget_set_remember($label, R_REMEMBER_DEFAULT);
    expect(Rwidget_get_remember($label))->toBe(R_REMEMBER_DEFAULT);

    $xml = '<Window Title="Notes" Width="900" Height="600" Remember="main">'
        .'<VBox Name="always" Remember="Always"><Label Text="hello"/></VBox>'
        .'</Window>';
    $window = Rwindow_create_from_xml($xml, strlen($xml));
    expect(Rwindow_is_valid($window))->toBe(R_TRUE)
        ->and(Rwindow_get_remember($window))->toBe('main');
    $box = Rwidget_find(Rwindow_get_content($window), 'always');
    expect(Rwidget_get_remember($box))->toBe(R_REMEMBER_ALWAYS);

    $never = Rwidget_create_from_xml('<VBox Name="skip" Remember="Never"><Label Text="x"/></VBox>', strlen('<VBox Name="skip" Remember="Never"><Label Text="x"/></VBox>'));
    expect(Rwidget_get_remember($never))->toBe(R_REMEMBER_NEVER);
});

it('overrides the default state file with Rstate_set_path', function (): void {
    $default = Rstate_get_path();
    expect($default)->toContain('ext-raven_tests')
        ->and($default)->toEndWith('state.ini');
    $path = raven_state_file();
    expect(Rstate_get_path())->toBe($path);
    Rstate_set_path(null);
    expect(Rstate_get_path())->toBe($default);
    unlink($path);
});
