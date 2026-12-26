# Log

## 2026-12-26

* **Version**: 0.12.1, for the sweep fix of 2026-12-23 and the Raven sync before it.
* **Tests**: no test skips for a missing extension. The two address tests need ext-posi, which `composer.json` requires for development, and run wherever the suite does; the `Rimage_decode` round trip decodes a PNG that `Rimage_encode_png` made, where it took one from gd; the fork test runs without asking for pcntl first. The only skips left are the four cases that exist on 64-bit PHP alone.
* **CI**: one job per system ([build](/runbooks/build.md)): three macOS, and Trixie, Noble and Resolute on three CPUs each. ext-posi is installed as a release from the tap or the apt repository; it was cloned at its branch tip and compiled in every cell. No workflow starts on a tag.

## 2026-12-23

* **Sweep**: a media player is an owner the sweep knows alive (`Rmedia_player_is_valid`). It was not, so a sweep freed the slot of `Rmedia_player_set_event_callback` while Raven still held it, and the player's next event read freed memory: a crash in an application with 64 callbacks or more and a video or a recording. `MediaTest` keeps a player's callable through a sweep.

## 2026-12-22

* **Version**: 0.12.0. Pest 5, PHP 8.6 (`offsetof` for the removed `XtOffsetOf`), CI on 8.4 to 8.6 with the development result reused on `main`.
* **32-bit PHP**: every `Rid` of handle type 8 or more was refused when passed back, `R_INVALID_ID` too, and an address above 2 GB; they now cross by their 32 bits. `size_t` struct fields were read and written as eight bytes, over the field after them. A pixel buffer's size was narrowed to `size_t` before the check (`Rclipboard_set_image`, `Rtest_compare_pixels`). `uint64_t` struct fields are `int|string`.
* **Arginfo**: regenerated; the pixel parameters declare `string|int` as their stubs do.

## 2026-12-19

* **Synced**: Raven main `12df3925b444b2f40b23b2ecc6ab882be1756cb8` vendored unchanged (library still 0.3.1, tag still v0.3.1). Public API unchanged: 1,805 `RAVEN_API` functions, 1,800 bound (1,777 generated, 23 manual). PR #334 (vanedaltro/fix/web-pointer-before-resize): `src/platform/emscripten/emscripten_platform.c` places a click in a window that has not drawn yet. `191df22` / `0e1baa1`: Win32 WebView2 parent-window move notification and reclaiming keyboard focus on a window click (`src/platform/win32/win32_platform.c`, `win32_web_view.c`, `win32_web_view.h`). No header, CMake, or binding changes. Emscripten and Win32 sources are not compiled on Linux/macOS. Suite 99 passed (1,173 assertions).

## 2026-12-15

* **Version**: 0.11.2 in `PHP_RAVEN_VERSION` (`php_raven.h`), the version test, the bundle index and AGENTS, so Composer can tell a build with pixel buffers by address and the media player from 0.11.1, which was built both with and without them. Suite 106 passed (1,195 assertions) on PHP 8.4 NTS and ZTS.


## 2026-12-13

* **Synced**: Raven main `dd4e0aa06095bb30d72ed4a6aa0ac0143b2216b6` vendored unchanged (library still 0.3.1, tag still v0.3.1). Public API: 1,805 `RAVEN_API` functions, 1,800 bound (1,777 generated, 23 manual). PR #301 (deckyfx/android-restored-requests): `Rdevice_set_restored_callback`, `Rhost_service_restored`, `RDeviceRequest`, `RDeviceRestoredCallback`. PR #330 (sgwong/pr/label-link-tooltip): a hovered Markdown link shows its address in the tooltip (`src/widgets/label.c`). No CMake or `config.m4` change. Both new functions generated; no new manuals. Suite 99 passed (1,173 assertions).

## 2026-12-07

