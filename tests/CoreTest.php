<?php

declare(strict_types=1);

it('initialises headless on the null backend and reports it', function (): void {
    expect(Ris_initialized())->toBe(R_TRUE)
        ->and(Ris_ui_thread())->toBe(R_TRUE)
        ->and(Rget_version())->toBe('0.3.1')
        ->and(RAVEN_VERSION_MAJOR)->toBe(0)
        ->and(RAVEN_VERSION_MINOR)->toBe(3)
        ->and(RAVEN_VERSION_PATCH)->toBe(1)
        ->and(RAVEN_API_VERSION)->toBe('0.3')
        ->and(R_TRUE)->toBe(1)
        ->and(R_FALSE)->toBe(0)
        ->and(R_INVALID_ID)->toBe(PHP_INT_SIZE === 4 ? -1 : 4294967295)
        ->and(R_BACKEND_DEFAULT)->toBe(0)
        ->and(R_BACKEND_VULKAN)->toBe(1)
        ->and(R_BACKEND_METAL)->toBeGreaterThan(R_BACKEND_WEBGL)
        ->and(R_NO_ERROR)->toBe(0x70)
        ->and(R_ERROR_SCRIPT)->toBeInt()
        ->and(R_APP_WILL_PAUSE)->toBe(0x0B80)
        ->and(R_WIDGET_MAP_VIEW)->toBeInt()
        ->and(R_WIDGET_CAROUSEL)->toBe(R_WIDGET_MAP_VIEW + 1)
        ->and(R_WIDGET_SYSTEM_WEB_VIEW)->toBe(R_WIDGET_CAROUSEL + 1)
        ->and(R_WIDGET_DIFF_VIEW)->toBe(R_WIDGET_SYSTEM_WEB_VIEW + 1)
        ->and(R_WIDGET_MERMAID_VIEW)->toBe(R_WIDGET_DIFF_VIEW + 1)
        ->and(R_WIDGET_TREE_TABLE)->toBe(R_WIDGET_MERMAID_VIEW + 1)
        ->and(R_WIDGET_RICH_TEXT_EDITOR)->toBe(R_WIDGET_TREE_TABLE + 1)
        ->and(R_WIDGET_VIDEO_VIEW)->toBe(R_WIDGET_RICH_TEXT_EDITOR + 1)
        ->and(R_MEDIA_EMPTY)->toBe(0x0CD0)
        ->and(R_MEDIA_LOADING)->toBe(R_MEDIA_EMPTY + 1)
        ->and(R_MEDIA_EVENT_STATE)->toBe(0x0CD8)
        ->and(R_RICH_TEXT_BOLD)->toBe(1)
        ->and(R_RICH_TEXT_PARAGRAPH)->toBe(0x0CC0)
        ->and(R_RICH_TEXT_HEADING_1)->toBe(R_RICH_TEXT_PARAGRAPH + 1)
        ->and(R_MERMAID_NONE)->toBe(0x0CF0)
        ->and(R_MERMAID_FLOWCHART)->toBe(R_MERMAID_NONE + 1)
        ->and(R_MERMAID_FIT_WIDTH)->toBe(0x0CF8)
        ->and(R_DATE_SELECTION_SINGLE)->toBe(0x0D00)
        ->and(R_DATE_SELECTION_RANGE)->toBe(R_DATE_SELECTION_SINGLE + 1)
        ->and(R_REMEMBER_DEFAULT)->toBe(0x0D10)
        ->and(R_REMEMBER_ALWAYS)->toBe(R_REMEMBER_DEFAULT + 1)
        ->and(R_REMEMBER_NEVER)->toBe(R_REMEMBER_ALWAYS + 1)
        ->and(R_PERMISSION_CAMERA)->toBe(0x0C00)
        ->and(R_DEVICE_UNSUPPORTED)->toBeInt()
        ->and(R_DEVICE_REQUEST_OPEN_FILES)->toBe(0x0C50)
        ->and(R_DEVICE_REQUEST_SAVE_FILE)->toBe(R_DEVICE_REQUEST_OPEN_FILES + 1)
        ->and(R_DEVICE_REQUEST_SELECT_FOLDER)->toBe(R_DEVICE_REQUEST_SAVE_FILE + 1)
        ->and(R_DEVICE_REQUEST_TAKE_PHOTO)->toBe(R_DEVICE_REQUEST_SELECT_FOLDER + 1)
        ->and(R_DEVICE_REQUEST_PICK_PHOTOS)->toBe(R_DEVICE_REQUEST_TAKE_PHOTO + 1)
        ->and(R_TABLE_COLUMN_CHECK)->toBeInt()
        ->and(R_TABLE_COLUMN_PROGRESS)->toBe(R_TABLE_COLUMN_CHECK + 1);
});

it('shuts down and initialises again', function (): void {
    Rshutdown();
    expect(Ris_initialized())->toBe(R_FALSE);
    raven_boot();
    expect(Ris_initialized())->toBe(R_TRUE);
});

