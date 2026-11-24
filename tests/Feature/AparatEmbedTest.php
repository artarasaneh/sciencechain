<?php

use App\Models\Module;
use App\Modules\ModuleManager;
use App\Support\AparatEmbed;
use App\Support\ContentImages;
use Illuminate\Support\Facades\Cache;

/**
 * ویدیوی آپارات (۲۰۲۶-۱۱-۲۴): امبدهای قدیمی Botble ([custom-html] با اسکریپت escape‌شده) روی سایت پخش نمی‌شدند و کد
 * به‌صورت متن دیده می‌شد ⇒ تبدیل به پخش‌کننده‌ی iframe در مسیر رندر؛ + ویجت «ویدیوی آپارات» آرت‌منتور.
 */

test('hash is read from page urls, embed codes (raw or escaped) and bare ids', function () {
    expect(AparatEmbed::hash('https://www.aparat.com/v/qxnmt3i'))->toBe('qxnmt3i')
        ->and(AparatEmbed::hash('https://www.aparat.com/v/qxnmt3i?x=1'))->toBe('qxnmt3i')
        ->and(AparatEmbed::hash('<div id="1"><script src="https://www.aparat.com/embed/xwfo386?data[rnddiv]=1"></script></div>'))->toBe('xwfo386')
        ->and(AparatEmbed::hash('&lt;script src="https://www.aparat.com/embed/mkzvx48?data[rnddiv]=9"&gt;&lt;/script&gt;'))->toBe('mkzvx48')
        ->and(AparatEmbed::hash('<iframe src="https://www.aparat.com/video/video/embed/videohash/abc12/vt/frame"></iframe>'))->toBe('abc12')
        ->and(AparatEmbed::hash('abc12'))->toBe('abc12')
        ->and(AparatEmbed::hash('https://youtube.com/watch?v=x'))->toBeNull()
        ->and(AparatEmbed::hash(''))->toBeNull();
});

test('legacy escaped [custom-html] aparat embeds in stored content become players', function () {
    $html = '<p>قبل</p><p>[custom-html]&lt;div id="54853327654"&gt;&lt;script type="text/JavaScript" src="https://www.aparat.com/embed/qxnmt3i?data[rnddiv]=54853327654&amp;data[responsive]=yes&amp;titleShow=true"&gt;&lt;/script&gt;&lt;/div&gt;[/custom-html]</p><p>بعد</p>';

    $out = ContentImages::optimize($html);

    expect($out)->toContain('https://www.aparat.com/video/video/embed/videohash/qxnmt3i/vt/frame')
        ->not->toContain('&lt;script')->not->toContain('[custom-html]')
        ->not->toContain('<p><div')                     // پخش‌کننده داخل <p> نیفتد
        ->toContain('<p>قبل</p>')->toContain('<p>بعد</p>');
});

test('raw script embeds convert too; other [custom-html] blocks only lose the shortcode tags', function () {
    $raw = AparatEmbed::convertLegacy('<div id="61316702278"><script type="text/JavaScript" src="https://www.aparat.com/embed/xwfo386?data[rnddiv]=61316702278"></script></div>');
    expect($raw)->toContain('videohash/xwfo386/vt/frame')->not->toContain('<script');

    $other = AparatEmbed::convertLegacy('[custom-html]User-agent: * Disallow: /*?sort=[/custom-html]<p>متن</p>');
    expect($other)->toBe('User-agent: * Disallow: /*?sort=<p>متن</p>');

    $plain = '<p>هیچ امبدی <img src="/x.jpg" alt=""></p>';
    expect(AparatEmbed::convertLegacy($plain))->toBe($plain);
});

test('the ArtMentor «ویدیوی آپارات» widget renders a player from any input and nothing without a valid id', function () {
    Cache::forget('active_modules');
    Module::updateOrCreate(['slug' => 'art-mentor'], ['name' => 'ArtMentor', 'status' => 'active', 'path' => 'modules/ArtMentor', 'activated_at' => now()]);
    app(ModuleManager::class)->loadActive();
    view('artmentor::partials._render_functions')->render();

    $w = fn (array $c) => ['id' => 'w_ap_' . uniqid(), 'type' => 'widget', 'widget' => 'aparat-video', 'content' => $c, 'style' => [], 'advanced' => []];

    $html = pbRenderWidget($w(['url' => 'https://www.aparat.com/v/qxnmt3i', 'title' => 'آموزش سرچ کنسول', 'showTitle' => false, 'maxWidth' => 720]));
    expect($html)->toContain('videohash/qxnmt3i/vt/frame"')->not->toContain('titleShow')
        ->toContain('title="آموزش سرچ کنسول"')->toContain('max-width:720px');

    expect(pbRenderWidget($w(['url' => 'not a video'])))->not->toContain('<iframe')
        ->and(pbRenderWidget($w([])))->not->toContain('<iframe');
});