* **Synced**: Raven main `21e6f04d455ce5bcd9bf65248558831984e8f383` vendored unchanged (library still 0.3.1, tag still v0.3.1). Public API: 1,803 `RAVEN_API` functions, 1,798 bound (1,775 generated, 23 manual). PR #295 (vanedaltro/feat/media-playback): `R_WIDGET_VIDEO_VIEW`, `Rmedia_*`, `Rmedia_player_*`, `Rsound_*`, `Rvideo_view_*`, `Rtest_set_fake_media`, `RMediaState`, `RMediaEvent`. `config.m4` compiles `src/widgets/video_view.c` and `src/media/media.c`, plus `src/media/media_gstreamer.c` (`RAVEN_MEDIA_GSTREAMER`) on Linux and `src/media/media_avfoundation.m` (`RAVEN_MEDIA_AVFOUNDATION`, ARC) on macOS. GStreamer / AVFoundation are opened at run time; nothing extra is linked. All 47 new functions generated; no new manuals. Suite 97 passed (1,126 assertions).

## 2026-12-06

* **Synced**: Raven main `8c677ae5412538c68f5a85d264769a126c7f4051` vendored unchanged (library still 0.3.1, tag still v0.3.1). Public API unchanged: 1,756 `RAVEN_API` functions, 1,751 bound (1,728 generated, 23 manual). PR #320 (vanedaltro/fix/font-fuzz-crash): `src/render/font_raster.c` refuses a glyf or loca table at offset 0. PR #322 (vanedaltro/fix/gif-fuzz-timeout): `src/render/image_decode.c` bounds GIF pixels by data size. No header, CMake, or binding changes. Suite 94 passed (1,045 assertions).

## 2026-12-04

* **Synced**: Raven main `324dc1b03b4420cb8bfefb99cfc06e48cde089dc` vendored unchanged (library still 0.3.1, tag still v0.3.1). Public API: 1,756 `RAVEN_API` functions, 1,751 bound (1,728 generated, 23 manual). PR #293 (vanedaltro/feat/rich-text): `R_WIDGET_RICH_TEXT_EDITOR`, `Rrich_text_editor_*`, `RRichTextStyle`, `RRichTextBlock`. PR #297 (deckyfx/window-list): `Rwindow_get_count`, `Rwindow_get_at`. `config.m4` compiles `src/widgets/rich_text.c` and `src/widgets/rich_text_doc.c`. All 48 new functions generated; no new manuals. Suite 94 passed (1,045 assertions).

## 2026-12-03

* **Synced**: Raven main `8c580a7d02d607d7a8a6f33424193feb03ae43fd` vendored unchanged (library still 0.3.1, tag still v0.3.1). Public API: 1,708 `RAVEN_API` functions, 1,703 bound (1,680 generated, 23 manual). PR #289 (vanedaltro/feat/tree-table): `R_WIDGET_TREE_TABLE`, `Rtree_table_*` (add/insert/remove/move node, expand, virtual four-callback trees, XML `TreeTable`). `config.m4` compiles `src/widgets/tree_table.c`. Generator: slots hold up to eight callables (`raven_slot_new_n`) so `Rtree_table_set_virtual` is generated. All 31 new functions generated; no new manuals. Suite 89 passed (966 assertions).

## 2026-12-02

* **Changed**: ext-posi is a declared test-only dependency: `require-dev` and `suggest` in composer.json, the README's test section, the build runbook and the top of `tests/GuardTest.php` say the suite uses it to allocate the memory its address tests hand over and the package does not. CI checks out and builds `php-io-extensions/posi` (its default branch; the tests need only `posi_mem_alloc`, `posi_mem_write` and `posi_mem_free`, which it has had since before `memcpy`) and loads it beside the module.
* **Changed**: a pixel buffer may be an address. The generator's `const uint8_t*` RGBA shape is `string|int` in the ten functions that take it, and the manual `Rimage_encode_png` the same way: a string is checked as before; an int is read in place, trusted; 0 or a negative address is refused by name. `tests/GuardTest.php` covers the address form (with ext-posi loaded), the string form and both refusals, for textures and for `Rimage_encode_png`.
* **Synced**: Raven main `0151adfbe5eee222376fe10a91ad190cf1bdac1f` vendored unchanged (library still 0.3.1, tag still v0.3.1). Public API: 1,677 `RAVEN_API` functions, 1,672 bound (1,649 generated, 23 manual). PR #305 (vanedaltro/feat/date-range-picker): DatePicker range selection (`Rdate_picker_set_selection_mode`, `Rdate_picker_set_selection`, `RDateSelectionCallback`, presets, month count, MinDays/MaxDays). `config.m4` unchanged (no new library sources). All 14 new functions generated; no new manuals. Suite 85 passed (870 assertions).