it('fires a one-shot timer during a frame and forgets it', function (): void {
    $fired = [];
    $timer = Rtimer_create(0.0, R_FALSE, function (int $id, mixed $ud) use (&$fired): void {
        $fired[] = [$id, $ud];
    }, 'payload');
    expect(Rtimer_is_valid($timer))->toBe(R_TRUE);
    usleep(2000);
    raven_frames(3);
    expect($fired)->toBe([[$timer, 'payload']])
        ->and(Rtimer_is_valid($timer))->toBe(R_FALSE);
});

it('runs posted tasks once, on the UI thread', function (): void {
    $runs = 0;
    Rtask_post(function (mixed $ud) use (&$runs): void {
        expect($ud)->toBe(42)->and(Ris_ui_thread())->toBe(R_TRUE);
        $runs++;
    }, 42);
    raven_frames(3);
    expect($runs)->toBe(1);
});

it('calls the frame callback with the delta time', function (): void {
    $deltas = [];
    Rset_frame_callback(function (float $dt, mixed $ud) use (&$deltas): void {
        $deltas[] = $dt;
    }, null);
    raven_window();
    raven_frames(3);
    Rset_frame_callback(null, null);
    expect($deltas)->not->toBeEmpty()->and($deltas[0])->toBeFloat();
});

it('binds actions by name and fires them', function (): void {
    $got = [];
    Raction_bind('file.save', function (int $sender, ?string $action, mixed $ud) use (&$got): void {
        $got[] = [$sender, $action, $ud];
    }, 'ud');
    Raction_fire('file.save', 0);
    expect($got)->toBe([[0, 'file.save', 'ud']]);
    Raction_unbind('file.save');
    Raction_fire('file.save', 0);
    expect($got)->toHaveCount(1);
});

it('binds parameterized actions and calls them from Raven Script', function (): void {
    $sum = null;
    expect(Raction_bind_with_parameters('my.add', '(a: number, b: number): number', function (RActionContext $ctx, mixed $ud) use (&$sum): void {
        expect(Raction_get_name($ctx))->toBe('my.add')
            ->and(Raction_get_argument_count($ctx))->toBe(2)
            ->and($ud)->toBe('ud');
        $sum = Raction_get_number($ctx, 0) + Raction_get_number($ctx, 1);
        Raction_return_number($ctx, $sum);
    }, 'ud'))->toBe(R_TRUE);
    expect(Raction_bind_with_parameters('my.bad', '(thing)', function (RActionContext $ctx, mixed $ud): void {}, null))->toBe(R_FALSE);

    $script = "fn app.compute() {\n    my.add(2, 3);\n}\n";
    expect(Rscript_check($script, strlen($script), 't.rvs'))->toBe(0)
        ->and(Rscript_load($script, strlen($script), 't.rvs'))->toBe(R_TRUE)
        ->and(Rscript_has_function('app.compute'))->toBe(R_TRUE)
        ->and(Rscript_is_enabled())->toBe(R_TRUE);
    Raction_fire('app.compute', R_INVALID_ID);
    expect($sum)->toBe(5.0);
    $formatted = Rscript_format($script, strlen($script), null);
    expect($formatted)->toBeString()->and($formatted)->toContain('app.compute');
    Rscript_reset();
    expect(Rscript_has_function('app.compute'))->toBe(R_FALSE);
    Raction_unbind('my.add');
});

it('reports errors through Rerror_get_last and the error callback', function (): void {
    $seen = [];
    Rerror_set_callback(function (int $code, int $severity, ?string $detail) use (&$seen): void {
        $seen[] = [$code, $detail];
    });
    Rwindow_set_title(12345, 'nope');
    expect($seen)->toHaveCount(1)
        ->and($seen[0][0])->toBe(R_ERROR_INVALID_ID)
        ->and($seen[0][1])->toContain('Rwindow_set_title');
    $code = Rerror_get_last($detail, $severity);
    expect($code)->toBe(R_ERROR_INVALID_ID)
        ->and($detail)->toContain('Rwindow_set_title')
        ->and($severity)->toBeInt()
        ->and(Rerror_to_string(R_ERROR_INVALID_ID))->toBeString();
    Rerror_set_callback(null);
});

it('fills memory stats in place', function (): void {
    $stats = new RMemoryStats();
    Rmemory_get_stats($stats);
    expect($stats->used_bytes)->toBeGreaterThan(0)
        ->and($stats->allocation_count)->toBeGreaterThan(0)
        ->and(Rmemory_check())->toBe(R_TRUE);
});

it('hands out the system allocator and accepts it back before init', function (): void {
    Rshutdown();
    $system = Rallocator_get_system();
    expect($system)->toBeInstanceOf(RAllocator::class);
    Rset_allocator($system);
    Rset_allocator(null);
    raven_boot();
    expect(fn () => new RAllocator())->toThrow(Error::class);
});

it('reads files through Raven and frees its memory', function (): void {
    $path = tempnam(sys_get_temp_dir(), 'raven');
    file_put_contents($path, "hello\0world");
    expect(Rfile_read($path, $size))->toBe("hello\0world")->and($size)->toBe(11);
    expect(Rfile_read($path . '.missing', $size))->toBeNull();
    unlink($path);
});