## 2026-12-01

* **Synced**: Raven main `f79f60ea1cf40e4442a2108b57370b79a642cd2e` vendored unchanged (library still 0.3.1, tag still v0.3.1). Public API: 1,663 `RAVEN_API` functions, 1,658 bound (1,635 generated, 23 manual). PR #311 (vanedaltro/feat/window-state, closes #310): remembered windows and layout (`Rapp_set_id`, `Rwindow_set_remember`, `Rstate_*`, `RRemember`), plus platform monitors/normal bounds/frames (`488e9aa`). `config.m4` compiles `src/widget/window_state.c`. All 15 new functions generated; no new manuals. Suite 81 passed (823 assertions).

## 2026-11-29

* **Synced**: Raven 0.3.1, main `d9090971176214cc7b2dd43fbc825a6be2de5b7a` vendored unchanged (tag v0.3.1). Public API: 1,648 `RAVEN_API` functions, 1,643 bound (1,620 generated, 23 manual). PRs #291/#302/#306 and the 0.3.1 bump: MermaidView + Markdown `mermaid` blocks (`Rmermaid_view_*`, `Rmermaid_check`, `Rlabel_set_mermaid`), mobile text selection (`text_touch.c`), macOS wake-up autorelease. `config.m4` compiles `mermaid.c`, `mermaid_layout.c`, `mermaid_view.c`, `text_touch.c` and sets `RVN_VERSION_STRING` to 0.3.1. Manual: `Rmermaid_view_to_svg`, `Rmermaid_check_message` (Raven-owned bytes, `Rmemory_free`). Suite 76 passed (776 assertions).

## 2026-11-28

* **Version**: 0.11.1 in `PHP_RAVEN_VERSION` (`php_raven.h`), the version test, the bundle index and AGENTS; nothing else changed.
* **Synced**: Raven main `e9553718ac19d99b8a5d82b347b83c33acd7e2fc` vendored unchanged (library still 0.3.0, tag still v0.3.0). Public headers unchanged vs `5f08bd5`: 1,623 `RAVEN_API` functions, 1,618 bound. PRs #287/#296: sanitizer/fuzz hardening in image/font/XML/script/SVG/stb/nanosvg, UIKit redraw, `spell_unix` dlopen keep. `config.m4` unchanged (no new library sources; fuzz/sanitizer CMake options are not compiled into the extension). Suite 75 passed (703 assertions).

## 2026-11-26

* **Synced**: Raven main `5f08bd50167920e9c3c6eb0c9977d7eaac2b303d` vendored unchanged (library still 0.3.0, tag still v0.3.0). Public API unchanged: 1,623 `RAVEN_API` functions, 1,618 bound. PR #283 Windows SystemWebView via WebView2 (`win32_web_view.c`/`.h`, `webview2_com.h`) vendored; `config.m4` does not compile the win32 tree (linux/darwin only; no `config.w32`). PR #277: text fields hide focus ring/caret in a background window. Stub doc for `Rsystem_web_view_get_native_handle` mentions ICoreWebView2*. Suite 75 passed (703 assertions). Crash sweep 1,618 functions: no crash; three headless file dialogs and four device pickers timed out; ten `RActionContext` getters fail the sweep's `new`.

## 2026-11-22

* **Synced**: Raven main `fc37a06763395c9557c1723b41f1bd7b89e2caef` vendored unchanged (library still reports 0.3.0). PR #276 (`214378a`) restored the code `c00b3f2` dropped; local restoration patches from the `c00b3f2` nightly are gone. Public API unchanged: 1,623 `RAVEN_API` functions, 1,618 bound (1,597 generated, 21 manual), 45 classes, 24 headers. `config.m4` matches CMake including `system_web_view.c`, `spelling.c`, `spell.c`, `spell_unix.c` / `cocoa_spell.m`, `webkit_web_view.m`. No local vendor patches kept. Suite 75 passed (703 assertions). Crash sweep 1,618 functions: no crash; the three headless file dialogs timed out as before; four device pickers (`Rfile_open_async`, `Rfile_save_async`, `Rfile_select_folder_async`, `Rphoto_pick`) timed out waiting for a host result; ten `RActionContext` getters fail the sweep's `new` (private constructor).

## 2026-11-21

* **Synced**: Raven main `c00b3f2e83f65274b6ed7ccd5f3558ecc4e50452` vendored (library still reports 0.3.0). 1,623 `RAVEN_API` functions, 1,618 bound (1,597 generated, 21 manual), 45 classes, 24 headers (`raven_device.h`). Device services, DiffView/`Rdiff_unified`, SystemWebView, table checkbox/progress/frozen columns, ComboBox editable/searchable, TextEditor search/replace/folding, spell check, animated GIF/APNG, clipboard images/`RDataItem`, notification actions, time zones, host-platform pickers. `config.m4` compiles timezone/diff/transfer/web_input/services/spell/icons/anim_decode/headless/diff_view plus CMake-omitted `system_web_view.c`, `spelling.c`, `spell_unix.c` (Linux) / `cocoa_spell.m` and `webkit_web_view.m` (Darwin) that listed sources reference. Generator: `RAVEN_F_BYTES`, device-callback file arrays, RGBA `stride`. Manual: `Rclipboard_get_data`, `Rclipboard_get_image`, `Rimage_decode_frame`, `Rdiff_unified`. Upstream `c00b3f2` dropped declarations/implementations that the new files still call (platform.h clipboard/device vtable, `R_WIDGET_DIFF_VIEW` registry, GIF/APNG Image playback, spell-check widget APIs, `R_COLOR_SPELLING`/`R_COLOR_DIFF_*`); restored from the original PR commits so the extension compiles. Suite 75 passed (703 assertions).

## 2026-11-20

* **Synced**: Raven main `610b8eba3adfe5aa1476a5cad692ed6e57c97b45` vendored unchanged (library still reports 0.3.0). 1,405 `RAVEN_API` functions, 1,400 bound (1,383 generated, 17 manual), 39 classes, 23 headers (`raven_testing.h`). UI test automation (find, click, type, settle, golden images), IME composition (`Rwindow_inject_composition`, `Rwindow_get_text_composition`, `Rhost_inject_composition`), PNG encode/save (`Rimage_encode_png` manual, `Rimage_save_png` generated). `config.m4` compiles `deflate.c`, `image_encode.c`, `preedit.c`, `testing.c`, `accessibility_touch.c`. Two consecutive `const uint8_t*` RGBA buffers are sized by the following `width`/`height`; a `uint8_t*` RGBA out-buffer is written back as `?string`. Suite 70 passed (619 assertions). Crash sweep 1,400 functions: no crash; the three headless file dialogs timed out as before; ten `RActionContext` getters fail the sweep's `new` (private constructor).

## 2026-11-19

* **Synced**: Raven 0.3.0, main `c34466db536219f5ed0e026c4286a1ce27887b57` vendored unchanged. 1,375 `RAVEN_API` functions, 1,370 bound (1,354 generated, 16 manual), 37 classes, 22 headers (`raven_script.h`). Carousel, MapView, Raven Script, tile-view sections, `Raction_bind_with_parameters` / `RActionContext`, app lifecycle, window back, `RTouchSettings.min_touch_size`, Metal fields on `RViewportDrawInfo`. `config.m4` compiles script/carousel/map_view on every platform; Metal `.m` only on Darwin with `-fobjc-arc`. Slot keys take the first `const char*` so parameterized actions key by name. Extract no longer glues a file-level `/**` onto the first function. Suite 66 passed (561 assertions).

## 2026-11-17

* **Synced**: Raven main `4eaba42d35eb716f3b42da5b5f5d775837a8e533` vendored (library still reports 0.2.3). Pull request #218: a Label with a tooltip takes the hover so the tooltip shows (`Rwidget_set_tooltip`, XML `Tooltip="..."` goes through that setter). No new functions: 1,283 `RAVEN_API`, 1,278 bound (1,262 generated, 16 manual), 35 classes. Header comments are copied into the stubs; `Rwidget_set_tooltip` carries the new label-hover sentence. Suite 59 passed (469 assertions).

## 2026-11-16

* **Synced**: Raven main `0f0da68197c8def4f4ffab93bae53bccb6a199c8` vendored, copied unchanged from a clone of upstream. It is `dfac083` plus the two Vulkan fixes above, merged upstream as pull requests #215 and #216, so `lib/raven/` is plain upstream again and the exception in AGENTS.md rule 3 is gone. Re-extracted: API unchanged, bound 1,262, manual 16, not bound 5, pending 0.
* **Patched**: two Vulkan fixes on top of `dfac083` in `lib/raven/src/render/vulkan/`, sent upstream as pull requests from projectsaturnstudios/Raven: texture uploads no longer wait for the GPU after every batch (`vk_texture.c`, `vk_frame.c`, `vk_backend.c`, `vk_backend.h`), and three swapchain images at least with vsync (`vk_surface.c`). Raven test_render 374 checks, 0 failures (macOS, headless and windowed). Suite 57 passed on NTS and ZTS. Kitchen sink, Raven + Metal + GlassDark, uncapped, vsync on, 120 Hz: 47 to 60 frames a second before, 115 to 120 after.
* **Synced**: Raven main `dfac083f27703b458ae359aeb792e7efc0699885` vendored (library still reports 0.2.3). 1,283 `RAVEN_API` functions, 1,278 bound (1,262 generated, 16 manual), 35 classes. Chart (pie, donut, gauge, heatmap, sparkline: 48 functions, `RChartKind`, `R_WIDGET_CHART`), table cell colors and multi-select (7 functions). `const float*` arrays generated: `Rchart_set_values` by `count`, `Rchart_set_grid` by `rows` × `columns`. Generated C return is `ret` so it does not collide with a parameter named `r` (`Rchart_add_band`). Cocoa links UserNotifications. No signature breaks. Suite 57 passed (451 assertions). Crash sweep 1,278 functions, the three headless file dialogs timed out as before.

## 2026-11-14

* **Synced**: Raven main `b0a4aa786d99442fed08d9f3509e8e4e97a245cf` vendored (library still reports 0.2.3). 1,228 `RAVEN_API` functions, 1,223 bound (1,207 generated, 16 manual), 35 classes. `Rpdf_document_save_memory` is manual (`Rmemory_free`). `const uint8_t*` RGBA is sized by the next two `int` parameters so `Rpdf_document_draw_image` (`pixels_width` / `pixels_height`) is generated. `Rpopup_open` slots by content, as `Rdialog_open`. Suite 54 passed (408 assertions), 1 skipped (gd); crash sweep 1,223 functions, the three headless file dialogs timed out as before. Vulkan demo under Xvfb + lavapipe rendered.

## 2026-11-12

* **Built**: Raven v0.2.3 vendored, generator and runtime, 1,123 functions. Suite 48 passed (370 assertions) on Homebrew PHP 8.4.27 NTS and ZTS. Crash sweep clean but the three headless file dialogs.
* **Found by tests**: sized text read past the string (`Rxml_document_parse` and ten more) now length-checked; struct pointers all nullable; `clone` of `RPainter` crashed through a throwing `clone_obj` (now `NULL`); a forked child hung in `Rshutdown()` at request end (now skipped).
